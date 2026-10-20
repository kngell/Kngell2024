import BrowserLogger from "js/core/utils/BrowserLogger";
import {
  flattenToBracketNotation,
  treeToFormData
} from "js/core/validation/Utils/serializeFormTree";

const logger = new BrowserLogger("FormSubmitter");

export default class FormSubmitter {
  constructor(options, controller) {
    this.controller = controller;
    this.form = controller.form;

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
  async handleSubmit(event) {
    if (this.isSubmitting) {
      logger.warn("Form is already submitting — ignoring duplicate submit");
      return;
    }

    try {
      this.isSubmitting = true;
      logger.debug("handleSubmit() started");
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

      return await this.handleSubmissionBasedOnMode(tree);
    } finally {
      this.isSubmitting = false;
      logger.trace("handleSubmit() finished, isSubmitting reset");
    }
  }

  async handleSubmissionBasedOnMode(tree) {
    logger.debug(`Submission mode: ${this.submissionMode}`);

    switch (this.submissionMode) {
      case "direct":
        await this.submitDirect();
        break;
      case "ajax":
        await this.submitViaAjax(tree);
        break;
      case "mixed":
        try {
          await this.submitViaAjax(tree);
        } catch (error) {
          logger.warn("AJAX submission failed, falling back to direct:", error);
          await this.submitDirect();
        }
        break;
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
  async submitViaAjax(tree) {
    if (!this.ajaxHandler) {
      throw new Error("AJAX submission requires an AjaxHandler instance");
    }

    const hasFileUploads = this.hasFileUploads();
    logger.debug(`submitViaAjax() — file uploads present: ${hasFileUploads}`);

    const result = hasFileUploads
      ? await this.submitFileUploadForm(tree)
      : await this.submitRegularForm(tree);

    return this.controller.processAjaxResult(result);
  }

  // async submitViaAjax() {
  //   if (!this.ajaxHandler) {
  //     throw new Error("AJAX submission requires an AjaxHandler instance");
  //   }

  //   const hasFileUploads = this.hasFileUploads();
  //   logger.debug(`submitViaAjax() — file uploads present: ${hasFileUploads}`);

  //   const result = hasFileUploads
  //     ? await this.submitFileUploadForm()
  //     : await this.submitRegularForm();

  //   return this.controller.processAjaxResult(result);
  // }

  // async submitRegularForm() {
  //   logger.trace(`POST (regular) → ${this.form.action}`);
  //   return await this.ajaxHandler.postForm(this.form.action, this.form, {
  //     headers: {
  //       "X-Requested-With": "XMLHttpRequest",
  //       Accept: "application/json",
  //       ...this.ajaxOptions.headers
  //     },
  //     timeout: this.ajaxOptions.timeout || 30000,
  //     ...this.ajaxOptions
  //   });
  // }
  async submitRegularForm(tree) {
    logger.trace(`POST (regular) → ${this.form.action}`);

    const params = flattenToBracketNotation(tree);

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

  // async submitFileUploadForm() {
  //   logger.trace(`POST (multipart) → ${this.form.action}`);
  //   const formData = new FormData(this.form);
  //   return await this.ajaxHandler.post(this.form.action, formData, {
  //     headers: {
  //       "X-Requested-With": "XMLHttpRequest",
  //       Accept: "application/json",
  //       ...this.ajaxOptions.headers
  //     },
  //     timeout: this.ajaxOptions.timeout || 30000,
  //     ...this.ajaxOptions
  //   });
  // }
  async submitFileUploadForm(tree) {
    logger.trace(`POST (multipart) → ${this.form.action}`);

    const formData = treeToFormData(tree);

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
    console.log("POST tree:", tree); // ← and thi

    if (!this.controller.validate(null, tree)) {
      throw new Error("Form validation failed");
    }

    if (mergedOptions.mode === "direct") return await this.submitDirect();
    if (mergedOptions.mode === "ajax") return await this.submitViaAjax(tree);
    return await this.handleSubmissionBasedOnMode(tree);
  }

  hasFileUploads() {
    const fileInputs = this.form.querySelectorAll('input[type="file"]');
    return Array.from(fileInputs).some((input) => input.files.length > 0);
  }
}
