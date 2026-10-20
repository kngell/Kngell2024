import BaseValidator from "../BaseValidator";

export default class RequiredIfValidator extends BaseValidator {
  validate(formData = {}) {
    if (formData && Object.keys(formData).length > 0) this.formData = formData;
    const conditions = this.parseConditions(this.ruleValue);

    for (const [targetFieldName, expectedValue] of conditions) {
      const actualValue = this.resolveFieldValue(targetFieldName);

      const triggered =
        expectedValue !== null
          ? this.convertToString(actualValue) === this.convertToString(expectedValue)
          : !this.isEmpty(actualValue);

      if (triggered && this.isEmpty(this.value)) {
        return this.errorMessage(this.errorParams.message, this.display, targetFieldName);
      }
    }

    return null;
  }

  /**
   * Parse a rule value into a list of [field, value?] conditions.
   * Grammar: condition = field | field=value; rule = condition ("|" condition)*
   */
  parseConditions(ruleValue) {
    return String(ruleValue)
      .split("|")
      .map((part) => part.trim())
      .filter((part) => part !== "")
      .map((part) => {
        const eqIndex = part.indexOf("=");
        if (eqIndex !== -1) {
          return [part.slice(0, eqIndex).trim(), part.slice(eqIndex + 1).trim()];
        }
        return [part, null];
      });
  }
}
