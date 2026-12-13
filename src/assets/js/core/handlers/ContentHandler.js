import AjaxHandler from "js/core/utils/AjaxHandler";
import BaseHandler from "./BaseHandler";
import { resolveTokenSource } from "js/core/csrf/TokenSource";

export default class ContentHandler extends BaseHandler {
  constructor(options = {}) {
    super({
      ...options,
      loggerName: "ContentHandler"
    });

    this.options = {
      processors: {
        enabled: true,
        // Feedback is enabled by the presence of `feedbackService`.
        // BaseHandler.buildProcessors() adds a FeedbackProcessor when
        // that option exists. No channel config here — the service
        // owns the transports.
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
      onSuccess: options.onSuccess || null,
      onError: options.onError || null,
      ajaxOptions: options.ajaxOptions || { timeout: 30000, json: true, headers: {} },
      feedbackService: options.feedbackService || null,
      ...this.options,
      ...options
    };

    this.ajaxHandler = new AjaxHandler();
    this.processors = [];
    this._isProcessing = false;
  }
  async initialize() {
    this.processors = await this.buildProcessors();
    // ...any other async init steps ContentHandler needs
    return this;
  }

  async request(url, method = "GET", data = null, context = {}) {
    const isRetry = (context.retryCount ?? 0) > 0;

    if (this._isProcessing && !isRetry) {
      this.logger.debug("Already processing a request, skipping");
      return null;
    }

    if (!isRetry) this._isProcessing = true;

    try {
      this.logger.debug(`Making ${method} request to ${url}`, { data, context });

      const tokenSource = context.tokenSource ?? resolveTokenSource(context.form) ?? null;

      // Inject current token into plain-object payloads. FormData callers
      // are responsible for their own csrfToken field (via buildPayload).
      let requestData = data;
      if (tokenSource && !(requestData instanceof FormData)) {
        requestData = { ...(requestData || {}) };
        if (requestData.csrfToken === undefined && tokenSource.token) {
          requestData.csrfToken = tokenSource.token;
        }
        if (requestData.frm_name === undefined && tokenSource.name) {
          requestData.frm_name = tokenSource.name;
        }
      }

      const response = await this._makeRequest(url, method, requestData, {
        ...context,
        tokenSource
      });

      return await this.processResponse(response, {
        ...context,
        tokenSource,
        form: context.form ?? null,
        retryRequest: async (nextRetryCount) =>
          this.request(url, method, data, {
            ...context,
            tokenSource,
            retryCount: nextRetryCount
          })
      });
    } catch (error) {
      this.logger.error(`Request failed:`, error);
      this._dispatchErrorEvent(error, context);
      this.options.onError?.(error, context);
      throw error;
    } finally {
      if (!isRetry) this._isProcessing = false;
    }
  }

  async _makeRequest(url, method, data, context) {
    const ajaxOptions = {
      ...this.options.ajaxOptions,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json",
        ...this.options.ajaxOptions.headers
      }
    };

    switch (method.toUpperCase()) {
      case "GET":
        return await this.ajaxHandler.get(url, data, ajaxOptions);
      case "POST":
        return await this.ajaxHandler.post(url, data, ajaxOptions);
      case "PUT":
        return await this.ajaxHandler.put(url, data, ajaxOptions);
      case "DELETE":
        return await this.ajaxHandler.delete(url, data, ajaxOptions);
      default:
        return await this.ajaxHandler.request({
          url,
          method,
          data,
          ...ajaxOptions
        });
    }
  }

  async get(url, context = {}) {
    return this.request(url, "GET", null, context);
  }

  async post(url, data, context = {}) {
    return this.request(url, "POST", data, context);
  }

  async put(url, data, context = {}) {
    return this.request(url, "PUT", data, context);
  }

  async delete(url, data, context = {}) {
    return this.request(url, "DELETE", data, context);
  }

  async processDelete(response, context = {}) {
    return this.processResponse(response, {
      ...context,
      operation: "delete"
    });
  }

  async processSave(response, context = {}) {
    return this.processResponse(response, {
      ...context,
      operation: context.operation || "update"
    });
  }

  async processInsert(response, context = {}) {
    return this.processResponse(response, {
      ...context,
      operation: "insert"
    });
  }

  destroy() {
    this._isProcessing = false;
    this.ajaxHandler = null;
    super.destroy();
    this.logger.debug("ContentHandler destroyed");
  }
}
