// js/core/validation/Validators/DateFormatValidator.js
import BaseValidator from "../BaseValidator";

// PHP date-format token → regex fragment.
// Extend as needed — mirrors the server-side TOKEN_REGEX.
const TOKEN_REGEX = {
  Y: "\\d{4}",
  y: "\\d{2}",
  m: "(?:0[1-9]|1[0-2])",
  n: "(?:[1-9]|1[0-2])",
  d: "(?:0[1-9]|[12]\\d|3[01])",
  j: "(?:[1-9]|[12]\\d|3[01])",
  H: "(?:[01]\\d|2[0-3])",
  i: "[0-5]\\d",
  s: "[0-5]\\d"
};

const DEFAULT_FORMAT = "Y-m-d";

function buildRegex(format) {
  let source = "";
  let escapeNext = false;

  for (const ch of format) {
    if (escapeNext) {
      source += ch.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
      escapeNext = false;
      continue;
    }
    if (ch === "\\") {
      escapeNext = true;
      continue;
    }
    if (TOKEN_REGEX[ch]) {
      source += TOKEN_REGEX[ch];
      continue;
    }
    source += ch.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
  }

  return new RegExp(`^${source}$`);
}

/**
 * Round-trip through Date for calendar sanity (rejects 2024-02-31).
 * Only done for formats we can reliably reconstruct as a Date — currently
 * Y-m-d (the ISO default). Custom formats are validated by shape only,
 * which matches the PHP validator's behavior for non-default formats.
 */
function isValidCalendarDate(value, format) {
  if (format !== DEFAULT_FORMAT) return true;
  const d = new Date(`${value}T00:00:00Z`);
  if (Number.isNaN(d.getTime())) return false;
  return d.toISOString().slice(0, 10) === value;
}

export default class DateFormatValidator extends BaseValidator {
  validate() {
    if (this.isEmpty(this.value)) return null;
    if (typeof this.value !== "string") {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    const format = this._resolveFormat();
    const re = buildRegex(format);

    if (!re.test(this.value)) {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    if (!isValidCalendarDate(this.value, format)) {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    return null;
  }

  _resolveFormat() {
    const rv = this.ruleValue;
    if (rv === true || rv === 1 || rv === "1") return DEFAULT_FORMAT;
    if (typeof rv === "string" && rv.trim() !== "") return rv;
    // false / null / 0 / other → defensive default
    return DEFAULT_FORMAT;
  }
}
