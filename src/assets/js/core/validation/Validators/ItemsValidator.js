import BaseValidator from "../BaseValidator";
import ValidatorFactory from "js/core/validation/factory/ValidatorFactory";
import BrowserLogger from "js/core/utils/BrowserLogger";

const logger = new BrowserLogger("ItemsValidator");

/** Metadata / schema keys never dispatched as leaf validators. */
const META = new Set(["display", "message", "custom_message", "type"]);

/**
 * Unwrap a rule entry that may be either a scalar value, or the metadata
 * object shape `{ ruleValue, message? }` (or legacy `custom_message`).
 */
function unwrapRuleValue(raw) {
  if (
    raw !== null &&
    typeof raw === "object" &&
    !Array.isArray(raw) &&
    Object.prototype.hasOwnProperty.call(raw, "ruleValue")
  ) {
    const message =
      typeof raw.message === "string"
        ? raw.message
        : typeof raw.custom_message === "string"
          ? raw.custom_message
          : null;
    return { ruleValue: raw.ruleValue, message };
  }
  return { ruleValue: raw, message: null };
}

export default class ItemsValidator extends BaseValidator {
  constructor(errorParams, display, value, ruleValue = null, formData = {}) {
    super(errorParams, display, value, ruleValue, formData);
    this.parentFieldName = errorParams.fieldName || display;
  }

  validate(formData = {}) {
    if (formData && Object.keys(formData).length > 0) this.formData = formData;

    if (this.value === null || typeof this.value !== "object") return null;

    const itemsRule = this.ruleValue;
    if (!itemsRule || itemsRule.type !== "object" || !itemsRule.rules) return null;

    const entries = Array.isArray(this.value)
      ? this.value.map((item, index) => [index, item])
      : Object.entries(this.value);
    for (const [key, item] of entries) {
      if (!item || typeof item !== "object") continue;
      const itemError = this.validateItem(item, key, itemsRule.rules);
      if (itemError) return itemError;
    }
    return null;
  }

  validateItem(item, index, itemRules) {
    for (const [field, fieldRules] of Object.entries(itemRules)) {
      if (!fieldRules || typeof fieldRules !== "object") continue;
      if (META.has(field)) continue;

      const fieldValue = item[field];
      const fullFieldName = `${this.getParentFieldName()}[${index}][${field}]`;
      const display = fieldRules.display || this.formatDisplayName(field);

      const fieldError = this.validateFieldRules(fieldValue, fieldRules, display, fullFieldName);
      if (fieldError) {
        return {
          ...fieldError,
          fieldPath: fullFieldName,
          displayName: display
        };
      }
    }
    return null;
  }

  validateFieldRules(value, rules, display, fieldPath) {
    // Dispatch `required` first so it wins over `required_if` regardless of key order.
    if (rules.required !== undefined) {
      const { ruleValue, message } = unwrapRuleValue(rules.required);
      const v = ValidatorFactory.createValidator(
        "required",
        {
          ...this.errorParams,
          fieldName: fieldPath,
          displayName: display,
          fieldPath,
          message: message ?? this.errorParams.message
        },
        display,
        value,
        ruleValue,
        this.formData
      );
      const error = v?.validate(this.formData);
      if (error) return error;
    }

    for (const [ruleName, rawRuleValue] of Object.entries(rules)) {
      if (META.has(ruleName)) continue;
      if (ruleName === "required") continue;

      // Nested-array schema on a leaf field → recurse via ItemsValidator
      if (ruleName === "items") {
        const { ruleValue, message } = unwrapRuleValue(rawRuleValue);
        const nested = new ItemsValidator(
          {
            ...this.errorParams,
            fieldName: fieldPath,
            fieldPath,
            message: message ?? this.errorParams.message
          },
          display,
          value,
          ruleValue,
          this.formData
        );
        nested.setParentFieldName(fieldPath);
        const nestedError = nested.validate(this.formData);
        if (nestedError) return nestedError;
        continue;
      }

      const { ruleValue, message } = unwrapRuleValue(rawRuleValue);

      const validator = ValidatorFactory.createValidator(
        ruleName,
        {
          ...this.errorParams,
          fieldName: fieldPath,
          displayName: display,
          fieldPath,
          message: message ?? this.errorParams.message
        },
        display,
        value,
        ruleValue,
        this.formData
      );

      if (!validator) {
        logger.warn(`No validator registered for rule "${ruleName}" (field: ${fieldPath})`);
        continue;
      }

      const error = validator.validate(this.formData);
      if (error) return error;
    }
    return null;
  }

  formatDisplayName(fieldName) {
    return fieldName
      .replace(/[_\-]/g, " ")
      .replace(/\w\S*/g, (txt) => txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase());
  }

  getParentFieldName() {
    return this.parentFieldName || "array";
  }

  setParentFieldName(parentFieldName) {
    this.parentFieldName = parentFieldName;
  }
}
