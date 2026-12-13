import BrowserLogger from "js/core/utils/BrowserLogger";
import {
  flattenToBracketNotation,
  treeToFormData
} from "js/core/validation/Utils/serializeFormTree";
import { FormTokenSource } from "js/core/csrf/TokenSource";

const logger = new BrowserLogger("FormSubmitter");

export default class FormSubmitter {
  constructor(options, controller) {
    this.controller = controller;
    this.form = controller.form;
    this.listFields = options.listFields ?? [];

    this.ajaxHandler = options.ajaxHandler || null;
    this.submissionMode = options.submissionMode || "ajax";
    this.customSubmitHandler = options.customSubmitHandler || null;
    this.ajaxOptions = options.ajaxOptions || {};

    this.isSubmitting = false;

    logger.debug("FormSubmitter constructed", {
      submissionMode: this.submissionMode,
      hasAjaxHandler: !!this.ajaxHandler,
      hasCustomSubmitHandler: !!this.customSubmitHandler
    });
  }
  async handleSubmit(event, { retryCount = 0, tokenSource = null } = {}) {
    const isRetry = retryCount > 0;

    if (this.isSubmitting && !isRetry) {
      logger.warn("Form is already submitting — ignoring duplicate submit");
      return;
    }

    const hadLock = this.isSubmitting;
    if (!isRetry) this.isSubmitting = true;

    try {
      this.controller.validationEngine?.realTimeValidator?.disable();
      logger.debug(`handleSubmit() started (retry=${retryCount})`);
      this.controller.clearErrors();

      const tree = this.controller.getFormData();

      const valid = this.controller.validate(null, tree);
      if (!valid) {
        logger.debug("Client validation failed — aborting submission");
        setTimeout(() => this.controller.scrollToFirstError(), 50);
        throw new Error("Form validation failed");
      }

      if (this.customSubmitHandler) {
        logger.debug("Delegating to customSubmitHandler");
        return await this.customSubmitHandler(this.form, this.controller, tree);
      }

      return await this.submitWithMode(tree, { retryCount, tokenSource });
    } finally {
      if (!isRetry) this.isSubmitting = false;
      this.controller.validationEngine?.realTimeValidator?.enable();
      logger.trace("handleSubmit() finished");
    }
  }

  async submitWithMode(tree, ctx = {}) {
    logger.debug(`Submission mode: ${this.submissionMode}`);
    switch (this.submissionMode) {
      case "direct":
        return await this.submitDirect();
      case "ajax":
        return await this.submitViaAjax(tree, ctx);
      case "mixed":
        try {
          return await this.submitViaAjax(tree, ctx);
        } catch (error) {
          logger.warn("AJAX submission failed, falling back to direct:", error);
          return await this.submitDirect();
        }
      default:
        throw new Error(`Unknown submission mode: ${this.submissionMode}`);
    }
  }

  async submitDirect() {
    logger.debug("Submitting form directly (native POST)");
    return this.controller.binder
      .withSubmitListenerDetached(() => {
        const tempForm = document.createElement("form");
        tempForm.method = this.form.method || "POST";
        tempForm.action = this.form.action;
        tempForm.style.display = "none";

        const inputs = this.form.querySelectorAll("input, select, textarea");
        logger.trace(`Cloning ${inputs.length} input(s) into temp form`);
        inputs.forEach((input) => tempForm.appendChild(input.cloneNode(true)));

        document.body.appendChild(tempForm);
        tempForm.submit();
      })
      .then(() => ({ success: true, mode: "direct" }));
  }
  async submitViaAjax(tree, { retryCount = 0, tokenSource = null } = {}) {
    if (!this.ajaxHandler) {
      throw new Error("AJAX submission requires an AjaxHandler instance");
    }

    const hasFileUploads = this.hasFileUploads();
    const source = tokenSource ?? new FormTokenSource(this.form);

    logger.debug(`submitViaAjax() — file uploads: ${hasFileUploads}, retry: ${retryCount}`);

    const retryRequest = async (nextRetryCount) => {
      // Full lifecycle on retry: re-validate, re-serialize, re-submit.
      return this.handleSubmit(new Event("submit", { cancelable: true }), {
        retryCount: nextRetryCount,
        tokenSource: source
      });
    };

    const result = hasFileUploads
      ? await this.submitFileUploadForm(tree)
      : await this.submitRegularForm(tree);

    return this.controller.processAjaxResult(result, {
      tokenSource: source,
      retryRequest,
      retryCount
    });
  }

  async submitRegularForm(tree) {
    logger.trace(`POST (regular) → ${this.form.action}`);

    const params = flattenToBracketNotation(tree, this.listFields);

    return await this.ajaxHandler.post(this.form.action, params.toString(), {
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json",
        ...this.ajaxOptions.headers
      },
      timeout: this.ajaxOptions.timeout || 30000,
      ...this.ajaxOptions
    });
  }

  async submitFileUploadForm(tree) {
    logger.trace(`POST (multipart) → ${this.form.action}`);
    const formData = treeToFormData(tree, this.listFields);

    return await this.ajaxHandler.post(this.form.action, formData, {
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json",
        ...this.ajaxOptions.headers
      },
      timeout: this.ajaxOptions.timeout || 30000,
      ...this.ajaxOptions
    });
  }

  async submit(options = {}) {
    const mergedOptions = { mode: this.submissionMode, ...options };
    logger.debug(`submit() with mode=${mergedOptions.mode}`);

    const tree = this.controller.getFormData();
    if (!this.controller.validate(null, tree)) {
      throw new Error("Form validation failed");
    }
    if (mergedOptions.mode === "direct") return await this.submitDirect();
    if (mergedOptions.mode === "ajax") return await this.submitViaAjax(tree);
    return await this.submitWithMode(tree);
  }

  hasFileUploads() {
    const fileInputs = this.form.querySelectorAll('input[type="file"]');
    return Array.from(fileInputs).some((input) => input.files.length > 0);
  }
}
