import BaseValidator from "../BaseValidator";

/**
 * Asserts the value is a map: a container whose keys are all non-numeric.
 *
 * Accepts plain objects with string keys. Rejects:
 *   - scalars, null, undefined
 *   - JS arrays (their keys are numeric)
 *   - objects with any numeric key
 */
export default class MapValidator extends BaseValidator {
  validate() {
    if (this.value === null || typeof this.value !== "object" || Array.isArray(this.value)) {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    const keys = Object.keys(this.value);
    const anyNumeric = keys.some((k) => /^\d+$/.test(k));

    if (anyNumeric) {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    return null;
  }
}
