import BrowserLogger from "js/core/utils/BrowserLogger";
import ContentHandler from "js/core/handlers/ContentHandler";
import CheckoutStepService from "js/Services/Checkout/CheckoutStepService";

export default class CheckoutManager {
  constructor(options = {}) {
    this.logger = new BrowserLogger("CheckoutManager");

    this.form = document.getElementById("checkoutForm");
    this.csrfToken = this.form?.querySelector('[name="csrfToken"]')?.value;
    this.formName = this.form?.querySelector('[name="frm_name"]')?.value;

    // ✅ ContentHandler handles ALL responses and flash messages
    this.contentHandler = new ContentHandler({
      componentId: "checkout-manager",
      flashSelector: ".flash-container",
      enableRedirectProcessor: true,
      processors: {
        enabled: true,
        notification: {
          enabled: true,
          config: {
            permanentErrors: true
          }
        },
        redirect: {
          enabled: true,
          config: {
            redirectOnInsert: true,
            redirectOnUpdate: false,
            redirectOnDelete: true,
            operationDelays: {
              insert: 1500,
              update: 0,
              delete: 1500
            }
          }
        }
      }
      // ✅ NO onSuccess, NO onError - let BaseHandler handle everything
    });

    this.stepService = new CheckoutStepService({
      contentHandler: this.contentHandler,
      form: this.form,
      csrfToken: this.csrfToken,
      formName: this.formName,
      autoSave: options.autoSave !== false,
      saveDelay: options.saveDelay || 500
    });

    this.isSubmitting = false;
    this._handleFormSubmit = this._handleFormSubmit.bind(this);
  }

  // ─── Initialization ─────────────────────────────────────────

  async init() {
    this.logger.debug("Initializing CheckoutManager");

    if (document.readyState === "loading") {
      await new Promise((resolve) => document.addEventListener("DOMContentLoaded", resolve));
    }

    if (!this.form) {
      this.logger.error("Checkout form not found");
      return this;
    }

    this.stepService.init();
    this.form.addEventListener("submit", this._handleFormSubmit);

    this.logger.success("CheckoutManager initialized");
    return this;
  }

  // ─── Submit Order ────────────────────────────────────────────

  submitOrder() {
    if (this.isSubmitting) return;

    const terms = document.getElementById("termsAccepted");
    if (terms && !terms.checked) {
      this.contentHandler.feedbackChannel.error("Please agree to the Terms & Conditions");
      return;
    }

    this.isSubmitting = true;
    const submitBtn = document.querySelector(".btn--submit, .btn--checkout-submit");
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="spinner"></span> Processing...';
    }

    const formData = new FormData(this.form);
    const data = {};
    formData.forEach((value, key) => {
      data[key] = value;
    });

    // ✅ ContentHandler handles everything - no onSuccess/onError needed
    this.contentHandler
      .post("/checkout/place-order", {
        ...data,
        csrfToken: this.csrfToken,
        frm_name: this.formName
      }, {
        form: this.form,
        operation: "insert",
        entityType: "order"
        // ✅ No suppressFlash - we WANT flash messages for order placement
      })
      .finally(() => {
        this.isSubmitting = false;
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = "Place Order";
        }
      });
  }

  // ─── Event Handlers ─────────────────────────────────────────

  _handleFormSubmit(event) {
    event.preventDefault();
    this.submitOrder();
  }

  // ─── Public API ─────────────────────────────────────────────

  getStepService() {
    return this.stepService;
  }

  // ─── Cleanup ─────────────────────────────────────────────────

  destroy() {
    if (this.form) {
      this.form.removeEventListener("submit", this._handleFormSubmit);
    }

    if (this.stepService) {
      this.stepService.destroy();
      this.stepService = null;
    }

    if (this.contentHandler) {
      this.contentHandler.destroy();
      this.contentHandler = null;
    }

    this.logger.debug("CheckoutManager destroyed");
  }
}