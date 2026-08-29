import BaseFormManager from "js/components/Managers/BaseFormManager";
import CheckoutStepPlugin from "js/Plugins/CheckoutStepPlugin";
import ContentHandler from "js/core/handlers/ContentHandler";
class CheckoutMain extends BaseFormManager {
  constructor(options = {}) {
    super({
      resetOnSuccess: options.resetOnSuccess !== undefined ? options.resetOnSuccess : false,
      resetCustomSelectsOnSuccess: false,
      notificationConfig: {
        error: { permanent: true, duration: 8000 },
        success: { permanent: false, duration: 3000 }
      },
      processors: {
        enabled: true,
        notification: {
          enabled: true,
          config: { permanentErrors: true }
        },
        redirect: {
          enabled: true,
          config: {
            redirectOnInsert: true,
            redirectOnUpdate: false,
            redirectOnDelete: true,
            operationDelays: {
              insert: 2000,
              update: 0,
              delete: 1500
            }
          }
        }
      },
      ...options
    });

    this.contentHandler = new ContentHandler({
      feedbackChannel: this.flash,
      processors: {
        enabled: true,
        notification: {
          enabled: true,
          config: { permanentErrors: true }
        },
        redirect: {
          enabled: false // Steps should not redirect
        }
      },
      enableRedirectProcessor: false
    });

    // Register checkout step plugin with contentHandler
    this.registerPlugin(CheckoutStepPlugin, {
      contentHandler: this.contentHandler,
      autoSave: options.autoSave !== false,
      saveDelay: options.saveDelay || 500
    });

    this.isSubmitting = false;
  }
  async _init() {
    await this.contentHandler.initialize();
    await super._init();

    if (this.formHandler) {
      this.logger.debug("CheckoutMain ready with step management");
    }
  }
  getFormSelector() {
    return 'form#checkoutForm, form[data-validate="true"][data-validation-rules*="checkoutRules"]';
  }

  getValidationRules() {
    return "checkoutRules";
  }

  getDeletionModalConfig() {
    return {
      title: "Cancel Checkout",
      message: "Are you sure you want to cancel your order?",
      confirmText: "Yes, Cancel Order",
      cancelText: "No, Continue"
    };
  }

  onSuccess(result, context) {
    this.logger.success("Checkout completed successfully", result);

    if (result.operation === "insert" && result.data?.order_id) {
      this.logger.info(`Order #${result.data.order_id} created`);
    }

    super.onSuccess(result, context);
  }

  onError(error) {
    this.logger.error("Checkout failed:", error);

    const errorMessage = error.message || JSON.stringify(error);
    if (errorMessage.includes("payment") || errorMessage.includes("card")) {
      document.querySelectorAll(".payment-field").forEach((field) => {
        field.classList.add("error");
      });
    }

    super.onError(error);
  }

  // ─── Public API ─────────────────────────────────────────────

  getStepService() {
    const plugin = this.getPlugin("CheckoutStepPlugin");
    return plugin ? plugin.getStepService() : null;
  }

  getContentHandler() {
    return this.contentHandler;
  }

  destroy() {
    if (this.contentHandler) {
      this.contentHandler.destroy();
      this.contentHandler = null;
    }
    super.destroy();
  }
}

function initCheckout() {
  try {
    const checkout = new CheckoutMain();
    checkout._init().catch((error) => {
      console.error("Failed to initialize CheckoutMain:", error);
    });
  } catch (error) {
    console.error("Failed to create CheckoutMain instance:", error);
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initCheckout);
} else {
  initCheckout();
}
