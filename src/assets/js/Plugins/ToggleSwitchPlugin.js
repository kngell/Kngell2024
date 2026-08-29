export default class ToggleSwitchPlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.instances = [];
  }

  async init() {
    try {
      const ToggleSwitch = (await import("js/components/ToggleSwitch/ToggleSwitch")).default;

      const toggleContainers = document.querySelectorAll(
        this.config.containerSelector || ".toggle-switch"
      );

      if (toggleContainers.length === 0) {
        this.manager.logger.debug("No toggle switches found");
        return this;
      }

      toggleContainers.forEach((container) => {
        if (!container.hasAttribute("data-toggle-initialized")) {
          const toggle = new ToggleSwitch(container, {
            onChange: (event) => {
              // Call custom onChange handler from config
              if (this.config.onChange) {
                this.config.onChange(event, this.manager);
              }

              // Call manager's onToggleChange if it exists
              if (this.manager.onToggleChange) {
                this.manager.onToggleChange(event);
              }
            }
          });

          this.instances.push(toggle);
          container.setAttribute("data-toggle-initialized", "true");
        }
      });

      this.manager.logger.debug(
        `ToggleSwitchPlugin initialized with ${this.instances.length} instances`
      );
      return this;
    } catch (error) {
      this.manager.logger.error("ToggleSwitchPlugin initialization failed:", error);
      return this;
    }
  }

  getDataProcessor() {
    return (data, formEl) => {
      this.instances.forEach((toggle, index) => {
        const fieldName = this.config.fieldName
          ? Array.isArray(this.config.fieldName)
            ? this.config.fieldName[index]
            : this.config.fieldName
          : `toggle_${index}`;
        data[fieldName] = toggle.isChecked();
      });
      return data;
    };
  }

  onFormSuccess(result, context) {
    if (this.config.resetOnSuccess && result.operation === "insert") {
      this.instances.forEach((toggle) => {
        if (this.config.defaultState !== undefined) {
          toggle.setState(this.config.defaultState);
        }
      });
    }
  }

  getToggle(index) {
    return this.instances[index] || null;
  }

  getAllToggles() {
    return this.instances;
  }

  destroy() {
    this.instances.forEach((toggle) => {
      if (toggle.destroy) {
        toggle.destroy();
      }
    });
    this.instances = [];
  }
}
