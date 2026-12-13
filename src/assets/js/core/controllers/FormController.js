import BrowserLogger from "js/core/utils/BrowserLogger";
import ValidationEngine from "./form/ValidationEngine";
import FormSubmitter from "./form/FormSubmitter";
import ResponsePipeline from "./form/ResponsePipeline";
import ServerErrorRenderer from "./form/ServerErrorRenderer";
import FormEventBinder from "./form/FormEventBinder";

const logger = new BrowserLogger("FormController");

export default class FormController {
  constructor(options) {
    logger.debug("Constructing FormController", {
      rulesName: options.rulesName,
      submissionMode: options.submissionMode || "ajax",
      enableRealTime: !!options.enableRealTime,
      hasAjaxHandler: !!options.ajaxHandler,
      hasCustomSubmitHandler: !!options.customSubmitHandler,
      responseProcessorCount: (options.responseProcessors || []).length
    });

    this.form = options.form;
    this.dataProcessor = options.dataProcessor;

    // Concern #1 — validation + realtime
    this.validationEngine = new ValidationEngine(options, this.form);

    // Concern #3 — response interpretation (no DOM, no submission)
    this.responsePipeline = new ResponsePipeline(options);

    // Concern #4 — server-error rendering (DOM, but no ajax/submission)
    this.serverErrorRenderer = new ServerErrorRenderer(options.errorService, this.form);

    // Concern #2 — submission modes; needs the facade for validate()/processAjaxResult()
    this.submitter = new FormSubmitter(options, this);

    // Concern #5 — DOM binding (submit listener, button state, teardown)
    this.binder = new FormEventBinder(this.form, this);

    // Expose the underlying Validator for legacy `form._validator` consumers
    this.validator = null;
  }

  async initialize() {
    logger.debug("initialize() called");

    try {
      await this.validationEngine.initialize();

      // Mirror the underlying Validator onto the facade so anything reading
      // `formController.validator` (or `form._validator`) still works.
      this.validator = this.validationEngine.validator;

      this.binder.attach();
      this.form.dataset.validatorInitialized = "true";

      logger.success(
        `FormController initialized for form: ${this.form.getAttribute("id") || "anonymous"}`
      );
    } catch (error) {
      logger.error("Failed to initialize FormController:", error);
      throw error;
    }
  }
  // FormController
  getFormData() {
    const tree = this.validationEngine.dataProcessor.processFormData(this.form);
    console.log("[FormController.getFormData]", {
      keys: Object.keys(tree ?? {}),
      occurred_at: tree?.occurred_at,
      inspection_date: tree?.inspection_date,
      movementsIsArray: Array.isArray(tree?.movements),
      movementsLength: Array.isArray(tree?.movements) ? tree.movements.length : null,
      isPlainObject: tree && tree.constructor?.name
    });
    return tree;
  }
  // getFormData() {
  //   return this.validationEngine.dataProcessor.processFormData(this.form);
  // }
  clearErrors() {
    this.validationEngine.errorService.clearAllErrors(this.form);
  }
  scrollToFirstError() {
    this.validationEngine.errorService.scrollToFirstError(this.form);
  }
  // ── Validation surface (delegates to ValidationEngine) ──
  validate(targets = null, tree = null) {
    return this.validationEngine.validate(targets, tree);
  }
  validateField(field, tree = null) {
    return this.validationEngine.validateField(field, tree);
  }
  getFieldError(fieldName) {
    return this.validationEngine.getFieldError(fieldName);
  }
  clearErrors() {
    return this.validationEngine.clearErrors();
  }
  scrollToFirstError() {
    return this.validationEngine.scrollToFirstError();
  }

  // ── Submission surface (delegates to FormSubmitter) ──
  handleSubmit(event) {
    return this.submitter.handleSubmit(event);
  }
  submit(options = {}) {
    return this.submitter.submit(options);
  }

  // ── Response surface (delegates to ResponsePipeline + renderer) ──
  processAjaxResult(result, extraContext = {}) {
    return this.responsePipeline.process(result, this, extraContext);
  }
  addResponseProcessor(p) {
    this.responsePipeline.addResponseProcessor(p);
    return this;
  }
  removeResponseProcessor(p) {
    this.responsePipeline.removeResponseProcessor(p);
    return this;
  }
  displayServerValidationErrors(e) {
    return this.serverErrorRenderer.render(e);
  }

  // ── UI surface ──
  setSubmitButtonState(submitting) {
    return this.binder.setSubmitButtonState(submitting);
  }

  // ── Teardown ──
  destroy() {
    logger.debug("destroy() called");
    this.binder.detach();
    this.validationEngine.destroy();
    this.responsePipeline.destroy();
    delete this.form._validator;
    delete this.form._formValidator;
    delete this.form.dataset.validatorInitialized;
    logger.debug("FormController destroyed");
  }
}
