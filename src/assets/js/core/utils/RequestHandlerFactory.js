import AjaxRequestHandler from "./AjaxRequestHandler";
import FallbackRequestHandler from "./FallbackRequestHandler";
import BrowserLogger from "./BrowserLogger";

export default class RequestHandlerFactory {
  constructor(options = {}) {
    this.logger = new BrowserLogger("RequestHandlerFactory");
    this.options = options;
    this.handlers = [];
  }

  register(handler) {
    if (!handler || typeof handler.isSupported !== "function") {
      this.logger.error("Invalid handler: missing isSupported method");
      return this;
    }
    this.handlers.push(handler);
    return this;
  }

  registerDefaults() {
    this.register(new AjaxRequestHandler(this.options.ajax));
    this.register(new FallbackRequestHandler(this.options.fallback));
    return this;
  }

  getHandler() {
    for (const handler of this.handlers) {
      if (handler.isSupported()) {
        this.logger.info(`Using ${handler.getName()} handler`);
        return handler;
      }
    }

    this.logger.error("No request handler available");
    return {
      getName: () => "none",
      isSupported: () => true,
      request: async () => {
        throw new Error("No request handler available");
      },
      get: async () => {
        throw new Error("No request handler available");
      },
      post: async () => {
        throw new Error("No request handler available");
      },
      postForm: async () => {
        throw new Error("No request handler available");
      }
    };
  }

  getHandlerByName(name) {
    for (const handler of this.handlers) {
      if (handler.getName() === name) {
        return handler;
      }
    }
    return null;
  }

  isHandlerAvailable(name) {
    const handler = this.getHandlerByName(name);
    return handler ? handler.isSupported() : false;
  }
}
