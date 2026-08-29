// js/Plugins/CustomSelectPlugin.js
export default class CustomSelectPlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.instances = [];
  }

  async init() {
    try {
      const CustomSelect = (await import("js/components/custom-select/custom-select")).default;

      const customSelectConfigs = this.config.getCustomSelectConfigs?.() || [];

      if (this.config.initDelay > 0) {
        await new Promise((resolve) => setTimeout(resolve, this.config.initDelay));
      }

      customSelectConfigs.forEach((config) => {
        try {
          if (!config.selector) {
            this.manager.logger.error("Custom select config missing 'selector'");
            return;
          }

          const element = document.querySelector(config.selector);
          if (!element) {
            this.manager.logger.warn(`Element not found: ${config.selector}`);
            return;
          }

          const customSelect = new CustomSelect(config.selector, {
            dataSource: config.dataSource || null,
            placeholder: config.placeholder,
            emptyMessage: config.emptyMessage,
            loadingMessage: config.loadingMessage,
            enableSearch: config.enableSearch ?? true,
            enableInfiniteScroll: config.enableInfiniteScroll ?? true,
            pageSize: config.pageSize ?? 20,
            searchDebounceMs: config.searchDebounceMs ?? 300,
            name: config.fieldName || config.name,
            onSelect: config.onSelect,
            onReset: config.onReset,
            onLoad: config.onLoad
          });

          customSelect.init();
          this.instances.push(customSelect);
          this.manager.logger.debug(`CustomSelect initialized: ${config.selector}`);
        } catch (error) {
          this.manager.logger.error(`Failed to initialize custom select`, error);
        }
      });

      this.manager.logger.debug(
        `CustomSelectPlugin initialized with ${this.instances.length} instances`
      );
      return this;
    } catch (error) {
      this.manager.logger.error("CustomSelectPlugin initialization failed:", error);
      return this;
    }
  }

  resetAll() {
    this.instances.forEach((select) => {
      if (select.destroy) {
        select.destroy();
      }
    });
    this.instances = [];
  }

  onFormSuccess(result, context) {
    if (this.config.resetOnSuccess && result.operation === "insert") {
      this.resetAll();
    }
  }

  destroy() {
    this.resetAll();
  }
}
