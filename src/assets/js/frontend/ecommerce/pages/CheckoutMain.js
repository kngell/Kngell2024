import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";
import CheckoutStepPlugin from "js/Plugins/CheckoutStepPlugin";
import ContentHandler from "js/core/handlers/ContentHandler";

const config = {
  entityKey: "checkout",
  entityLabel: "Checkout",
  validationRulesMatch: "checkoutRules",
  formIdSelector: "#checkoutForm",
  validationRules: "checkoutRules",

  flash: {
    selector: ".checkout-form",
    containerClass: "flash-container checkout-flash",
    durations: { success: 3000, error: 0, warning: 5000, info: 4000 }
  },

  baseOptions: {
    resetOnSuccess: false,
    resetCustomSelectsOnSuccess: false,
    processors: {
      enabled: true,
      notification: { enabled: true, config: { permanentErrors: true } },
      redirect: {
        enabled: true,
        config: {
          redirectOnInsert: true,
          redirectOnUpdate: false,
          redirectOnDelete: true,
          operationDelays: { insert: 2000, update: 0, delete: 1500 }
        }
      }
    }
  },

  hooks: {
    afterConstruct(manager) {
      // Build the shared feedback service for BOTH the main form handler
      // and the secondary step-autosave ContentHandler. Runs before the
      // plugin chain so the ContentHandler is ready when the plugin init
      // needs it.
      const TransportRegistry = require("js/core/feedback/TransportRegistry").default;
      const FeedbackService = require("js/core/feedback/FeedbackService").default;
      const InlineFlashTransport =
        require("js/core/feedback/transports/InlineFlashTransport").default;
      const ToastTransport = require("js/core/feedback/transports/ToastTransport").default;
      const SilentTransport = require("js/core/feedback/transports/SilentTransport").default;

      const registry = new TransportRegistry();
      registry
        .register(
          new InlineFlashTransport({
            selector: config.flash.selector,
            containerClass: config.flash.containerClass,
            durations: config.flash.durations
          })
        )
        .register(new ToastTransport({}))
        .register(new SilentTransport({ logger: manager.logger }));

      manager.feedbackService = new FeedbackService(
        manager.options.feedbackPolicy || {},
        null,
        registry
      );

      manager.contentHandler = new ContentHandler({
        feedbackService: manager.feedbackService,
        processors: {
          enabled: true,
          redirect: { enabled: false } // steps never redirect
        },
        enableRedirectProcessor: false
      });

      manager.registerPlugin(CheckoutStepPlugin, {
        contentHandler: manager.contentHandler,
        autoSave: manager.options.autoSave !== false,
        saveDelay: manager.options.saveDelay || 500
      });

      manager.isSubmitting = false;
    },

    // Async — must finish before super._init() builds the FormHandler
    // and runs the plugin chain, matching the original ordering.
    async onInit(manager) {
      await manager.contentHandler.initialize();
    },

    afterInit(manager) {
      if (manager.formHandler) {
        manager.logger.debug("CheckoutMain ready with step management");
      }
    },

    onSuccess(result, manager) {
      if (result.operation === "insert" && result.data?.order_id) {
        manager.logger.info(`Order #${result.data.order_id} created`);
      }
    },

    onError(error, manager) {
      const errorMessage = error.message || JSON.stringify(error);
      if (errorMessage.includes("payment") || errorMessage.includes("card")) {
        document
          .querySelectorAll(".payment-field")
          .forEach((field) => field.classList.add("error"));
      }
    },

    getDeletionModalConfig() {
      return {
        title: "Cancel Checkout",
        message: "Are you sure you want to cancel your order?",
        confirmText: "Yes, Cancel Order",
        cancelText: "No, Continue"
      };
    },

    onDestroy(manager) {
      manager.contentHandler?.destroy();
      manager.contentHandler = null;
    }
  }
};

class CheckoutMain extends EntityFormManager {
  constructor(options = {}) {
    super(config, options);
  }

  getStepService() {
    const plugin = this.getPlugin("CheckoutStepPlugin");
    return plugin ? plugin.getStepService() : null;
  }

  getContentHandler() {
    return this.contentHandler;
  }
}

initEntityFormManager(CheckoutMain, {}, "checkoutMainInstance");

export default CheckoutMain;
