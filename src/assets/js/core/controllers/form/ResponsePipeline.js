import BrowserLogger from "js/core/utils/BrowserLogger";

const logger = new BrowserLogger("ResponsePipeline");

/**
 * Interprets raw AjaxHandler results, runs registered response processors,
 * dispatches form:ajax-success / form:ajax-error, and re-throws on error.
 * DOM-free except for dispatching events on the form passed in.
 */
export default class ResponsePipeline {
  constructor(options) {
    this.responseProcessors = options.responseProcessors || [];
    this.notificationPublisher = options.notificationPublisher || null;

    logger.debug("ResponsePipeline constructed", {
      processorCount: this.responseProcessors.length,
      hasNotificationPublisher: !!this.notificationPublisher
    });
  }

  process(result, controller, extraContext = {}) {
    const form = controller.form;

    if (typeof result === "string") {
      try {
        result = JSON.parse(result);
        logger.trace("Parsed string Ajax result as JSON");
      } catch (e) {
        logger.warn("Ajax result was a string but not JSON — treating as server error");
        result = {
          success: false,
          status: 500,
          _parsed: false,
          error: "Invalid server response format."
        };
      }
    }

    logger.debug("Processing Ajax result", result);

    const context = {
      form,
      result,
      validator: controller,
      shouldRedirect: !!result.redirect,
      redirectUrl: result.redirect || null,
      redirectDelay: 1500,
      preventDefault: false,
      metadata: {},
      ...extraContext
    };

    for (const processor of this.responseProcessors) {
      try {
        if (typeof processor.canHandle === "function" && !processor.canHandle(context)) {
          logger.trace("Processor skipped (canHandle=false)");
          continue;
        }
        if (typeof processor.handle === "function") {
          logger.trace("Running response processor");
          processor.handle(context);
        }
      } catch (err) {
        logger.error("Response processor threw:", err);
      }
    }

    // ─── Error path ───
    if (this._isErrorResult(result)) {
      const errorMessage =
        result.error ||
        result.message ||
        (result._parsed === false
          ? `Server error (${result.status ?? 500}). Check the PHP error log.`
          : "An unknown error occurred.");

      logger.warn(`Server error: ${errorMessage}`);

      if (result.errors && typeof result.errors === "object") {
        logger.debug(`Server returned ${Object.keys(result.errors).length} field error(s)`);
        controller.displayServerValidationErrors(result.errors);
      }

      const err = new Error(errorMessage);
      err.status = result.status ?? null;
      err.result = result;
      err._alreadyDispatched = true;

      const errorEnvelope = { ...result, success: false, error: errorMessage };

      form.dispatchEvent(
        new CustomEvent("form:ajax-error", {
          detail: { result: errorEnvelope, context, error: err },
          bubbles: true
        })
      );

      throw err;
    }

    // ─── Success path ───
    logger.success("Ajax submission succeeded");
    form.dispatchEvent(
      new CustomEvent("form:ajax-success", {
        detail: { result, context },
        bubbles: true
      })
    );

    return result;
  }

  _isErrorResult(result) {
    if (!result || typeof result !== "object") return false;
    if (result.success === false) return true;
    if (result.success === true) return false;

    if (result._parsed === false) return true;
    if (typeof result.status === "number" && result.status >= 400) return true;
    if (result.error && !result.data) return true;

    if (typeof result.data === "string" && result.data.trim().startsWith("<!DOCTYPE")) {
      return true;
    }
    return false;
  }

  addResponseProcessor(processor) {
    if (processor && !this.responseProcessors.includes(processor)) {
      this.responseProcessors.push(processor);
      logger.debug("Response processor added");
    }
    return this;
  }

  removeResponseProcessor(processor) {
    const idx = this.responseProcessors.indexOf(processor);
    if (idx !== -1) {
      this.responseProcessors.splice(idx, 1);
      logger.debug("Response processor removed");
    }
    return this;
  }

  destroy() {
    this.responseProcessors = [];
    logger.debug("ResponsePipeline destroyed");
  }
}
