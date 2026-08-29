import BaseValidator from "../BaseValidator";

export default class StringValidator extends BaseValidator {
  validate() {
    if (!this.isEmpty(this.value) && typeof this.value !== "string") {
      return this.errorMessage(this.errorParams.message, this.display);
    }
    return null;
  }
}
