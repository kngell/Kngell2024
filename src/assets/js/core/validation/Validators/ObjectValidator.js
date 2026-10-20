import BaseValidator from "../BaseValidator";

export default class ObjectValidator extends BaseValidator {
  validate() {
    const mode = this.ruleValue; // 'list' | 'map' | 'mixed'

    if (typeof this.value === "string" && this.value.includes("[") && this.value.includes("]")) {
      return null;
    }

    if (this.value === null || typeof this.value !== "object") {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    const keys = Object.keys(this.value);
    const numeric = keys.filter((k) => /^\d+$/.test(k));
    const nonNumeric = keys.filter((k) => !/^\d+$/.test(k));

    switch (mode) {
      case "list":
        if (nonNumeric.length > 0) {
          return this.errorMessage(this.errorParams.message, this.display);
        }
        return null;

      case "map":
        if (numeric.length > 0) {
          return this.errorMessage(this.errorParams.message, this.display);
        }
        return null;

      case "mixed":
        return null;

      default:
        return null;
    }
  }
}
