import BaseValidator from "../BaseValidator";

/**
 * Asserts the value is a list: a container whose keys are all numeric.
 *
 * Accepts both a JS Array (numeric keys by construction) and a plain
 * object with numeric keys only. Rejects:
 *   - scalars, null, undefined
 *   - objects containing any non-numeric key (e.g. a draft "add" slot)
 *   - empty objects/arrays pass unless min_items is also asserted
 */
export default class ListValidator extends BaseValidator {
  validate() {
    if (this.value === null || typeof this.value !== "object") {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    const keys = Object.keys(this.value);
    const allNumeric = keys.every((k) => /^\d+$/.test(k));

    if (!allNumeric) {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    return null;
  }
}
