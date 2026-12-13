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
  parseConditions(ruleValue) {
    return String(ruleValue)
      .split("|")
      .map((p) => p.trim())
      .filter((p) => p !== "")
      .map((p) => {
        const sep = p.search(/[=:]/);
        return sep === -1 ? [p, null] : [p.slice(0, sep).trim(), p.slice(sep + 1).trim()];
      });
  }
}
