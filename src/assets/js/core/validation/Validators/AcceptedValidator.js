import BaseValidator from "../BaseValidator";

export default class AcceptedValidator extends BaseValidator {
  validate() {
    const acceptedValues = [true, 1, "1", "true", "on", "yes"];
    if (this.isEmpty(this.value) || !acceptedValues.includes(this.value)) {
      return this.errorMessage(this.errorParams.message, this.display);
    }
    return null;
  }
}
