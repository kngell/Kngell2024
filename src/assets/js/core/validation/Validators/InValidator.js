import BaseValidator from "../BaseValidator";

export default class InValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null;

    // Ensure ruleValue is an array
    const allowedValues = Array.isArray(this.ruleValue) ? this.ruleValue : [this.ruleValue];

    if (!allowedValues.includes(this.value)) {
      return this.errorMessage(this.errorParams.message, this.display, allowedValues.join(", "));
    }
    return null;
  }
}
