/**
 * CustomSelectPlugin
 * ------------------
 * Wires CustomSelect instances to a form. Registered as a plugin on
 * EntityFormManager so the manager stays generic (no direct imports of
 * UI widgets).
 *
 * Lifecycle:
 *   - init()            → build + attach instances
 *   - onFormSuccess()   → reset instances after successful insert
 *   - destroy()         → tear instances down
 */
export default class CustomSelectPlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config || {};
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
        if (!config.selector) {
          this.manager.logger.error("CustomSelectPlugin: config missing 'selector'");
          return;
        }

        const elements = document.querySelectorAll(config.selector);
        if (!elements.length) {
          this.manager.logger.warn(`CustomSelectPlugin: no element matches ${config.selector}`);
          return;
        }

        elements.forEach((element) => {
          try {
            const instance = new CustomSelect(element, {
              dataSource: config.dataSource || null,
              placeholder: config.placeholder,
              emptyMessage: config.emptyMessage,
              loadingMessage: config.loadingMessage,
              enableSearch: config.enableSearch ?? true,
              enableInfiniteScroll: config.enableInfiniteScroll ?? true,
              pageSize: config.pageSize ?? 20,
              searchDebounceMs: config.searchDebounceMs ?? 300,
              name: config.fieldName || config.name,
              responseMapper: config.responseMapper,
              itemMapper: config.itemMapper
            });

            const ok = instance.init();
            if (ok) {
              this.instances.push(instance);
              this.manager.logger.debug(`CustomSelectPlugin: initialized ${config.selector}`);
            } else {
              this.manager.logger.error(
                `CustomSelectPlugin: init() returned false for ${config.selector}`
              );
            }
          } catch (err) {
            this.manager.logger.error(
              `CustomSelectPlugin: failed to initialize ${config.selector}`,
              err
            );
          }
        });
      });

      this.manager.logger.debug(`CustomSelectPlugin: ${this.instances.length} instance(s) ready`);
      return this;
    } catch (err) {
      this.manager.logger.error("CustomSelectPlugin: initialization failed", err);
      return this;
    }
  }

  /**
   * Reset every instance in place. Do NOT destroy — destroyed instances
   * cannot be revived and would leave the form field dead after insert.
   */
  resetAll() {
    this.instances.forEach((instance) => {
      try {
        instance.reset?.();
      } catch (err) {
        this.manager.logger.error("CustomSelectPlugin: reset failed", err);
      }
    });
  }

  onFormSuccess(result /* , context */) {
    if (this.config.resetOnSuccess && result?.operation === "insert") {
      this.resetAll();
    }
  }

  destroy() {
    this.instances.forEach((instance) => {
      try {
        instance.destroy?.();
      } catch (err) {
        this.manager.logger.error("CustomSelectPlugin: destroy failed", err);
      }
    });
    this.instances = [];
  }
}
