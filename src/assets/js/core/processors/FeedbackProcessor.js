import BaseResponseProcessor from "js/core/processors/BaseResponseProcessor";
import { FeedbackScenario } from "js/core/feedback/FeedbackEnums";

/**
 * Thin adapter between BaseHandler's processor pipeline and FeedbackService.
 *
 * The processor's ONLY job is to translate a processor context into a
 * (envelope, scenario) pair and hand it to the service. All resolution,
 * gating, humanization, dedupe, and fan-out live in the service.
 */
export default class FeedbackProcessor extends BaseResponseProcessor {
  /**
   * @param {FeedbackService} service
   * @param {object}          options — { scenario?: FeedbackScenario }
   */
  constructor(service, options = {}) {
    super();
    this.service = service;
    this.defaultScenario = options.scenario || FeedbackScenario.SUBMIT;
  }

  canHandle(context) {
    return Boolean(this.service) && !context.suppressFeedback;
  }

  handle(context) {
    const envelope = context.result || context.error || {};
    const scenario = context.scenario || this.defaultScenario;

    const plan = this.service.reconcile(envelope, {
      scenario,
      form: context.form
    });

    this.service.execute(plan);
  }
}
