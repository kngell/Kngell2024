import FeedbackTransport from "./FeedbackTransport.js";
import { ChannelKind } from "../FeedbackEnums.js";
import BrowserLogger from "js/core/utils/BrowserLogger";

/**
 * No-op transport. Used when the reconciler decides the plan should not
 * render anything (silent strategy, background scenario) but still wants
 * the emission to be observable for logging/metrics.
 */
export default class SilentTransport extends FeedbackTransport {
  static kind = ChannelKind.SILENT;

  constructor(options = {}) {
    super();
    this.logger = options.logger || new BrowserLogger("SilentTransport");
    this._count = 0;
  }

  _log(type, message, options = {}) {
    this.logger.debug(`[Silent] ${type}: ${message}`, options);
    this._count++;
  }

  success(message, options) {
    this._log("success", message, options);
  }
  error(message, options) {
    this._log("error", message, options);
  }
  warning(message, options) {
    this._log("warning", message, options);
  }
  info(message, options) {
    this._log("info", message, options);
  }

  clear() {}
  destroy() {}

  get messageCount() {
    return this._count;
  }
}
