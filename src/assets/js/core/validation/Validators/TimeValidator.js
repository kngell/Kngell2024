import BaseValidator from "../BaseValidator";

const TIME_RE = /^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/;

export default class TimeValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null;
    if (typeof this.value !== "string" || !TIME_RE.test(this.value)) {
      return this.errorMessage(this.errorParams.message, this.display);
    }
    return null;
  }
}
