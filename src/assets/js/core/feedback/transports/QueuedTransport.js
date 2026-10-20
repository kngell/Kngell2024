import FeedbackTransport from "./FeedbackTransport.js";
import { ChannelKind } from "../FeedbackEnums.js";

/**
 * Wraps a target transport and buffers all emissions until `flush()`.
 *
 * The queuing is the transport's ONLY responsibility — deciding WHEN to
 * flush is the caller's job (typically: on modal close). This replaces
 * the old ModalFeedbackChannel, which reached into FlashManager internals
 * to find a target. Now the target is injected.
 */
export default class QueuedTransport extends FeedbackTransport {
  static kind = ChannelKind.QUEUED;

  /**
   * @param {FeedbackTransport} target   — the transport to deliver to on flush
   * @param {object}            options  — { flushDelayMs }
   */
  constructor(target, options = {}) {
    super();
    if (!target) {
      throw new Error("QueuedTransport requires a target transport");
    }
    this.target = target;
    this.flushDelayMs = options.flushDelayMs ?? 320;
    this._queue = [];
  }

  _enqueue(type, message, options = {}) {
    this._queue.push({ type, message, options });
  }

  success(message, options) {
    this._enqueue("success", message, options);
  }
  error(message, options) {
    this._enqueue("error", message, options);
  }
  warning(message, options) {
    this._enqueue("warning", message, options);
  }
  info(message, options) {
    this._enqueue("info", message, options);
  }

  clear() {
    this._queue = [];
  }

  /**
   * Deliver everything buffered to the target. Idempotent — a second call
   * with an empty queue is a no-op.
   */
  flush() {
    if (this._queue.length === 0) return;
    const items = this._queue;
    this._queue = [];

    setTimeout(() => {
      for (const { type, message, options } of items) {
        const fn = this.target[type];
        if (typeof fn === "function") fn.call(this.target, message, options);
      }
    }, this.flushDelayMs);
  }

  destroy() {
    this._queue = [];
    this.target = null;
  }
}
