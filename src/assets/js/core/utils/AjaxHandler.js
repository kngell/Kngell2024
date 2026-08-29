import BrowserLogger from "./BrowserLogger";
import RequestHandlerFactory from "./RequestHandlerFactory";

let instance = null;

export default class AjaxHandler {
  constructor(options = {}) {
    // Singleton pattern
    if (instance) {
      return instance;
    }

    this.logger = new BrowserLogger("AjaxHandler");

    // Create factory with options
    this.factory = new RequestHandlerFactory(options);
    this.factory.registerDefaults();

    // Get the best available handler
    this.handler = this.factory.getHandler();
    this.isAjaxSupported = this.handler.getName() === "ajax";
    this.handlerName = this.handler.getName();

    // Preserve original defaults for backward compatibility
    this.defaults = {
      method: "GET",
      headers: {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest"
      },
      timeout: 30000,
      ...options
    };

    this.logger.info("AjaxHandler initialized", {
      handler: this.handlerName,
      ajaxSupported: this.isAjaxSupported
    });

    instance = this;
    return instance;
  }

  checkAjaxSupport() {
    return this.isAjaxSupported;
  }

  getHandlerName() {
    return this.handlerName;
  }

  isAjaxEnabled() {
    return this.isAjaxSupported;
  }

  async request(customOptions = {}) {
    try {
      const result = await this.handler.request(customOptions);
      return result;
    } catch (error) {
      this.logger.error("Request failed", error);
      // Return error response in the original format
      return {
        success: false,
        error: error.message || "An error occurred",
        status: error?.status ?? null,
        _isError: true
      };
    }
  }

  async get(url, data = null, options = {}) {
    try {
      return await this.handler.get(url, data, options);
    } catch (error) {
      this.logger.error("GET request failed", error);
      return {
        success: false,
        error: error.message || "An error occurred",
        status: error?.status ?? null,
        _isError: true
      };
    }
  }

  async post(url, data = {}, options = {}) {
    try {
      return await this.handler.post(url, data, options);
    } catch (error) {
      this.logger.error("POST request failed", error);
      return {
        success: false,
        error: error.message || "An error occurred",
        status: error?.status ?? null,
        _isError: true
      };
    }
  }

  async postForm(url, formElement, options = {}) {
    try {
      return await this.handler.postForm(url, formElement, options);
    } catch (error) {
      this.logger.error("POST form failed", error);
      return {
        success: false,
        error: error.message || "An error occurred",
        status: error?.status ?? null,
        _isError: true
      };
    }
  }

  isHandlerAvailable(name) {
    return this.factory.isHandlerAvailable(name);
  }

  static resetInstance() {
    instance = null;
  }
}
