// js/core/validation/Validators/UrlValidator.js
import BaseValidator from "../BaseValidator";

export default class UrlValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null;

    try {
      // eslint-disable-next-line no-new
      new URL(String(this.value));
      return null;
    } catch {
      return this.errorMessage(this.errorParams.message, this.display);
    }
  }
}
