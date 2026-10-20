import FeedbackTransport from "./FeedbackTransport.js";
import { ChannelKind } from "../FeedbackEnums.js";
import NotificationHelper from "js/core/helpers/NotificationHelper";

const DEFAULT_CONFIG = {
  error: { permanent: true, duration: 8000 },
  success: { permanent: false, duration: 3000 },
  warning: { permanent: false, duration: 5000 },
  info: { permanent: false, duration: 5000 }
};

export default class ToastTransport extends FeedbackTransport {
  static kind = ChannelKind.TOAST;

  constructor(options = {}) {
    super();

    this.config = {
      error: { ...DEFAULT_CONFIG.error, ...(options.error || {}) },
      success: { ...DEFAULT_CONFIG.success, ...(options.success || {}) },
      warning: { ...DEFAULT_CONFIG.warning, ...(options.warning || {}) },
      info: { ...DEFAULT_CONFIG.info, ...(options.info || {}) }
    };

    this.helper = new NotificationHelper({
      position: options.position || "top-right",
      containerId: options.containerId || "app-notifications",
      maxNotifications: options.maxNotifications || 5,
      defaultDuration: options.defaultDuration || 5000
    });

    this._lastNotification = { message: null, type: null, time: 0 };
  }

  _show(type, message, options = {}) {
    if (!message) return;

    const now = Date.now();
    if (
      this._lastNotification.message === message &&
      this._lastNotification.type === type &&
      now - this._lastNotification.time < 2000
    ) {
      return;
    }

    const config = { ...this.config[type], ...options };

    this.helper.show(message, type, {
      permanent: config.permanent,
      duration: options.duration ?? config.duration
    });

    this._lastNotification = { message, type, time: now };
  }

  success(message, options) {
    this._show("success", message, options);
  }
  error(message, options) {
    this._show("error", message, options);
  }
  warning(message, options) {
    this._show("warning", message, options);
  }
  info(message, options) {
    this._show("info", message, options);
  }

  clear() {
    this.helper.closeAll();
  }

  destroy() {
    this.helper.destroy();
  }
}
