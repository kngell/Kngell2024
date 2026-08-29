import BrowserLogger from "js/core/utils/BrowserLogger";
import AjaxHandler from "js/core/utils/AjaxHandler";
import { getFlashChannel } from "js/components/FeedbackChannel/FlashManager";
import BaseHandler from "./BaseHandler";

export default class ContentHandler extends BaseHandler {
  constructor(options = {}) {
    super({
      ...options,
      loggerName: "ContentHandler"
    });

    this.options = {
      feedbackChannel: options.feedbackChannel || getFlashChannel(),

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

      entitySavedEvent: options.entitySavedEvent || "entity:saved",
      entitySaveErrorEvent: options.entitySaveErrorEvent || "entity:save-error",
      entityDeletedEvent: options.entityDeletedEvent || "entity:deleted",
      entityDeleteErrorEvent: options.entityDeleteErrorEvent || "entity:delete-error",

      onSuccess: options.onSuccess || null,
      onError: options.onError || null,

      ajaxOptions: options.ajaxOptions || {
        timeout: 30000,
        json: true,
        headers: {}
      },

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
    if (this._isProcessing) {
      this.logger.debug("Already processing a request, skipping");
      return null;
    }

    this._isProcessing = true;

    try {
      this.logger.debug(`Making ${method} request to ${url}`, { data, context });

      // ✅ Get CSRF token and form name from form if available
      let requestData = data || {};
      if (context.form) {
        const tokenInput = context.form.querySelector('input[name="csrfToken"]');
        if (tokenInput) {
          requestData.csrfToken = tokenInput.value;
        }

        const formNameInput = context.form.querySelector('input[name="frm_name"]');
        if (formNameInput) {
          requestData.frm_name = formNameInput.value;
        }
      }

      const response = await this._makeRequest(url, method, requestData, context);

      // ✅ Process response with retry capability
      return await this.processResponse(response, {
        ...context,
        form: context.form,
        retryRequest: async (retryCount) => {
          return this.request(url, method, data, {
            ...context,
            retryCount: retryCount
          });
        }
      });
    } catch (error) {
      this.logger.error(`Request failed:`, error);
      this._dispatchErrorEvent(error, context);

      if (this.options.onError) {
        this.options.onError(error, context);
      }

      throw error;
    } finally {
      this._isProcessing = false;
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
