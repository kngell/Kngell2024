import BrowserLogger from "js/core/utils/BrowserLogger";
import AjaxHandler from "js/core/utils/AjaxHandler";
import CsrfHandler from "js/core/handlers/CsrfHandler";
import { resolveTokenSource } from "js/core/csrf/TokenSource";

/**
 * ModalActionHandler — transport for modal NON-FORM requests.
 *
 * CSRF retry policy is server-authoritative: the 419 response carries
 * { retryable, reason } in extraData. This handler reads those fields
 * directly — no client-side reason taxonomy, no config endpoint.
 */
export default class ModalActionHandler {
  constructor(options = {}) {
    this.logger = new BrowserLogger(options.name || "ModalActionHandler");
    this.ajax = new AjaxHandler();
    this.csrfHandler = new CsrfHandler();
    this.maxRetries = options.maxRetries ?? CsrfHandler.MAX_RETRIES;
    this.enableCsrfRetry = options.enableCsrfRetry !== false;
    this.ajaxOptions = {
      timeout: 15000,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json"
      },
      ...(options.ajaxOptions || {})
    };
  }

  async get(url, context = {}) {
    return this._request("GET", url, context);
  }

  async post(url, context = {}) {
    return this._request("POST", url, context);
  }

  async _request(method, url, context = {}) {
    const retryCount = context.retryCount ?? 0;
    const allowRetry = context.enableCsrfRetry ?? this.enableCsrfRetry;
    const tokenSource = resolveTokenSource(context.tokenSource ?? context.trigger ?? null);

    const response = await this._send(method, url, context);

    if (this.csrfHandler.isTokenMismatchError(response)) {
      const reason = response?.reason ?? null;
      const isRetryable = response?.retryable !== false; // fail-open

      const canAttemptRetry =
        allowRetry && isRetryable && retryCount < this.maxRetries && tokenSource;

      if (canAttemptRetry) {
        this.logger.warn("CSRF mismatch — refreshing token and retrying…", {
          attempt: retryCount + 1,
          reason
        });
        if (typeof context.onCsrfRetry === "function") {
          try {
            context.onCsrfRetry(retryCount + 1, reason);
          } catch {}
        }
        const refresh = await this.csrfHandler.refreshToken(tokenSource);
        if (refresh.ok) {
          return this._request(method, url, {
            ...context,
            retryCount: retryCount + 1,
            tokenSource
          });
        }
        // Refresh failed — its result carries a specific message (e.g. session expired).
        return this._toContext(response, {
          ...context,
          failureReason: refresh.reason,
          failureMessage: refresh.message ?? response?.error
        });
      }

      if (!isRetryable) {
        this.logger.error("CSRF failure is not retryable — surfacing", { reason });
      } else if (!tokenSource) {
        this.logger.warn("419 received but no tokenSource — cannot recover", { reason });
      } else if (retryCount >= this.maxRetries) {
        this.logger.error("CSRF retry limit reached — surfacing", { reason });
      }

      return this._toContext(response, {
        ...context,
        failureReason: reason ?? "unknown",
        failureMessage: response?.error
      });
    }

    return this._toContext(response, context);
  }

  async _send(method, url, context) {
    const payload =
      typeof context.buildPayload === "function" ? context.buildPayload() : (context.data ?? null);

    try {
      if (method === "GET") return await this.ajax.get(url, payload, this.ajaxOptions);
      return await this.ajax.post(url, payload, this.ajaxOptions);
    } catch (error) {
      return {
        success: false,
        error: error?.message || "Request failed",
        status: error?.status ?? null,
        _isError: true
      };
    }
  }

  _toContext(response, context) {
    const isError =
      response?._isError === true ||
      response?.success === false ||
      (typeof response?.status === "number" && response.status >= 400) ||
      (response?.error && !response?.data);

    return {
      isSuccess: !isError,
      result: response,
      error: isError ? (context.failureMessage ?? response?.error ?? "An error occurred") : null,
      status: response?.status ?? null,
      operation: context.operation ?? null,
      entityId: context.entityId ?? null,
      failureReason: context.failureReason ?? null
    };
  }
}
