import BrowserLogger from "./BrowserLogger";
import RequestHandler from "./RequestHandler";

export default class FallbackRequestHandler extends RequestHandler {
  constructor(options = {}) {
    super();
    this.logger = new BrowserLogger("FallbackRequestHandler");
    this.defaults = { ...options };
  }

  isSupported() {
    return true;
  }

  getName() {
    return "fallback";
  }

  async request(customOptions = {}) {
    const options = { ...this.defaults, ...customOptions };

    this.logger.info("Using fallback request", {
      url: options.url,
      method: options.method
    });

    if (options.form) {
      const form = options.form;

      const ajaxFlag = document.createElement("input");
      ajaxFlag.type = "hidden";
      ajaxFlag.name = "_ajax_fallback";
      ajaxFlag.value = "1";
      form.appendChild(ajaxFlag);

      if (options.data && typeof options.data === "object") {
        for (const [key, value] of Object.entries(options.data)) {
          const input = document.createElement("input");
          input.type = "hidden";
          input.name = key;
          input.value = value;
          form.appendChild(input);
        }
      }

      form.submit();
      return new Promise(() => {});
    }

    if (options.method === "GET" && options.url) {
      let url = options.url;
      if (options.data && typeof options.data === "object") {
        const params = new URLSearchParams(options.data).toString();
        url = `${url}?${params}`;
      }
      window.location.href = url;
      return new Promise(() => {});
    }

    if (options.method === "POST" && options.url) {
      const form = document.createElement("form");
      form.method = "POST";
      form.action = options.url;

      if (options.data && typeof options.data === "object") {
        for (const [key, value] of Object.entries(options.data)) {
          const input = document.createElement("input");
          input.type = "hidden";
          input.name = key;
          input.value = value;
          form.appendChild(input);
        }
      }

      document.body.appendChild(form);
      form.submit();
      return new Promise(() => {});
    }

    window.location.href = options.url || "/";
    return new Promise(() => {});
  }

  async get(url, data = null, options = {}) {
    let fullUrl = url;
    if (data && typeof data === "object") {
      const params = new URLSearchParams(data).toString();
      fullUrl = `${url}?${params}`;
    }
    return this.request({ url: fullUrl, method: "GET", ...options });
  }

  async post(url, data = {}, options = {}) {
    return this.request({ url, method: "POST", data, ...options });
  }

  async postForm(url, formElement, options = {}) {
    return this.request({
      url,
      method: "POST",
      form: formElement,
      data: options.data || {},
      ...options
    });
  }
}
