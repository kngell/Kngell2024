import BrowserLogger from "js/core/utils/BrowserLogger";
import Validator from "js/core/validation/Validator";
import RealTimeValidator from "js/core/validation/Handlers/RealTimeValidator";

const logger = new BrowserLogger("ValidationEngine");

export default class ValidationEngine {
  constructor(options, form) {
    this.form = form;
    this.validationService = options.validationService;
    this.dataProcessor = options.dataProcessor;
    this.errorService = options.errorService;
    this.rulesName = options.rulesName;
    this.enableRealTime = options.enableRealTime;

    this.validator = null;
    this.realTimeValidator = null;

    logger.debug("ValidationEngine constructed", { rulesName: this.rulesName });
  }

  async initialize() {
    logger.debug(`Loading validation rules: ${this.rulesName}`);
    const { rules, settings } = await this.validationService.load(this.rulesName);
    logger.debug(
      `Loaded rules: ${Object.keys(rules || {}).length} field(s), ` +
        `settings: ${JSON.stringify(settings)}`
    );

    this.validator = new Validator(rules, {}, settings);

    this.form._validator = this.validator;

    if (this.enableRealTime) {
      this.setupRealTimeValidation();
    }
  }

  setupRealTimeValidation() {
    logger.debug("Enabling realtime validation");
    this.realTimeValidator = new RealTimeValidator({
      form: this.form,
      validator: this.validator,
      dataProcessor: this.dataProcessor,
      errorService: this.errorService
    });
    this.realTimeValidator.enable();
  }

  validate(targets = null, tree = null) {
    logger.trace("validate()", { targets, precomputedTree: !!tree });

    const formData = tree ?? this.dataProcessor.processFormData(this.form);
    this.validator.formData = formData;

    const isValid = this.validator.validateAll(targets);
    logger.debug(`validate() → ${isValid ? "valid" : "invalid"}`);

    if (!isValid) {
      this.displayErrors(this.validator.getErrors());
    }
    return isValid;
  }

  // validate(targets = null) {
  //   logger.trace("validate()", { targets });
  //   const formData = this.dataProcessor.processFormData(this.form);
  //   this.validator.formData = formData;

  //   const isValid = this.validator.validateAll(targets);
  //   logger.debug(`validate() → ${isValid ? "valid" : "invalid"}`);

  //   if (!isValid) {
  //     this.displayErrors(this.validator.getErrors());
  //   }
  //   return isValid;
  // }

  validateField(field, tree = null) {
    logger.trace(`validateField(${field?.name})`);

    const formData = tree ?? this.dataProcessor.processFormData(this.form);
    this.validator.formData = formData;

    const isValid = this.validator.validateField(field.name);

    if (!isValid) {
      const errors = this.validator.getErrors();
      if (errors[field.name]) {
        logger.debug(`Field "${field.name}" invalid`, errors[field.name]);
        this.errorService.displayError(field, errors[field.name]);
      }
    } else {
      this.errorService.clearError(field);
    }
    return isValid;
  }

  // validateField(field) {
  //   logger.trace(`validateField(${field?.name})`);
  //   const formData = this.dataProcessor.processFormData(this.form);
  //   this.validator.formData = formData;

  //   const isValid = this.validator.validateField(field.name);

  //   if (!isValid) {
  //     const errors = this.validator.getErrors();
  //     if (errors[field.name]) {
  //       logger.debug(`Field "${field.name}" invalid`, errors[field.name]);
  //       this.errorService.displayError(field, errors[field.name]);
  //     }
  //   } else {
  //     this.errorService.clearError(field);
  //   }
  //   return isValid;
  // }

  getFieldError(fieldName) {
    const formData = this.dataProcessor.processFormData(this.form);
    this.validator.formData = formData;
    this.validator.validateField(fieldName);
    return this.validator.getErrors()[fieldName];
  }

  displayErrors(errors) {
    const fields = Object.keys(errors || {});
    logger.debug(`displayErrors() for ${fields.length} field(s)`, fields);

    Object.entries(errors).forEach(([fieldName, error]) => {
      const field = this.findField(fieldName);
      if (field) {
        this.errorService.displayError(field, error);
        return;
      }

      // Container-level error (e.g. `movements` failing `array: true`)
      logger.debug(`No DOM target for "${fieldName}"; dispatching form:validation-error`);
      this.form.dispatchEvent(
        new CustomEvent("form:validation-error", {
          detail: {
            fieldName,
            message: error.message,
            classes: error.classes,
            form: this.form,
            source: "client-validation"
          },
          bubbles: true
        })
      );
    });

    setTimeout(() => this.errorService.scrollToFirstError(this.form), 50);
  }

  findField(fieldName) {
    let field = this.form.querySelector(`[name="${fieldName}"]`);
    if (!field) {
      const escapedName = fieldName.replace(/$$/g, "\\[").replace(/$$/g, "\\]");
      field = this.form.querySelector(`[name="${escapedName}"]`);
    }
    if (!field) {
      field = this.form.querySelector(`[data-field="${fieldName}"]`);
    }
    return field;
  }

  clearErrors() {
    return this.errorService.clearAllErrors(this.form);
  }

  scrollToFirstError() {
    return this.errorService.scrollToFirstError(this.form);
  }

  destroy() {
    if (this.realTimeValidator) {
      logger.debug("Destroying RealTimeValidator");
      this.realTimeValidator.destroy();
      this.realTimeValidator = null;
    }
  }
}
