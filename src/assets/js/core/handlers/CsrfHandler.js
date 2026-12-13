import AjaxHandler from "js/core/utils/AjaxHandler";
import BrowserLogger from "js/core/utils/BrowserLogger";

export default class CsrfHandler {
  static MAX_RETRIES = 2;

  constructor(options = {}) {
    this.logger = new BrowserLogger("CsrfHandler");
    this.ajaxHandler = new AjaxHandler();
    this.tokenEndpoint = options.tokenEndpoint || "/csrf-token";
  }

  isTokenMismatchError(response) {
    if (!response) return false;
    return response.status === 419 || response.code === "token_mismatch";
  }

  /**
   * The server told us (retryable: false) whether we should even try.
   * Callers check response.retryable BEFORE calling this method.
   */
  async refreshToken(source) {
    if (!source?.isConnected?.()) {
      this.logger.error("refreshToken: token source is missing or detached");
      return { ok: false, token: null, reason: "detached", message: null };
    }
    try {
      const name = source.name ?? null;
      const query = name ? { frm_name: name } : null;
      const response = await this.ajaxHandler.get(this.tokenEndpoint, query);

      if (!response?.token) {
        const reason = response?.reason ?? "no_token_in_response";
        const message = response?.message ?? null;
        this.logger.error("Refresh failed", { reason, response });
        return { ok: false, token: null, reason, message };
      }
      if (!source.isConnected()) {
        this.logger.warn("Token source detached during refresh — discarding");
        return { ok: false, token: null, reason: "detached", message: null };
      }
      source.token = response.token;
      window.csrfToken = response.token;
      this.logger.debug("CSRF token refreshed", { source: source.constructor.name });
      return { ok: true, token: response.token, reason: null, message: null };
    } catch (error) {
      this.logger.error("Error refreshing token:", error);
      return { ok: false, token: null, reason: "network_error", message: error.message };
    }
  }
}
