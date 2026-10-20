import BrowserLogger from "js/core/utils/BrowserLogger";

/**
 *
 * The service asks the registry for a transport by kind when executing
 * a plan. Transports are registered once, at service build time.
 *
 * `availableKinds()` returns the set the reconciler uses for the
 * transport-fallback step — no more env-sniffing in the algorithm.
 */
export default class TransportRegistry {
  constructor() {
    this.logger = new BrowserLogger("TransportRegistry");
    this._byKind = new Map();
  }

  register(transport) {
    const kind = transport.kind;
    if (!kind) {
      this.logger.warn("Skipping transport without kind", transport);
      return this;
    }
    if (this._byKind.has(kind)) {
      this.logger.warn(`Overwriting transport for kind: ${kind}`);
    }
    this._byKind.set(kind, transport);
    return this;
  }

  get(kind) {
    return this._byKind.get(kind) || null;
  }

  has(kind) {
    return this._byKind.has(kind);
  }

  availableKinds() {
    return Array.from(this._byKind.keys());
  }

  destroy() {
    for (const transport of this._byKind.values()) {
      transport.destroy?.();
    }
    this._byKind.clear();
  }
}
