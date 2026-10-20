import { FormControllerFactory } from "js/core/validation/factory/FormControllerFactory";
import BaseHandler from "./BaseHandler";

export default class FormHandler extends BaseHandler {
  constructor(form, options = {}) {
    const mergedOptions = {
      processors: {
        enabled: true,
        redirect: {
          enabled: true,
          config: {
            redirectOnInsert: true,
            redirectOnUpdate: false,
            redirectOnDelete: true,
            operationDelays: { insert: 1500, update: 0, delete: 1500 }
          }
        },
        custom: []
      },
      enableRedirectProcessor: options.enableRedirectProcessor !== false,
      ...options
    };

    super({
      ...mergedOptions,
      loggerName: `FormHandler:${form.getAttribute("id") || "unknown"}`
    });

    this.form = form;

    // FormHandler-specific options
    this.options = {
      rulesName: form.dataset.validationRules || "defaultRules",
      enableRealTime: true,
      submissionMode: "ajax",
      ajaxHandler: true,
      ajaxOptions: { timeout: 30000, json: true, headers: {} },
      componentsManager: null,
      customDataProcessors: [],
      onInitialize: null,
      processors: mergedOptions.processors,
      enableRedirectProcessor: mergedOptions.enableRedirectProcessor,
      feedbackService: mergedOptions.feedbackService || null,
      ...mergedOptions
    };

    // Core state
    this.formController = null;
    this.isInitialized = false;
    this.submitButton = null;
    this.componentsManager = options.componentsManager || null;

    // Bound handlers
    this._boundErrorHandler = null;
    this._boundSuccessHandler = null;
    this._boundValidationStartHandler = null;
    this._boundValidationEndHandler = null;
  }

  async initialize() {
    if (this.isInitialized) return this;

    try {
      this.logger.debug("Initializing form handler");

      // ✅ Build processors using BaseHandler method
      const responseProcessors = await this.buildProcessors();

      // ✅ Store processors for later use
      this.processors = responseProcessors;

      this.logger.debug(`Built ${responseProcessors.length} processors`, {
        names: responseProcessors.map((p) => p.constructor.name)
      });

      // ✅ Filter out RedirectProcessor for FormController (it will be handled by BaseHandler)
      const validatorProcessors = responseProcessors.filter(
        (p) => p.constructor.isValidatorProcessor === true
      );
      this.logger.debug("ValidatorProcessors: ", validatorProcessors);
      this.formController = FormControllerFactory.createFormController(this.form, {
        rulesName: this.options.rulesName,
        enableRealTime: this.options.enableRealTime,
        submissionMode: this.options.submissionMode,
        ajaxHandler: this.options.ajaxHandler,
        ajaxOptions: this.options.ajaxOptions,
        // ✅ Pass only non-redirect processors to FormController
        responseProcessors: validatorProcessors,
        // ✅ Disable internal processor creation
        enableRedirectProcessor: false
      });

      if (this.componentsManager) {
        this.formController.componentsManager = this.componentsManager;
      }

      this.enhanceDataProcessing();
      await this.formController.initialize();
      this.setupEventHandlers();
      this.findSubmitButton();

      this.isInitialized = true;
      this.logger.success("Form handler initialized successfully");

      if (this.options.onInitialize) {
        this.options.onInitialize(this);
      }

      return this;
    } catch (error) {
      this.logger.error("Failed to initialize form handler:", error);
      throw error;
    }
  }

  enhanceDataProcessing() {
    if (!this.formController?.dataProcessor) return;

    const originalProcessFormData = this.formController.dataProcessor.processFormData;

    this.formController.dataProcessor.processFormData = (form) => {
      let data = originalProcessFormData.call(this.formController.dataProcessor, form);
      // console.log(data);
      if (this.componentsManager) {
        data = this.componentsManager.getFormDataForComponents(data);
      }

      if (this.options.customDataProcessors.length > 0) {
        this.options.customDataProcessors.forEach((processor) => {
          if (typeof processor === "function") {
            data = processor(data, form, this);
          }
        });
      }

      return data;
    };
  }

  setupEventHandlers() {
    if (!this.formController?.form) return;

    this._boundErrorHandler = (e) => {
      const { result, context, error } = e.detail || {};
      this.logger.error("Form submission failed:", error || result);

      const operation = this._determineOperation(result, context);
      const status = error?.status ?? result?.status ?? null;

      const errorResult = result || {
        success: false,
        error: error?.message || result?.error || "An error occurred",
        status
      };

      const errorContext = {
        ...context,
        operation,
        isError: true,
        originalError: error
      };

      this.processResponse(errorResult, errorContext).catch((err) => {
        this.logger.debug("Error response processed by BaseHandler:", err);
      });
    };

    this._boundSuccessHandler = (e) => {
      const { result, context } = e.detail || {};
      this.logger.debug("Form submission successful", { result, context });

      const operation = this._determineOperation(result, context);

      this.processResponse(result, {
        ...context,
        operation: operation,
        isDeletion: operation === "delete" || operation === "destroy"
      })
        .then(() => {
          if (this.options.onSuccess) {
            this.options.onSuccess(result, context, this);
          }
        })
        .catch((err) => {
          this.logger.warn("Response processing failed:", err);
        });
    };

    this._boundValidationStartHandler = () => this.setSubmitButtonLoading(true);
    this._boundValidationEndHandler = () => this.setSubmitButtonLoading(false);

    // ── NEW: route container-level validation errors to the feedback service ──
    // Fired by FormController.displayErrors when a field name has no DOM
    // target (e.g. `movements` failing `array: true` when no rows exist).
    // Field-level errors still render inline; only orphan errors reach here.
    this._boundValidationErrorHandler = (e) => {
      const { message, fieldName, form } = e.detail || {};
      if (!message) return;
      if (form && form !== this.formController.form) return;

      const service = this.options.feedbackService;
      if (!service) {
        this.logger.warn(
          `form:validation-error received but no feedbackService wired (field: ${fieldName})`
        );
        return;
      }

      const plan = service.reconcile(
        {
          success: false,
          operation: "update", // no server operation; update is the safe default
          status: 422, // 422-class: validation failure
          error: message,
          feedback: {
            extra: { fieldName, source: "client-validation" }
          }
        },
        { scenario: "submit", form: this.formController.form }
      );

      service.execute(plan);
    };

    this.formController.form.addEventListener("form:ajax-error", this._boundErrorHandler);
    this.formController.form.addEventListener("form:ajax-success", this._boundSuccessHandler);
    this.formController.form.addEventListener(
      "form:validation-start",
      this._boundValidationStartHandler
    );
    this.formController.form.addEventListener(
      "form:validation-end",
      this._boundValidationEndHandler
    );
    this.formController.form.addEventListener(
      "form:validation-error",
      this._boundValidationErrorHandler
    );
  }

  _isValidationError(result, error) {
    const status = error?.status || result?.status;
    if (status === 422) return true;
    if (result?.errors && typeof result.errors === "object") return true;
    if (result?.validationErrors) return true;
    return false;
  }

  findSubmitButton() {
    const internal = this.form.querySelector('button[type="submit"], input[type="submit"]');
    if (internal) {
      this.submitButton = internal;
      return internal;
    }

    const formId = this.form.getAttribute("id");
    if (formId) {
      const external = document.querySelector(
        `button[form="${CSS.escape(formId)}"][type="submit"]`
      );
      if (external) this.submitButton = external;
      return external;
    }

    return null;
  }

  setSubmitButtonLoading(isLoading) {
    if (!this.submitButton) return;

    if (isLoading) {
      this.submitButton.classList.add("loading");
      this.submitButton.setAttribute("disabled", "");
      if (this.submitButton.tagName === "BUTTON" || this.submitButton.tagName === "INPUT") {
        this.submitButton.dataset.originalText =
          this.submitButton.textContent || this.submitButton.value;
        this.submitButton.textContent = "Submitting...";
      }
    } else {
      this.submitButton.classList.remove("loading");
      this.submitButton.removeAttribute("disabled");
      if (this.submitButton.dataset.originalText) {
        this.submitButton.textContent = this.submitButton.dataset.originalText;
        delete this.submitButton.dataset.originalText;
      }
    }
  }

  enableRealTimeValidation() {
    if (this.formController?.realTimeValidator) {
      this.formController.realTimeValidator.enable();
      this.logger.debug("Real-time validation enabled");
    }
  }

  disableRealTimeValidation() {
    if (this.formController?.realTimeValidator) {
      this.formController.realTimeValidator.disable();
      this.logger.debug("Real-time validation disabled");
    }
  }
  validateAll(targets = null) {
    if (!this.formController) {
      this.logger.warn("validateAll called without a validator");
      return false;
    }

    try {
      return this.formController.validate(targets);
    } catch (error) {
      this.logger.error("Validation failed:", error);
      return false;
    }
  }
  // async validateAll() {
  //   if (!this.formController) return false;
  //   try {
  //     const formData = this.formController.dataProcessor.processFormData(this.form);
  //     this.formController.validator.formData = formData;
  //     return await this.formController.validator.validateAll();
  //   } catch (error) {
  //     this.logger.error("Validation failed:", error);
  //     return false;
  //   }
  // }

  validateField(fieldName) {
    if (!this.formController) return false;
    return this.validateAll([fieldName]);
  }

  async submit() {
    if (!this.formController) {
      throw new Error("FormHandler not initialized");
    }
    this.enableRealTimeValidation();
    return this.formController.handleSubmit(
      new Event("submit", { bubbles: true, cancelable: true })
    );
  }

  clearAllErrors() {
    if (this.formController?.errorService) {
      this.formController.errorService.clearAllErrors();
    }
  }

  clearFieldError(field) {
    if (this.formController?.errorService) {
      this.formController.errorService.clearError(field);
    }
  }

  getFormData() {
    if (this.formController?.dataProcessor) {
      return this.formController.dataProcessor.processFormData(this.form);
    }
    return new FormData(this.form);
  }

  setCustomData(key, value) {
    if (!this._customData) this._customData = {};
    this._customData[key] = value;
  }

  updateProcessorConfig(processorType, config) {
    const processor = this.processors.find(
      (p) => p.constructor.name === `${processorType}Processor` // was: this.formController?.responseProcessors
    );

    if (processor && processor.options) {
      Object.assign(processor.options, config);
      this.logger.debug(`Updated ${processorType}Processor config`, config);
    }
  }

  getStatus() {
    return {
      isInitialized: this.isInitialized,
      hasValidator: !!this.formController,
      formId: this.form.getAttribute("id"),
      formAction: this.form.action,
      rulesName: this.options.rulesName,
      hasComponentsManager: !!this.componentsManager,
      enableRedirectProcessor: this.options.enableRedirectProcessor,
      processors: this.processors?.map((p) => p.constructor.name) || [] // was: this.formController?.responseProcessors?.map(...)
    };
  }

  destroy() {
    if (this.formController?.form) {
      const form = this.formController.form;
      if (this._boundErrorHandler)
        form.removeEventListener("form:ajax-error", this._boundErrorHandler);
      if (this._boundSuccessHandler)
        form.removeEventListener("form:ajax-success", this._boundSuccessHandler);
      if (this._boundValidationStartHandler)
        form.removeEventListener("form:validation-start", this._boundValidationStartHandler);
      if (this._boundValidationEndHandler)
        form.removeEventListener("form:validation-end", this._boundValidationEndHandler);
      if (this._boundValidationErrorHandler)
        // ← NEW
        form.removeEventListener("form:validation-error", this._boundValidationErrorHandler);
    }

    this._boundErrorHandler = null;
    this._boundSuccessHandler = null;
    this._boundValidationStartHandler = null;
    this._boundValidationEndHandler = null;
    this._boundValidationErrorHandler = null; // ← NEW

    if (this.formController) {
      this.formController.destroy();
      this.formController = null;
    }

    this.isInitialized = false;
    this.submitButton = null;
    this.componentsManager = null;

    super.destroy();

    this.logger.debug("Form handler destroyed");
  }
}
