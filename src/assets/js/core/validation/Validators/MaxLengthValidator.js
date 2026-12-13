import BaseValidator from "../BaseValidator";

export default class MaxLengthValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null; // skip empty

    const value = this._toLengthString(this.value);
    const max = parseInt(this.ruleValue, 10);

    if (!Number.isFinite(max)) return null;
    if (value.length > max) {
      return this.errorMessage(this.errorParams.message, this.display, max);
    }
    return null;
  }

  _toLengthString(value) {
    if (value === null || value === undefined) return "";
    if (typeof value === "string") return value;
    if (typeof value === "number" || typeof value === "boolean") return String(value);
    return "";
  }
}
