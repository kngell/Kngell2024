// js/components/Managers/SimplePageMain.js
import BaseFormManager from "js/components/Managers/BaseFormManager";

export default class SimplePageMain extends BaseFormManager {
  constructor(options = {}) {
    super({
      resetOnSuccess: options.resetOnSuccess !== undefined ? options.resetOnSuccess : true,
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
              insert: 1500,
              update: 0,
              delete: 1500
            }
          }
        }
      },
      ...options
    });

    // No plugins needed
  }

  getFormSelector() {
    return 'form#simple-form, form[data-validate="true"][data-validation-rules*="simpleRules"]';
  }

  getValidationRules() {
    return "simpleRules";
  }

  getDeletionModalConfig() {
    return {
      title: "Cancel",
      message: "Are you sure you want to cancel?",
      confirmText: "Yes, Cancel",
      cancelText: "No, Continue"
    };
  }

  onSuccess(result, context) {
    this.logger.success("Form submitted successfully", result);
    super.onSuccess(result, context);
  }

  async _init() {
    await super._init();
    // No additional components
  }

  destroy() {
    super.destroy();
  }
}

// Initialize only for Simple form
function initSimplePage() {
  const form = document.querySelector(
    'form#simple-form, form[data-validate="true"][data-validation-rules*="simpleRules"]'
  );

  if (form && !window._simplePageInitialized) {
    window._simplePageInitialized = true;
    const instance = new SimplePageMain();
    instance._init();
    window.SimplePageMain = instance;
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initSimplePage);
} else {
  initSimplePage();
}
