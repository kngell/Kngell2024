import BrowserLogger from "js/core/utils/BrowserLogger";
import CsrfHandler from "js/core/handlers/CsrfHandler";
import { getModalBehavior } from "./ModalBehaviorRegistry";
import { FeedbackScenario } from "js/core/feedback/FeedbackEnums";

/**
 * Maps modal types to feedback scenarios. Presets live in the service's
 * SCENARIO_PRESETS table; this map only tells the service which preset
 * to consult.
 */
const MODAL_TYPE_TO_SCENARIO = {
  confirmation: FeedbackScenario.DELETE,
  form: FeedbackScenario.SUBMIT,
  auth: FeedbackScenario.SUBMIT,
  info: FeedbackScenario.CLOSE
};

export default class ModalFeedbackOrchestrator {
  /**
   * @param {FeedbackService} feedbackService
   * @param {object}          options — { csrfHandler?, getBehavior? }
   */
  constructor(feedbackService, options = {}) {
    this.logger = new BrowserLogger("ModalFeedbackOrchestrator");
    this.service = feedbackService;
    this.csrfHandler = options.csrfHandler || new CsrfHandler();
    this.getBehavior = options.getBehavior || getModalBehavior;
  }

  /**
   * @param {object} params
   * @param {string} params.scenario  — 'open' | 'close' | 'clickOpenFail' | 'submit'
   * @param {BaseFormModal} params.modal
   * @param {Error|Object}  params.error
   * @param {Object}        params.result
   * @param {HTMLFormElement} [params.form]
   * @param {Function}      [params.retryFn]   — async () => retryResult
   */
  handleError({ scenario, modal, error, result, form }) {
    const behavior = this.getBehavior(modal?.modalType || "form");
    if (behavior.showToastOnError === false) return { handled: true };

    const envelope =
      result || error
        ? { success: false, error: error?.message, ...(result || {}) }
        : { success: false, error: error?.message || "An error occurred" };

    const feedbackScenario = this._toScenario(scenario, modal);
    this._emit(envelope, feedbackScenario, form);
    return { handled: true };
  }

  handleSuccess({ modal, result }) {
    const behavior = this.getBehavior(modal?.modalType || "form");
    if (behavior.showToastOnSuccess === false) return;

    const feedbackScenario = this._toScenario("submit", modal);
    this._emit(result || { success: true }, feedbackScenario);
  }

  // ─── Internals ──────────────────────────────────────────────

  _toScenario(scenario, modal) {
    // Prefer the modal-type mapping; fall back to the raw scenario string.
    return MODAL_TYPE_TO_SCENARIO[modal?.modalType] || scenario || FeedbackScenario.SUBMIT;
  }

  _emit(envelope, scenario, form) {
    if (!this.service) {
      this.logger.warn("No FeedbackService wired to ModalFeedbackOrchestrator");
      return;
    }
    const plan = this.service.reconcile(envelope, { scenario, form });
    this.service.execute(plan);
  }

  _isTokenMismatch(error, result) {
    return (
      result?.status === 419 ||
      result?.code === "token_mismatch" ||
      error?.status === 419 ||
      this.csrfHandler.isTokenMismatchError(result || error)
    );
  }

  _isRetryLimit(result) {
    return (result?.retryCount || 0) >= CsrfHandler.MAX_RETRIES;
  }
}
