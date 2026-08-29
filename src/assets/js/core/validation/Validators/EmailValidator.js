import BaseValidator from "../BaseValidator";

export default class EmailValidator extends BaseValidator {
  // RFC 5321 max email length
  static MAX_EMAIL_LENGTH = 254;

  validate() {
    if (this.isEmpty(this.value)) return null;

    const email = String(this.value);

    // Check length
    if (email.length > EmailValidator.MAX_EMAIL_LENGTH) {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    // Basic format validation
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    if (!emailRegex.test(email)) {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    // Additional domain validation
    if (!this.hasValidDomainPart(email)) {
      return this.errorMessage(this.errorParams.message, this.display);
    }

    return null;
  }

  hasValidDomainPart(email) {
    const atPosition = email.lastIndexOf("@");
    if (atPosition === -1) return false;

    const domain = email.substring(atPosition + 1);

    // Check if domain has at least one dot
    if (domain.indexOf(".") === -1) return false;

    // Check domain parts are not empty
    const parts = domain.split(".");
    for (const part of parts) {
      if (part.length === 0) return false;
    }

    // Strict mode: check for common invalid domains
    if (this.ruleValue === "strict" || this.ruleValue === true) {
      const invalidDomains = ["example.com", "test.com", "domain.com"];
      if (invalidDomains.includes(domain.toLowerCase())) {
        return false;
      }
    }

    return true;
  }
}
