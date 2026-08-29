import BaseValidator from "../BaseValidator";

export default class BooleanValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null;

    const validBooleans = [true, false, 1, 0, "1", "0", "true", "false", "on", "off"];
    if (!validBooleans.includes(this.value)) {
      return this.errorMessage(this.errorParams.message, this.display);
    }
    return null;
  }
}
