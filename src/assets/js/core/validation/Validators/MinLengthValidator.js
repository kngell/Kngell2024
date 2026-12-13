import BaseValidator from "../BaseValidator";

export default class MinLengthValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null; // skip empty (PHP: return false)

    const value = this._toLengthString(this.value);
    const min = parseInt(this.ruleValue, 10);

    if (!Number.isFinite(min)) return null;
    if (value.length < min) {
      return this.errorMessage(this.errorParams.message, this.display, min);
    }
    return null;
  }

  _toLengthString(value) {
    if (value === null || value === undefined) return "";
    if (typeof value === "string") return value;
    if (typeof value === "number" || typeof value === "boolean") return String(value);
    // Arrays / objects: match PHP's "string cast → ''" by treating non-scalars as empty
    // so length rules never silently fail on the wrong value type.
    return "";
  }
}
