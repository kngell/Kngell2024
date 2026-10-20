// BaseResponseProcessor.js
export default class BaseResponseProcessor {
  /**
   * Set to true on a processor subclass to mark it as safe to run inside
   * FormValidator.processAjaxResult() — i.e. it only depends on context
   * fields that FormValidator's locally-built context actually provides
   * (form, result, validator, shouldRedirect, redirectUrl, redirectDelay,
   * preventDefault, metadata), NOT on fields only BaseHandler._buildContext()
   * populates (operation, isSuccess, error, type, entityId).
   *
   * Defaults to false: any processor destined for BaseHandler's own
   * processor pipeline (redirect, feedback, entity dispatch, etc.) is
   * excluded from FormValidator automatically, with no separate list to
   * maintain. Only processors that genuinely need to run pre-validation-
   * event, against FormValidator's own context shape, should opt in.
   */
  static isValidatorProcessor = false;

  canHandle(context) {
    return true;
  }
  process(context) {
    if (this.canHandle(context)) this.handle(context);
  }
  handle(context) {}
}
