import BrowserLogger from "js/core/utils/BrowserLogger";
import CsrfHandler from "js/core/handlers/CsrfHandler";

export default class BaseHandler {
  static MAX_RETRIES = 2;

  constructor(options = {}) {
    this.logger = new BrowserLogger(options.loggerName || "BaseHandler");

    // ✅ Only keep the logger, remove feedbackChannel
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

      ...options
    };

    this.processors = [];
  }

  async buildProcessors() {
    const processorConfig = this.options.processors;

    if (!processorConfig.enabled) {
      this.logger.debug("Processors disabled");
      return [];
    }

    const processors = [];

    if (this.options.enableRedirectProcessor === true) {
      if (processorConfig.redirect?.enabled !== false) {
        const { default: RedirectProcessor } = await import(
          /* webpackChunkName: "Processors/Redirect" */
          "js/core/processors/RedirectProcessor"
        );
        const redirectProcessor = new RedirectProcessor(processorConfig.redirect?.config || {});
        processors.push(redirectProcessor);
      }
    }

    if (processorConfig.custom && processorConfig.custom.length) {
      processorConfig.custom.forEach((CustomProcessor) => {
        const processor =
          typeof CustomProcessor === "function" ? new CustomProcessor() : CustomProcessor;
        processors.push(processor);
        this.logger.debug(`Custom processor added: ${processor.constructor.name}`);
      });
    }

    this.logger.debug(`Total processors: ${processors.length}`);
    return processors;
  }

  _dispatchEntityEvent(eventName, detail) {
    this.logger.debug(`Dispatching ${eventName}`, detail);
    document.dispatchEvent(new CustomEvent(eventName, { detail }));
  }

  async processResponse(response, context = {}) {
    this.logger.debug("Processing response", { response, context });
    console.log(response);
    try {
      if (this.csrfHandler.isTokenMismatchError(response) && context.form) {
        const retryCount = context.retryCount || 0;
        if (retryCount < BaseHandler.MAX_RETRIES) {
          this.logger.warn("Token mismatch, refreshing and retrying...");

          const refreshed = await this.csrfHandler.refreshFormToken(context.form);

          if (refreshed) {
            if (context.retryRequest && typeof context.retryRequest === "function") {
              return await context.retryRequest(retryCount + 1);
            }
          }
        }

        this.logger.error("Failed to recover from token mismatch");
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
      if (!context.suppressFlash) {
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

      // ✅ ONLY dispatch event - MessageHandler will show the flash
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

    // ✅ ONLY dispatch event - MessageHandler will show the flash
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
    this.logger.debug("BaseHandler destroyed");
  }
}
