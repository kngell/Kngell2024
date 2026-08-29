import BrowserLogger from "js/core/utils/logger";
import { ValidationUtils } from "js/core/utils/ValidationUtils";

const logger = new BrowserLogger("BaseValidator");

export default class BaseValidator {
  constructor(errorParams, display, value, ruleValue = null, formData = {}) {
    logger.debug("🔍 Validator created:", {
      display,
      value,
      ruleValue,
      type: typeof ruleValue
    });
    this.errorParams = errorParams;
    this.display = display;
    this.value = value;
    this.ruleValue = ruleValue;
    this.formData = formData;
  }

  validate(formData = {}) {
    throw new Error("validate method must be implemented");
  }

  resolveFieldValue(targetField) {
    if (!this.formData) return null;

    if (targetField.includes(".")) {
      const keys = targetField.split(".");
      let result = this.formData;
      for (const key of keys) {
        if (result && result[key] !== undefined) {
          result = result[key];
        } else {
          return null;
        }
      }
      return result;
    }

    // Handle array fields (e.g., "variations[0][sku]")
    const path = this.errorParams?.fieldPath || "";
    if (path && path.includes("[")) {
      const keys = path.match(/[^[\]]+/g);
      if (keys) {
        keys.pop(); // Remove current field
        let current = this.formData;
        for (const key of keys) {
          if (current && current[key] !== undefined) {
            current = current[key];
          } else {
            current = null;
            break;
          }
        }
        if (current && current[targetField] !== undefined) {
          return current[targetField];
        }
      }
    }

    return this.formData[targetField] !== undefined ? this.formData[targetField] : null;
  }

  errorMessage(messageTemplate, ...params) {
    let formattedMessage = messageTemplate;
    params.forEach((param) => {
      formattedMessage = formattedMessage.replace(/%s/, param);
    });
    // Replace remaining %s with display
    formattedMessage = formattedMessage.replace(/%s/g, this.display);

    return {
      message: formattedMessage,
      classes: this.errorParams.classes
    };
  }

  isEmpty(value) {
    return ValidationUtils.isEmpty(value);
  }

  convertToString(value) {
    if (value === true || value === "1" || value === "true" || value === "on") return "true";
    if (
      value === false ||
      value === "0" ||
      value === "false" ||
      value === null ||
      value === undefined
    )
      return "false";
    return String(value).trim();
  }
}
