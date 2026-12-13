import BaseValidator from "../BaseValidator";

function todayUTC() {
  const now = new Date();
  return Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate());
}

export default class BackDatingValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null;
    if (!this.errorParams.message) return null;
    if (typeof this.value !== "string") return null;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(this.value)) return null;

    const days = Number(this.ruleValue);
    if (!Number.isFinite(days) || days < 0) return null;

    const d = new Date(`${this.value}T00:00:00Z`);
    if (Number.isNaN(d.getTime())) return null;

    const cutoff = new Date(todayUTC());
    cutoff.setUTCDate(cutoff.getUTCDate() - days);

    if (d.getTime() < cutoff.getTime()) {
      return this.errorMessage(this.errorParams.message, this.display, days);
    }
    return null;
  }
}
