import FeedbackService from "js/core/feedback/FeedbackService";
import TransportRegistry from "js/core/feedback/TransportRegistry";
import FeedbackTransport from "js/core/feedback/transports/FeedbackTransport";
import { ChannelKind, PlacementStrategy } from "js/core/feedback/FeedbackEnums";

class RecordingTransport extends FeedbackTransport {
  static kind = "recording";
  constructor() {
    super();
    this.calls = [];
  }
  _record(type, message, options) {
    this.calls.push({ type, message, options });
  }
  success(m, o) {
    this._record("success", m, o);
  }
  error(m, o) {
    this._record("error", m, o);
  }
  warning(m, o) {
    this._record("warning", m, o);
  }
  info(m, o) {
    this._record("info", m, o);
  }
}

function buildServiceWith(kinds) {
  const registry = new TransportRegistry();
  const transports = new Map();
  for (const kind of kinds) {
    const t = new RecordingTransport();
    // Override kind per instance so registry keys are correct.
    Object.defineProperty(t, "kind", { value: kind, configurable: true });
    registry.register(t);
    transports.set(kind, t);
  }
  const service = new FeedbackService({}, null, registry);
  return { service, transports };
}

describe("FeedbackService.execute", () => {
  it("returns 0 for empty plans", () => {
    const { service } = buildServiceWith([ChannelKind.INLINE_FLASH]);
    const plan = { transports: [], payload: null, operation: "skip", delayMs: 0 };
    expect(service.execute(plan)).toBe(0);
  });

  it("returns 0 when no registry is wired", () => {
    const service = new FeedbackService();
    const plan = {
      transports: [ChannelKind.INLINE_FLASH],
      payload: { type: "success", message: "OK" },
      placement: null,
      delayMs: 0
    };
    expect(service.execute(plan)).toBe(0);
  });

  it("delivers to a single transport", () => {
    const { service, transports } = buildServiceWith([ChannelKind.INLINE_FLASH]);
    const plan = {
      transports: [ChannelKind.INLINE_FLASH],
      payload: { type: "success", message: "OK" },
      placement: PlacementStrategy.BEFORE_FORM,
      delayMs: 0
    };
    const delivered = service.execute(plan);
    expect(delivered).toBe(1);
    const calls = transports.get(ChannelKind.INLINE_FLASH).calls;
    expect(calls).toHaveLength(1);
    expect(calls[0].type).toBe("success");
    expect(calls[0].message).toBe("OK");
    expect(calls[0].options.placement).toBe(PlacementStrategy.BEFORE_FORM);
  });

  it("fans out to two transports for DUAL plans", () => {
    const { service, transports } = buildServiceWith([ChannelKind.INLINE_FLASH, ChannelKind.TOAST]);
    const plan = {
      transports: [ChannelKind.INLINE_FLASH, ChannelKind.TOAST],
      payload: { type: "success", message: "OK" },
      placement: PlacementStrategy.BEFORE_FORM,
      delayMs: 0
    };
    const delivered = service.execute(plan);
    expect(delivered).toBe(2);
    expect(transports.get(ChannelKind.INLINE_FLASH).calls).toHaveLength(1);
    expect(transports.get(ChannelKind.TOAST).calls).toHaveLength(1);
  });

  it("skips transports not present in the registry", () => {
    const { service } = buildServiceWith([ChannelKind.INLINE_FLASH]);
    const plan = {
      transports: [ChannelKind.INLINE_FLASH, ChannelKind.TOAST],
      payload: { type: "success", message: "OK" },
      placement: null,
      delayMs: 0
    };
    expect(service.execute(plan)).toBe(1);
  });

  it("defers delivery when delayMs > 0", async () => {
    jest.useFakeTimers();
    const { service, transports } = buildServiceWith([ChannelKind.INLINE_FLASH]);
    const plan = {
      transports: [ChannelKind.INLINE_FLASH],
      payload: { type: "success", message: "OK" },
      placement: null,
      delayMs: 500
    };
    service.execute(plan);
    expect(transports.get(ChannelKind.INLINE_FLASH).calls).toHaveLength(0);
    jest.advanceTimersByTime(500);
    expect(transports.get(ChannelKind.INLINE_FLASH).calls).toHaveLength(1);
    jest.useRealTimers();
  });

  it("flush() calls flush on every registered transport", () => {
    const { service, transports } = buildServiceWith([ChannelKind.INLINE_FLASH]);
    const t = transports.get(ChannelKind.INLINE_FLASH);
    t.flush = jest.fn();
    service.flush();
    expect(t.flush).toHaveBeenCalledTimes(1);
  });
});
