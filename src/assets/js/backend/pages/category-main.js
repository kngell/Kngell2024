import BaseFormManager from "js/components/Managers/BaseFormManager";
import DropzonePlugin from "js/Plugins/DropzonePlugin";
import CustomSelectPlugin from "js/Plugins/CustomSelectPlugin";

export default class CategoryMain extends BaseFormManager {
  constructor(options = {}) {
    super({
      resetOnSuccess: options.resetOnSuccess !== undefined ? options.resetOnSuccess : true,
      resetCustomSelectsOnSuccess: true,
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
              insert: 1500,
              update: 0,
              delete: 1500
            }
          }
        }
      },
      ...options
    });

    // Register plugins with their configs
    this.registerPlugin(DropzonePlugin, {
      dropzoneConfig: options.dropzoneConfig || {},
      resetOnSuccess: options.resetOnSuccess !== undefined ? options.resetOnSuccess : true
    });

    this.registerPlugin(CustomSelectPlugin, {
      initDelay: options.customSelectInitDelay || 50,
      resetOnSuccess: true,
      getCustomSelectConfigs: () => this.getCustomSelectConfigs()
    });

    this.priceRangeBrackets = null;
  }

  getFormSelector() {
    return 'form[data-validate="true"][data-validation-rules*="categoryRules"], form#category-frm';
  }

  getValidationRules() {
    return "categoryRules";
  }

  getCustomSelectConfigs() {
    return [
      {
        selector: ".input-field.custom-select",
        placeholder: "Select parent category...",
        fieldName: "parent_id",
        onSelect: (value, text, item) => {
          this.logger.debug("Parent category selected:", { value, text });
          if (this.formHandler) {
            this.formHandler.validateField("parent_id", value);
          }
        }
      }
    ];
  }

  getDeletionModalConfig() {
    return {
      // Any deletion modal overrides
    };
  }

  onSuccess(result, context) {
    this.logger.success("Category form submitted successfully", result);

    // Call parent onSuccess (handles form reset if enabled)
    super.onSuccess(result, context);
  }

  async _init() {
    await super._init();
    await this.initPriceRangeBrackets();
  }

  async initPriceRangeBrackets() {
    try {
      const { default: PriceRangeBrackets } = await import(
        /* webpackChunkName: "price-range" */
        "js/components/PriceRange/priceRangeBrackets"
      );
      this.priceRangeBrackets = new PriceRangeBrackets();
      this.logger.debug("PriceRangeBrackets initialized successfully");
    } catch (error) {
      this.logger.warn("Failed to initialize PriceRangeBrackets:", error);
    }
  }

  // Public API for backward compatibility
  getDropzones() {
    const plugin = this.getPlugin("DropzonePlugin");
    return plugin ? plugin.instances : [];
  }

  getCustomSelects() {
    const plugin = this.getPlugin("CustomSelectPlugin");
    return plugin ? plugin.instances : [];
  }

  getCustomSelect(selector) {
    const plugin = this.getPlugin("CustomSelectPlugin");
    if (!plugin) return null;
    return plugin.instances.find((cs) => cs.selector === selector);
  }

  resetAllCustomSelects() {
    const plugin = this.getPlugin("CustomSelectPlugin");
    if (plugin) {
      plugin.resetAll();
    }
  }

  destroy() {
    if (this.priceRangeBrackets) {
      this.priceRangeBrackets.destroy();
      this.priceRangeBrackets = null;
    }
    super.destroy();
  }
}

// Initialize only for Category form
function initCategoryMain() {
  const categoryForm = document.querySelector(
    'form[data-validation-rules*="categoryRules"], form#category-frm'
  );

  if (categoryForm && !window._categoryMainInitialized) {
    window._categoryMainInitialized = true;
    const instance = new CategoryMain();
    instance._init();
    window.CategoryMain = instance;
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initCategoryMain);
} else {
  initCategoryMain();
}
