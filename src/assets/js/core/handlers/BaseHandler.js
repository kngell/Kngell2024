import BrowserLogger from "js/core/utils/BrowserLogger";
import CsrfHandler from "js/core/handlers/CsrfHandler";
import { resolveTokenSource } from "js/core/csrf/TokenSource";

export default class BaseHandler {
  static MAX_RETRIES = 2;

  constructor(options = {}) {
    this.logger = new BrowserLogger(options.loggerName || "BaseHandler");
    this.csrfHandler = new CsrfHandler();

    this.options = {
      enableRedirectProcessor: options.enableRedirectProcessor !== false,

      processors: {
        enabled: true,
        notification: {
          enabled: true,
          config: {
            permanentErrors: true
          }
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
        },
        custom: []
      },

      onSuccess: options.onSuccess || null,
      onError: options.onError || null,
      feedbackService: options.feedbackService || null,
      ...options
    };

    this.processors = [];
  }

  async buildProcessors() {
    const processorConfig = this.options.processors;
    if (!processorConfig.enabled) return [];

    const processors = [];

    if (
      this.options.enableRedirectProcessor === true &&
      processorConfig.redirect?.enabled !== false
    ) {
      const { default: RedirectProcessor } = await import("js/core/processors/RedirectProcessor");
      processors.push(new RedirectProcessor(processorConfig.redirect?.config || {}));
    }

    // Feedback processor — uses the injected service if provided.
    const feedbackEnabled = processorConfig.feedback?.enabled !== false;
    if (feedbackEnabled && this.options.feedbackService) {
      const { default: FeedbackProcessor } = await import("js/core/processors/FeedbackProcessor");
      processors.push(
        new FeedbackProcessor(this.options.feedbackService, {
          scenario: processorConfig.feedback?.scenario
        })
      );
    }

    if (processorConfig.custom?.length) {
      processorConfig.custom.forEach((CustomProcessor) => {
        processors.push(
          typeof CustomProcessor === "function" ? new CustomProcessor() : CustomProcessor
        );
      });
    }

    return processors;
  }

  _dispatchEntityEvent(eventName, detail) {
    this.logger.debug(`Dispatching ${eventName}`, detail);
    document.dispatchEvent(new CustomEvent(eventName, { detail }));
  }

  async processResponse(response, context = {}) {
    this.logger.debug("Processing response", { response, context });

    try {
      const tokenSource = context.tokenSource ?? resolveTokenSource(context.form) ?? null;

      if (this.csrfHandler.isTokenMismatchError(response)) {
        const reason = response?.reason ?? null;
        const isRetryable = response?.retryable !== false; // fail-open
        const retryCount = context.retryCount ?? 0;
        const canAttemptRetry = isRetryable && retryCount < BaseHandler.MAX_RETRIES && tokenSource;

        if (canAttemptRetry) {
          if (typeof context.onCsrfRetry === "function") {
            try {
              context.onCsrfRetry(retryCount + 1, reason);
            } catch {}
          }
          const refresh = await this.csrfHandler.refreshToken(tokenSource);
          if (refresh.ok && typeof context.retryRequest === "function") {
            try {
              return await context.retryRequest(retryCount + 1);
            } catch (retryError) {
              this.logger.error("CSRF retry failed:", retryError);
            }
          } else if (refresh.ok) {
            this.logger.error("CSRF refreshed but no retryRequest provided");
          } else {
            this.logger.error("CSRF refresh failed", {
              reason: refresh.reason,
              message: refresh.message
            });
          }
        } else if (!isRetryable) {
          this.logger.warn("CSRF failure is not retryable", { reason });
        } else if (!tokenSource) {
          this.logger.warn("419 received but no tokenSource — cannot recover");
        } else if (retryCount >= BaseHandler.MAX_RETRIES) {
          this.logger.error("CSRF retry limit reached — surfacing failure");
        }
      }

      const processorContext = this._buildContext(response, context);

      // ✅ Run processors (only RedirectProcessor)
      for (const processor of this.processors) {
        try {
          if (processor.canHandle && !processor.canHandle(processorContext)) {
            continue;
          }
          if (processor.handle) {
            await processor.handle(processorContext);
            this.logger.debug(`Processor ${processor.constructor.name} executed`);
          }
        } catch (error) {
          this.logger.error(`Processor ${processor.constructor.name} failed:`, error);
        }
      }

      // ✅ ONLY dispatch events - NO flash messages here
      if (!context.suppressFeedback) {
        this._dispatchEvents(processorContext);
        this._executeRedirect(processorContext);
      }

      if (processorContext.isSuccess && this.options.onSuccess) {
        this.options.onSuccess(response, context);
      } else if (!processorContext.isSuccess && this.options.onError) {
        this.options.onError(processorContext.error || new Error("Operation failed"), context);
      }

      return processorContext;
    } catch (error) {
      this.logger.error("Error processing response:", error);
      this._dispatchErrorEvent(error, context);

      if (this.options.onError) {
        this.options.onError(error, context);
      }

      throw error;
    }
  }

  _dispatchEvents(context) {
    const { isSuccess, operation, entityId, result, error } = context;

    if (isSuccess) {
      let eventName, eventData;

      const id =
        entityId || result?.data?.id || result?.id || (result?.data && result.data.id) || null;

      if (operation === "delete" || operation === "destroy") {
        eventName = "entity:deleted";
        eventData = {
          entityId: id,
          result: result,
          context: context,
          operation: operation,
          entityType: context.entityType || "unknown"
        };
      } else {
        eventName = "entity:saved";
        eventData = {
          entityId: id,
          result: result,
          context: context,
          operation: operation,
          data: result?.data || result,
          entityType: context.entityType || "unknown"
        };
      }

      this._dispatchEntityEvent(eventName, eventData);
    } else {
      const errorMessage = error || result?.error || result?.message || "An error occurred";

      this._dispatchEntityEvent("entity:save-error", {
        error: {
          message: errorMessage,
          original: result,
          status: result?.status || (typeof result === "string" ? 500 : null)
        },
        operation: operation,
        context: context,
        result: result
      });
    }
  }

  _dispatchErrorEvent(error, context) {
    const errorMessage = error.message || "Processing failed";
    this._dispatchEntityEvent("entity:save-error", {
      error: {
        message: errorMessage,
        original: error
      },
      context: context
    });
  }

  _buildContext(response, context) {
    const isError =
      response?._isError === true ||
      response?.status >= 400 ||
      response?.success === false ||
      (response?.error && !response?.success) ||
      (typeof response === "string" && response.trim().startsWith("<!DOCTYPE")) ||
      (response && typeof response === "object" && !response.success && response.error);

    const isSuccess = !isError;
    const operation = context.operation || this._determineOperation(response);
    const entityId = context.entityId || response?.id || response?.data?.id || null;

    let errorMessage = null;
    if (isError) {
      errorMessage =
        response?.error || response?.message || response?.statusText || "An error occurred";
      if (typeof response === "string" && response.trim().startsWith("<!DOCTYPE")) {
        errorMessage = "Server error occurred. Please try again.";
      }
    }

    return {
      result: response,
      response: response,
      context: context,
      operation: operation,
      entityId: entityId,
      data: response?.data || response,
      isSuccess: isSuccess,
      success: isSuccess,
      error: errorMessage,
      form: context.form || null,
      shouldRedirect: false,
      redirectUrl: null,
      redirectDelay: 1500,
      type: isSuccess ? "success" : "error",
      message: isSuccess ? response?.message || null : errorMessage,
      metadata: context.metadata || {}
    };
  }

  _executeRedirect(context) {
    if (this.options.enableRedirectProcessor === false) {
      this.logger.debug("Redirect skipped - enableRedirectProcessor is false");
      return;
    }

    if (context.shouldRedirect && context.redirectUrl) {
      const delay = context.redirectDelay || 1500;
      this.logger.debug(`Redirecting to ${context.redirectUrl} in ${delay}ms`);
      setTimeout(() => {
        window.location.href = context.redirectUrl;
      }, delay);
    } else {
      this.logger.debug("Redirect not executed", {
        shouldRedirect: context.shouldRedirect,
        redirectUrl: context.redirectUrl,
        redirectDelay: context.redirectDelay,
        enableRedirectProcessor: this.options.enableRedirectProcessor
      });
    }
  }

  _determineOperation(response) {
    if (response?.operation) {
      const op = response.operation.toLowerCase();
      if (op === "delete" || op === "destroy" || op === "deletion") {
        return "delete";
      }
      if (op === "insert" || op === "create") {
        return "insert";
      }
      if (op === "update" || op === "edit" || op === "modify") {
        return "update";
      }
      return op;
    }

    if (response?.deletedId || response?.deletion_type || response?.deleted) {
      return "delete";
    }

    if (response?.insertId) return "insert";
    if (response?.updatedId) return "update";

    if (response?.message && typeof response.message === "string") {
      const msg = response.message.toLowerCase();
      if (msg.includes("deleted") || msg.includes("removed") || msg.includes("destroyed")) {
        return "delete";
      }
    }

    if (response?.id && response?.success !== false) {
      return "insert";
    }

    return "update";
  }

  updateProcessorConfig(processorType, config) {
    const processor = this.processors.find(
      (p) => p.constructor.name === `${processorType}Processor`
    );

    if (processor && processor.options) {
      Object.assign(processor.options, config);
      this.logger.debug(`Updated ${processorType}Processor config`, config);
    }
  }

  setRedirectEnabled(enabled) {
    this.options.enableRedirectProcessor = enabled;
    this.logger.debug(`RedirectProcessor ${enabled ? "ENABLED" : "DISABLED"} at runtime`);
  }

  destroy() {
    this.processors = [];
    this.options.onSuccess = null;
    this.options.onError = null;
    this.csrfHandler = null;
    this.logger.debug("BaseHandler destroyed");
  }
}
