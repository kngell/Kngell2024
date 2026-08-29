export default class RadioOptionsPlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.instance = null;
  }

  async init() {
    try {
      const RadioOptions = (await import("js/components/Options/RadioOptions")).default;

      const optionsContainer = document.querySelector(this.config.containerSelector || ".options");
      if (!optionsContainer) {
        this.manager.logger.warn("Radio options container not found");
        return this;
      }

      const firstRadio = optionsContainer.querySelector('input[type="radio"]');
      if (!firstRadio) {
        this.manager.logger.warn("No radio inputs found");
        return this;
      }

      const radioName = firstRadio.name;
      if (!radioName) {
        this.manager.logger.warn("Radio inputs have no name attribute");
        return this;
      }

      // Get initial value from hidden input or config
      let initialValue = this.config.defaultValue || null;
      const hiddenInput = document.querySelector(`input[name="${radioName}"][type="hidden"]`);
      if (hiddenInput?.value) {
        initialValue = hiddenInput.value.toLowerCase();
      }

      this.instance = new RadioOptions(optionsContainer, {
        value: initialValue,
        onChange: (event) => {
          // Update hidden input if it exists
          if (hiddenInput) {
            hiddenInput.value = event.value;
          }

          // Call custom onChange handler from config
          if (this.config.onChange) {
            this.config.onChange(event, this.manager);
          }

          // Call manager's onRadioChange if it exists
          if (this.manager.onRadioChange) {
            this.manager.onRadioChange(event);
          }
        }
      });

      this.manager.logger.debug("RadioOptionsPlugin initialized");
      return this;
    } catch (error) {
      this.manager.logger.error("RadioOptionsPlugin initialization failed:", error);
      return this;
    }
  }

  getDataProcessor() {
    return (data, formEl) => {
      if (this.instance) {
        const value = this.instance.getValue();
        if (value !== null && value !== undefined) {
          const fieldName = this.config.fieldName || "option";
          data[fieldName] = value;
        }
      }
      return data;
    };
  }

  onFormSuccess(result, context) {
    // Reset radio options on success if configured
    if (this.config.resetOnSuccess && result.operation === "insert") {
      if (this.instance && this.config.defaultValue !== undefined) {
        this.instance.setValue(this.config.defaultValue);
      }
    }
  }

  getValue() {
    return this.instance ? this.instance.getValue() : null;
  }

  setValue(value) {
    if (this.instance) {
      this.instance.setValue(value);
    }
  }

  destroy() {
    if (this.instance) {
      this.instance.destroy();
      this.instance = null;
    }
  }
}
