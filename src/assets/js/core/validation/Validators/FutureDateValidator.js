import BaseValidator from "../BaseValidator";

function todayUTC() {
  const now = new Date();
  return Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate());
}

export default class FutureDateValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null;
    if (!this.errorParams.message) return null; // empty message = no error path
    if (typeof this.value !== "string") return null;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(this.value)) return null;

    const d = new Date(`${this.value}T00:00:00Z`);
    if (Number.isNaN(d.getTime())) return null;

    const mode = typeof this.ruleValue === "string" ? this.ruleValue : "not_allowed";
    const isFuture = d.getTime() > todayUTC();

    const shouldError = (mode === "not_allowed" && isFuture) || (mode === "required" && !isFuture);

    if (shouldError) {
      return this.errorMessage(this.errorParams.message, this.display);
    }
    return null;
  }
}
