import BaseValidator from "../BaseValidator";

export default class SizeValidator extends BaseValidator {
  validate() {
    if (!this.isEmpty(this.value) && String(this.value).length !== this.ruleValue) {
      return this.errorMessage(this.errorParams.message, this.display, this.ruleValue);
    }
    return null;
  }
}
