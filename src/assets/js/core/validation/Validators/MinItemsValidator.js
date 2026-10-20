import BaseValidator from "../BaseValidator";

/**
 * Asserts the container has at least N numeric-keyed elements.
 * Works on both JS arrays and numeric-keyed objects.
 */
export default class MinItemsValidator extends BaseValidator {
  validate() {
    if (this.value === null || typeof this.value !== "object") {
      return null; // not a container — other rules handle this
    }

    const numericCount = Array.isArray(this.value)
      ? this.value.length
      : Object.keys(this.value).filter((k) => /^\d+$/.test(k)).length;

    if (numericCount < Number(this.ruleValue)) {
      return this.errorMessage(this.errorParams.message, this.display, this.ruleValue);
    }

    return null;
  }
}
