/**
 * Abstract transport contract.
 *
 * Every concrete transport declares:
 *   - `kind`       — one of ChannelKind values
 *   - `success/error/warning/info(message, options)` — emit
 *   - `clear()`    — remove pending messages (optional)
 *   - `flush()`    — deliver deferred messages (only QueuedTransport overrides)
 *   - `destroy()`  — teardown
 *
 * Concrete transports are constructed with whatever DOM/config they need.
 * The service never inspects their internals.
 */
export default class FeedbackTransport {
  /** @type {string} — must be set by subclass */
  static kind = null;

  get kind() {
    const k = this.constructor.kind;
    if (!k) {
      throw new Error(`${this.constructor.name} must define a static kind property.`);
    }
    return k;
  }

  success(_message, _options = {}) {
    throw new Error(`${this.constructor.name}.success not implemented`);
  }

  error(_message, _options = {}) {
    throw new Error(`${this.constructor.name}.error not implemented`);
  }

  warning(_message, _options = {}) {
    throw new Error(`${this.constructor.name}.warning not implemented`);
  }

  info(_message, _options = {}) {
    throw new Error(`${this.constructor.name}.info not implemented`);
  }

  clear() {
    // Optional override
  }

  flush() {
    // Optional override — only QueuedTransport needs to defer
  }

  destroy() {
    // Optional override
  }
}
