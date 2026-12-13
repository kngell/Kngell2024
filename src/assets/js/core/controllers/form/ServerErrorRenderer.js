import BrowserLogger from "js/core/utils/BrowserLogger";

const logger = new BrowserLogger("ServerErrorRenderer");

/**
 * Maps server-returned field errors (HTML strings) onto form fields via
 * the ErrorService. Knows nothing about ajax, submission, or validation rules.
 */
export default class ServerErrorRenderer {
  constructor(errorService, form) {
    this.errorService = errorService;
    this.form = form;
  }

  render(errors) {
    this.errorService.clearAllErrors(this.form);

    Object.entries(errors).forEach(([fieldName, errorData]) => {
      if (!Array.isArray(errorData) || errorData.length === 0) return;

      const htmlString = errorData[0];
      if (typeof htmlString !== "string") return;

      const message = this.extractTextFromHtml(htmlString);
      if (!message) return;

      const field = this.findField(fieldName);
      if (field) {
        logger.debug(`Displaying server error on "${fieldName}": ${message}`);
        this.errorService.displayError(field, {
          message,
          classes: ["input-box__hint-text", "invalid-feedback"]
        });
      } else {
        logger.warn(`Server error — field not found: "${fieldName}"`, message);
      }
    });

    setTimeout(() => this.errorService.scrollToFirstError(this.form), 50);
  }

  extractTextFromHtml(html) {
    const template = document.createElement("template");
    template.innerHTML = html.trim();
    return template.content.textContent?.trim() || "";
  }

  findField(fieldName) {
    // Same lookup strategy as ValidationEngine.findField, kept local so the
    // renderer has no dependency on the validation concern.
    let field = this.form.querySelector(`[name="${fieldName}"]`);
    if (!field) {
      // const escaped = fieldName.replace(/$$/g, "\\[").replace(/$$/g, "\\]");
      const escapedName = fieldName.replace(/\[/g, "\\[").replace(/\]/g, "\\]");
      field = this.form.querySelector(`[name="${escapedName}"]`);
    }
    if (!field) {
      field = this.form.querySelector(`[data-field="${fieldName}"]`);
    }
    return field;
  }
}
