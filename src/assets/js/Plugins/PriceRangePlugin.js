export default class PriceRangePlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.instance = null;
  }

  async init() {
    try {
      const PriceRangeBrackets = (await import("js/components/PriceRange/priceRangeBrackets"))
        .default;

      // Check if price range container exists
      const container = document.querySelector(this.config.containerSelector || ".price-range");
      if (!container) {
        this.manager.logger.debug("Price range container not found");
        return this;
      }

      this.instance = new PriceRangeBrackets({
        container: container,
        ...this.config.priceRangeConfig
      });

      this.manager.logger.debug("PriceRangePlugin initialized");
      return this;
    } catch (error) {
      this.manager.logger.error("PriceRangePlugin initialization failed:", error);
      return this;
    }
  }

  getDataProcessor() {
    return (data, formEl) => {
      if (this.instance && this.config.includeInData) {
        const range = this.instance.getRange();
        if (range) {
          data[this.config.fieldName || "price_range"] = range;
        }
      }
      return data;
    };
  }

  onFormSuccess(result, context) {
    if (this.config.resetOnSuccess && result.operation === "insert") {
      if (this.instance && this.instance.reset) {
        this.instance.reset();
      }
    }
  }

  getInstance() {
    return this.instance;
  }

  destroy() {
    if (this.instance) {
      if (this.instance.destroy) {
        this.instance.destroy();
      }
      this.instance = null;
    }
  }
}
