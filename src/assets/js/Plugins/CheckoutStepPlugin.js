// CheckoutStepPlugin.js — instantiation only, no DOM handling
export default class CheckoutStepPlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.stepService = null;
  }

  async init() {
    try {
      const { default: CheckoutStepService } = await import(
        /* webpackChunkName: "Services/CheckoutStepService" */
        "js/Services/Checkout/CheckoutStepService"
      );

      const contentHandler = this.config.contentHandler || null;
      if (!contentHandler) {
        this.manager.logger.warn("No contentHandler provided to CheckoutStepPlugin");
      }

      this.stepService = new CheckoutStepService({
        form: this.form,
        csrfToken: this.form?.querySelector('[name="csrfToken"]')?.value,
        formName: this.form?.querySelector('[name="frm_name"]')?.value,
        contentHandler,
        autoSave: this.config.autoSave !== false,
        saveDelay: this.config.saveDelay || 500
      });

      this.stepService.init();
      this.manager.logger.debug("CheckoutStepPlugin initialized");
      return this;
    } catch (error) {
      this.manager.logger.error("CheckoutStepPlugin initialization failed:", error);
      return this;
    }
  }

  getStepService() {
    return this.stepService;
  }

  destroy() {
    if (this.stepService) {
      this.stepService.destroy();
      this.stepService = null;
    }
  }
}
