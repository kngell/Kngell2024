import BaseValidator from "../BaseValidator";

/**
 * Mirrors App\Validators\DateAfterValidator.
 * Comparison is done at second precision on UTC-normalized dates
 * so it matches DateTimeImmutable behaviour server-side.
 */
const SUPPORTED_FORMATS = ["Y-m-d H:i:s", "Y-m-d", "d/m/Y", "m/d/Y", "d-m-Y"];

const FORMAT_REGEX = {
  "Y-m-d H:i:s": /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/,
  "Y-m-d": /^(\d{4})-(\d{2})-(\d{2})$/,
  "d/m/Y": /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/,
  "m/d/Y": /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/,
  "d-m-Y": /^(\d{1,2})-(\d{1,2})-(\d{4})$/
};

export default class DateAfterValidator extends BaseValidator {
  constructor(errorParams, display, value, ruleValue, formData) {
    super(errorParams, display, value, ruleValue);
    this.formData = formData;
  }

  validate() {
    if (this.isEmpty(this.value)) return null;

    const otherDateValue = this.resolveFieldValue(this.ruleValue);
    if (this.isEmpty(otherDateValue)) return null;

    const currentDate = this.tryParse(String(this.value).trim());
    const otherDate = this.tryParse(String(otherDateValue).trim());

    // Invalid format on either side → defer to DateFormatValidator.
    if (currentDate === null || otherDate === null) return null;

    const orEqual = this.isOrEqual();
    const isSatisfied = orEqual ? currentDate >= otherDate : currentDate > otherDate;

    if (!isSatisfied) {
      const template = this.errorParams.message ?? "%s must be after %s";
      return this.errorMessage(template, this.display, this.ruleValue);
    }

    return null;
  }

  isOrEqual() {
    // `date_after_or_equal` must opt in explicitly. Wire it through
    // errorParams (e.g. { orEqual: true }) since BaseValidator does not
    // expose `this.orEqual` / `this.options`.
    return this.errorParams?.orEqual === true;
  }

  /**
   * Returns a comparable epoch (seconds) or null when the value
   * does not match any supported format strictly.
   */
  tryParse(value) {
    if (typeof value !== "string" || value === "") return null;

    for (const format of SUPPORTED_FORMATS) {
      const m = FORMAT_REGEX[format].exec(value);
      if (!m) continue;

      const parsed = this.buildEpoch(format, m);
      if (parsed === null) continue;

      if (this.formatEpoch(parsed, format) !== value) continue;

      return parsed;
    }
    return null;
  }

  buildEpoch(format, m) {
    let year,
      month,
      day,
      hour = 0,
      minute = 0,
      second = 0;

    switch (format) {
      case "Y-m-d H:i:s":
        [, year, month, day, hour, minute, second] = m;
        break;
      case "Y-m-d":
        [, year, month, day] = m;
        break;
      case "d/m/Y":
      case "d-m-Y":
        [, day, month, year] = m;
        break;
      case "m/d/Y":
        [, month, day, year] = m;
        break;
      default:
        return null;
    }

    year = Number(year);
    month = Number(month);
    day = Number(day);
    hour = Number(hour);
    minute = Number(minute);
    second = Number(second);

    const d = new Date(Date.UTC(year, month - 1, day, hour, minute, second));
    if (
      d.getUTCFullYear() !== year ||
      d.getUTCMonth() !== month - 1 ||
      d.getUTCDate() !== day ||
      d.getUTCHours() !== hour ||
      d.getUTCMinutes() !== minute ||
      d.getUTCSeconds() !== second
    ) {
      return null;
    }

    return Math.floor(d.getTime() / 1000);
  }

  formatEpoch(epoch, format) {
    const d = new Date(epoch * 1000);
    const pad = (n) => String(n).padStart(2, "0");
    const y = d.getUTCFullYear();
    const mo = pad(d.getUTCMonth() + 1);
    const da = pad(d.getUTCDate());
    const h = pad(d.getUTCHours());
    const mi = pad(d.getUTCMinutes());
    const s = pad(d.getUTCSeconds());

    switch (format) {
      case "Y-m-d H:i:s":
        return `${y}-${mo}-${da} ${h}:${mi}:${s}`;
      case "Y-m-d":
        return `${y}-${mo}-${da}`;
      case "d/m/Y":
        return `${Number(da)}/${Number(mo)}/${y}`;
      case "m/d/Y":
        return `${Number(mo)}/${Number(da)}/${y}`;
      case "d-m-Y":
        return `${Number(da)}-${Number(mo)}-${y}`;
      default:
        return null;
    }
  }
}
