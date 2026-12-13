import BrowserLogger from "js/core/utils/BrowserLogger";
import AjaxHandler from "js/core/utils/AjaxHandler";

export default class CsrfReasonConfig {
  static _instance = null;

  static getInstance() {
    if (!this._instance) this._instance = new CsrfReasonConfig();
    return this._instance;
  }

  static resetInstance() {
    this._instance = null;
  }

  constructor(options = {}) {
    this.logger = new BrowserLogger("CsrfReasonConfig");
    this.ajax = new AjaxHandler();
    this.endpoint = options.endpoint ?? "/csrf-config";
    this._reasons = null;
    this._ready = null;
  }

  async ready() {
    if (!this._ready) {
      this._ready = this._fetch().catch((err) => {
        this.logger.error("Failed to load CSRF reason config — falling back to defaults", err);
        this._reasons = {};
        return this;
      });
    }
    return this._ready;
  }

  async _fetch() {
    const response = await this.ajax.get(this.endpoint, null, { timeout: 5000 });
    if (response?.reasons && typeof response.reasons === "object") {
      this._reasons = response.reasons;
      this.logger.debug(`Loaded ${Object.keys(this._reasons).length} CSRF reason(s)`);
    } else {
      this._reasons = {};
    }
    return this;
  }

  for(reason) {
    if (!reason) return { retryable: true, message: null, retryAfter: null, known: false };
    const cfg = this._reasons?.[reason];
    if (!cfg) return { retryable: true, message: null, retryAfter: null, known: false };
    return { ...cfg, known: true };
  }
}
