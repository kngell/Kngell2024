import ValidationService from "js/core/validation/Handlers/ValidationService";
import FormDataProcessor from "js/core/validation/Handlers/FormDataProcessor";
import ErrorDisplayService from "js/core/validation/Handlers/ErrorDisplayService";
import FormController from "js/core/controllers/FormController";
import AjaxHandler from "js/core/utils/AjaxHandler";

export class FormControllerFactory {
  /**
   * Create a FormController instance.
   *
   * @param {HTMLFormElement} form
   * @param {Object} options
   * @returns {FormController}
   */
  static createFormController(form, options = {}) {
    const validationService = ValidationService.getInstance();
    const errorService = new ErrorDisplayService();
    const dataProcessor = new FormDataProcessor();

    const rulesName = options.rulesName || form.dataset.validationRules || "defaultRules";

    const ajaxHandler = this.resolveAjaxHandler(form, options);

    const submissionMode = options.submissionMode || form.dataset.submissionMode || "ajax";

    // ✅ Only custom processors - no RedirectProcessor or NotificationProcessor
    const responseProcessors = this.buildResponseProcessors(options);

    return new FormController({
      form,
      validationService,
      errorService,
      dataProcessor,
      rulesName,
      enableRealTime: options.enableRealTime !== false,
      ajaxHandler,
      submissionMode,
      customSubmitHandler: options.customSubmitHandler,
      ajaxOptions: options.ajaxOptions,
      responseProcessors,
      notificationPublisher: options.notificationPublisher || null,
      listFields: options.listFields ?? []
    });
  }

  static resolveAjaxHandler(form, options) {
    if (options.ajaxHandler === true) {
      return new AjaxHandler();
    }

    if (options.ajaxHandler && typeof options.ajaxHandler.request === "function") {
      return options.ajaxHandler;
    }

    if (form.dataset.ajaxHandler === "true") {
      return new AjaxHandler();
    }

    return null;
  }

  static buildResponseProcessors(options) {
    const processors = [];

    // ✅ Custom processors only (entity events, etc.)
    if (Array.isArray(options.responseProcessors)) {
      processors.push(...options.responseProcessors);
    }

    return processors;
  }

  /**
   * Create a FormController with AJAX enabled.
   */
  static createAjaxFormController(form, options = {}) {
    return this.createFormController(form, {
      ...options,
      submissionMode: "ajax",
      ajaxHandler: options.ajaxHandler !== false
    });
  }

  /**
   * Create a FormController for modal forms.
   */
  static createModalFormController(form, options = {}) {
    return this.createFormController(form, {
      ...options,
      submissionMode: "ajax",
      ajaxHandler: options.ajaxHandler !== false,
      enableRealTime: options.enableRealTime !== false
    });
  }

  static createFormControllers(
    selector = 'form[data-validate="true"]',
    options = {},
    formSpecificOptions = null
  ) {
    const forms = document.querySelectorAll(selector);

    return Array.from(forms).map((form) => {
      const formOptions = {
        ...options,
        ...(formSpecificOptions ? formSpecificOptions(form) : {})
      };
      return this.createFormController(form, formOptions);
    });
  }

  /**
   * Initialize all forms on the page.
   */
  static initializeAllForms() {
    const forms = document.querySelectorAll('form[data-validate="true"]');

    const validators = [];
    const promises = [];

    forms.forEach((form) => {
      try {
        const validator = this.createFormController(form, {
          submissionMode: form.dataset.submissionMode,
          ajaxHandler: form.dataset.ajaxHandler === "true",
          enableRealTime: form.dataset.realTime !== "false"
        });

        validators.push(validator);
        promises.push(validator.initialize());
      } catch (error) {
        console.error(
          `Failed to initialize form: ${form.getAttribute("id") || "anonymous"}`,
          error
        );
      }
    });

    window.__formValidators = validators;
    return Promise.allSettled(promises);
  }

  /**
   * Quick form — no real-time validation.
   */
  static createQuickFormController(form, options = {}) {
    return this.createFormController(form, {
      ...options,
      enableRealTime: false
    });
  }
}
