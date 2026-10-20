import BrowserLogger from "js/core/utils/BrowserLogger";

const logger = new BrowserLogger("FormEventBinder");

/**
 * Owns all DOM event lifecycle for the form: the submit listener,
 * the original inline onsubmit, and submit-button state.
 */
export default class FormEventBinder {
  constructor(form, controller) {
    this.form = form;
    this.controller = controller;
    this.boundHandleSubmit = null;
    this.originalFormSubmit = null;
  }

  attach() {
    logger.debug("Attaching submit listener");

    if (this.boundHandleSubmit) {
      this.form.removeEventListener("submit", this.boundHandleSubmit);
    }

    this.boundHandleSubmit = (e) => {
      // MUST be synchronous to prevent page reload
      e.preventDefault();
      e.stopPropagation();

      this.controller.handleSubmit(e).catch((error) => {
        if (error.message === "Form validation failed") {
          logger.debug("Validation failed — errors already displayed to user");
          return;
        }

        logger.error("Form submission error:", error);

        // Only dispatch if the pipeline didn't already.
        if (error._alreadyDispatched) return;

        this.form.dispatchEvent(
          new CustomEvent("form:ajax-error", {
            detail: { result: null, context: { form: this.form }, error },
            bubbles: true
          })
        );
      });
    };

    if (this.form.onsubmit) {
      this.originalFormSubmit = this.form.onsubmit;
    }

    this.form.onsubmit = null;
    this.form.addEventListener("submit", this.boundHandleSubmit);

    // Legacy: `form._formValidator` should point at the facade
    this.form._formValidator = this.controller;

    logger.success("Submit listener attached");
  }

  detach() {
    if (this.boundHandleSubmit) {
      logger.debug("Detaching submit listener");
      this.form.removeEventListener("submit", this.boundHandleSubmit);
      this.boundHandleSubmit = null;
    }

    if (this.originalFormSubmit) {
      logger.debug("Restoring original inline onsubmit");
      this.form.onsubmit = this.originalFormSubmit;
      this.originalFormSubmit = null;
    }
  }

  /**
   * Runs `fn` with the submit listener temporarily removed, then restores
   * it after a short delay. Used by submitDirect to avoid intercepting the
   * native temp-form submission.
   */
  async withSubmitListenerDetached(fn) {
    const reattach = this.boundHandleSubmit;
    if (reattach) {
      this.form.removeEventListener("submit", reattach);
    }

    try {
      return await fn();
    } finally {
      setTimeout(() => {
        if (reattach && this.form && this.form.isConnected) {
          this.form.addEventListener("submit", reattach);
          logger.trace("Submit listener re-attached after direct submit");
        }
      }, 100);
    }
  }

  setSubmitButtonState(submitting) {
    const button = this.form.querySelector('[type="submit"]');
    if (!button) return;

    if (submitting) {
      if (!button.dataset.originalText) {
        button.dataset.originalText = button.textContent;
      }
      button.disabled = true;
      button.textContent = "Submitting...";
      button.classList.add("processing");
      logger.trace("Submit button → submitting");
    } else {
      if (button.dataset.originalText) {
        button.textContent = button.dataset.originalText;
        delete button.dataset.originalText;
      }
      button.disabled = false;
      button.classList.remove("processing");
      logger.trace("Submit button → idle");
    }
  }
}
