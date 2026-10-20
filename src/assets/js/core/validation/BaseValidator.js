import BrowserLogger from "js/core/utils/logger";
import { ValidationUtils } from "js/core/validation/Utils/ValidationUtils";
import {
  resolveFieldPath,
  getParentPath,
  joinPath
} from "js/core/validation/Utils/FieldPathResolver";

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
    if (!this.formData) return undefined;

    // 1. Fully qualified path (bracket, dot, or mixed) — resolve directly.
    if (targetField.includes(".") || targetField.includes("[")) {
      return resolveFieldPath(this.formData, targetField);
    }

    // 2. Simple name — try as a top-level key first.
    const topLevel = resolveFieldPath(this.formData, targetField);
    if (topLevel !== undefined) return topLevel;

    // 3. Sibling resolution using the current field's container path.
    const fieldPath = this.errorParams?.fieldPath || "";
    const parent = getParentPath(fieldPath);
    if (parent) {
      return resolveFieldPath(this.formData, joinPath(parent, targetField));
    }

    return undefined;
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
