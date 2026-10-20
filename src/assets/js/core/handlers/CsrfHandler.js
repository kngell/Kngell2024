import AjaxHandler from "js/core/utils/AjaxHandler";
import BrowserLogger from "js/core/utils/BrowserLogger";

export default class CsrfHandler {
  static MAX_RETRIES = 2;

  constructor(options = {}) {
    this.logger = new BrowserLogger("CsrfHandler");
    this.ajaxHandler = new AjaxHandler();
    this.tokenEndpoint = options.tokenEndpoint || "/csrf-token";
    this.tokenInputName = options.tokenInputName || "csrfToken";
  }

  // In CsrfHandler.js

  async refreshFormToken(form) {
    try {
      // Get form name from the form
      const formNameInput = form?.querySelector('input[name="frm_name"]');
      const formName = formNameInput ? formNameInput.value : null;

      // Send form name as GET parameter
      const data = formName ? { frm_name: formName } : null;
      const tokenResponse = await this.ajaxHandler.get(this.tokenEndpoint, data);

      if (tokenResponse && tokenResponse.token) {
        const csrfToken = tokenResponse.token;

        // Update the specific form's CSRF token input
        const tokenInputs = form.querySelectorAll(`input[name="${this.tokenInputName}"]`);
        if (tokenInputs.length > 0) {
          tokenInputs.forEach((input) => {
            input.value = csrfToken;
          });
        } else {
          const newInput = document.createElement("input");
          newInput.type = "hidden";
          newInput.name = this.tokenInputName;
          newInput.value = csrfToken;
          form.prepend(newInput);
        }

        // Update any other token-related inputs
        form.querySelectorAll('input[type="hidden"]').forEach((input) => {
          if (
            input.name &&
            (input.name.toLowerCase().includes("token") || input.name === this.tokenInputName)
          ) {
            input.value = csrfToken;
          }
        });

        window.csrfToken = csrfToken;
        return true;
      }

      // ✅ If no token in response, return false
      this.logger.error("No token in refresh response");
      return false;
    } catch (error) {
      this.logger.error("Error refreshing token:", error);
      return false;
    }
  }

  isTokenMismatchError(response) {
    return response.status === 419 || response.code === "token_mismatch";
  }

  async handleTokenMismatch(form, action, retryCount = 0) {
    if (retryCount >= CsrfHandler.MAX_RETRIES) {
      this.logger.error("Max retries reached for token refresh");
      return null;
    }

    this.logger.warn("Token mismatch, refreshing and retrying...");
    const refreshed = await this.refreshFormToken(form);

    if (refreshed) {
      await new Promise((resolve) => setTimeout(resolve, 100));
      return this.ajaxHandler.postForm(form.action || action, form, {
        headers: {
          "X-Requested-With": "XMLHttpRequest",
          Accept: "application/json"
        }
      });
    }

    this.logger.error("Failed to refresh token");
    return null;
  }
}
