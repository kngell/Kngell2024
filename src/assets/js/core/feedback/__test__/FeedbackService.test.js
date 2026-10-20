import FeedbackService, { SCENARIO_PRESETS, DEFAULT_POLICY } from "../FeedbackService.js";
import {
  MessageType,
  FeedbackOperation,
  ChannelKind,
  ChannelStrategy,
  PlacementStrategy,
  FeedbackScenario
} from "../FeedbackEnums.js";

describe("FeedbackService.reconcile", () => {
  let service;
  beforeEach(() => {
    service = new FeedbackService();
  });

  // ── Operation normalization ─────────────────────────────

  it("normalizes uppercase SqlStatement values to FeedbackOperation", () => {
    const plan = service.reconcile(
      { success: true, operation: "INSERT", message: "OK" },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.operation).toBe(FeedbackOperation.INSERT);
    expect(plan.transports).toContain(ChannelKind.INLINE_FLASH);
  });

  // CHANGED: renamed. "SELECT" isn't in OPERATION_VALUES, so the resolver
  // falls through to SKIP. The old name implied SKIP was a semantic choice.
  it("falls back to SKIP when the server sends an operation the enum doesn't know", () => {
    const plan = service.reconcile(
      { success: true, operation: "SELECT", message: "No changes were made" },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.operation).toBe(FeedbackOperation.SKIP);
    expect(plan.transports.length).toBeGreaterThan(0);
    expect(plan.payload.message).toBe("No changes were made");
  });

  // CHANGED: was "does not skip on SKIP when the response is an error".
  // "skip on SKIP" was confusing. The point is: an empty operation + a
  // failed envelope still emits an error plan.
  it("emits an error plan when operation is missing but the envelope failed", () => {
    const plan = service.reconcile(
      { success: false, operation: "", error: "Server blew up" },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.transports.length).toBeGreaterThan(0);
    expect(plan.payload.message).toBe("Server blew up");
    expect(plan.payload.type).toBe(MessageType.ERROR);
  });

  // CHANGED: replaced the no-op "returns empty plan when the resolved
  // message is empty" test — it had no assertions and documented an
  // unreachable path. Test the actual fallback instead.
  it("falls back to 'Operation successful' when a successful envelope has no message", () => {
    const plan = service.reconcile(
      { success: true, operation: "INSERT" },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.payload.message).toBe("Operation successful");
  });

  // CHANGED: the old "returns empty plan for missing operation" had its
  // assertion commented out because the plan is NOT empty — SKIP does
  // not gate emission. Assert the real behavior.
  it("falls back to SKIP operation but still emits when the server omits operation", () => {
    const plan = service.reconcile(
      { success: true, message: "OK" },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.operation).toBe(FeedbackOperation.SKIP);
    expect(plan.transports).toEqual([ChannelKind.INLINE_FLASH]);
  });

  // ── Kind resolution + precedence ────────────────────────

  it("server kind wins over scenario preset", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { kind: ChannelKind.TOAST }
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.transports).toContain(ChannelKind.TOAST);
  });

  // CHANGED: dropped the pointless `authService` local. It was a fresh
  // FeedbackService with no extra policy, so it tested nothing that
  // `service` didn't already test.
  it("scenario preset kind wins over service default", () => {
    const plan = service.reconcile(
      {
        success: false,
        operation: "INSERT",
        error: "Nope"
      },
      { scenario: FeedbackScenario.DELETE }
    );
    expect(plan.transports).toContain(ChannelKind.INLINE_FLASH);
    expect(plan.placement).toBe(PlacementStrategy.BEFORE_TABLE);
  });

  it("invalid server kind falls back to scenario preset", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { kind: "not-a-real-kind" }
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.transports).toContain(ChannelKind.INLINE_FLASH);
  });

  // ── Strategy expansion ──────────────────────────────────

  it("DUAL strategy expands to INLINE_FLASH + TOAST", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { strategy: ChannelStrategy.DUAL }
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.transports).toEqual([ChannelKind.INLINE_FLASH, ChannelKind.TOAST]);
  });

  it("SILENT strategy produces only SILENT transport", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { strategy: ChannelStrategy.SILENT }
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.transports).toEqual([ChannelKind.SILENT]);
  });

  // ── Placement only when needed ──────────────────────────

  it("placement is null for toast-only plans", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { kind: ChannelKind.TOAST }
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.placement).toBeNull();
  });

  it("placement resolves for inline-flash plans", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { kind: ChannelKind.INLINE_FLASH }
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.placement).toBe(PlacementStrategy.BEFORE_FORM);
  });

  // ── Payload resolution ──────────────────────────────────

  it("payload type defaults to success/error from envelope.success", () => {
    const successPlan = service.reconcile(
      { success: true, operation: "INSERT", message: "OK" },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(successPlan.payload.type).toBe(MessageType.SUCCESS);

    const errPlan = service.reconcile(
      { success: false, operation: "INSERT", error: "Nope" },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(errPlan.payload.type).toBe(MessageType.ERROR);
  });

  it("server message wins over envelope.message/error", () => {
    const plan = service.reconcile(
      {
        success: false,
        operation: "DELETE",
        error: "raw",
        feedback: { message: "server-supplied" }
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.payload.message).toBe("server-supplied");
  });

  it("showProgress coerces to false when duration is falsy", () => {
    const plan = service.reconcile(
      {
        success: false,
        operation: "INSERT",
        error: "Nope",
        feedback: { showProgress: true, duration: null }
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.payload.showProgress).toBe(false);
  });

  // ── Scenario gates ──────────────────────────────────────

  it("empty plan when showToastOnSuccess is false and call succeeds", () => {
    const plan = service.reconcile(
      { success: true, operation: "INSERT", message: "OK" },
      { scenario: FeedbackScenario.CLOSE }
    );
    expect(plan.transports).toEqual([]);
  });

  it("empty plan when showToastOnError is false and call fails", () => {
    const plan = service.reconcile(
      { success: false, operation: "INSERT", error: "Nope" },
      { scenario: FeedbackScenario.BACKGROUND }
    );
    expect(plan.transports).toEqual([]);
  });

  // ── Humanize gate ───────────────────────────────────────

  it("humanizes SQL leaks on DELETE failures", () => {
    const plan = service.reconcile(
      {
        success: false,
        operation: "DELETE",
        status: 409,
        error: "Cannot delete or update a parent row"
      },
      { scenario: FeedbackScenario.DELETE }
    );
    expect(plan.payload.message).toMatch(/still in use by other records/);
  });

  it("passes through non-SQL server messages unchanged", () => {
    const plan = service.reconcile(
      {
        success: false,
        operation: "UPDATE",
        status: 422,
        error: "Email address already in use"
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.payload.message).toBe("Email address already in use");
  });

  // CHANGED: this test previously asserted the *opposite* of what the
  // service does. `_humanizeError`'s save/update branch explicitly
  // humanizes SQLSTATE leaks on every operation. Split into two tests
  // that describe reality:
  //   1. SQL leaks on INSERT/UPDATE → humanized.
  //   2. Non-SQL errors on INSERT/UPDATE → passed through.
  it("humanizes SQL leaks on non-DELETE errors", () => {
    const plan = service.reconcile(
      {
        success: false,
        operation: "INSERT",
        status: 500,
        error: "SQLSTATE[23000]: Integrity constraint violation"
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.payload.message).toBe("A database error occurred. Please try again.");
  });

  it("passes through non-SQL errors on non-DELETE operations", () => {
    const plan = service.reconcile(
      {
        success: false,
        operation: "UPDATE",
        status: 422,
        error: "That name is already taken"
      },
      { scenario: FeedbackScenario.SUBMIT }
    );
    expect(plan.payload.message).toBe("That name is already taken");
  });

  // ── Dedupe ──────────────────────────────────────────────

  it("dedupes identical type+message within the window", () => {
    const deduped = new FeedbackService({ dedupeWindowMs: 1000 });
    const envelope = { success: true, operation: "INSERT", message: "OK" };
    const ctx = { scenario: FeedbackScenario.SUBMIT };

    const first = deduped.reconcile(envelope, ctx);
    const second = deduped.reconcile(envelope, ctx);

    expect(first.transports.length).toBeGreaterThan(0);
    expect(second.transports).toEqual([]);
  });

  // ── Transport availability fallback ─────────────────────

  it("falls back to inline-flash when toast is unavailable", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { kind: ChannelKind.TOAST }
      },
      {
        scenario: FeedbackScenario.SUBMIT,
        availableTransports: [ChannelKind.INLINE_FLASH]
      }
    );
    expect(plan.transports).toEqual([ChannelKind.INLINE_FLASH]);
  });

  // CHANGED: split into two tests. The old one papered over the empty-array
  // behavior with a "planForced" workaround and never asserted on `plan`.
  // The empty-array case is documented behavior ("no info → identity"),
  // so test it as such. The mutual-exclusion case is what the old name
  // described, so test it directly.
  it("leaves the plan unchanged when availableTransports is an empty array", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { kind: ChannelKind.INLINE_FLASH }
      },
      {
        scenario: FeedbackScenario.SUBMIT,
        availableTransports: []
      }
    );
    // Empty array means "caller didn't supply availability info" —
    // identity, not "nothing available."
    expect(plan.transports).toEqual([ChannelKind.INLINE_FLASH]);
  });

  it("falls back to silent when the requested kind is unavailable and no peer exists", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { kind: ChannelKind.TABLE_FLASH }
      },
      {
        scenario: FeedbackScenario.SUBMIT,
        availableTransports: [ChannelKind.SILENT]
      }
    );
    // TABLE_FLASH isn't in the availability list, and there's no
    // INLINE_FLASH or TOAST peer to downgrade to → SILENT.
    expect(plan.transports).toEqual([ChannelKind.SILENT]);
  });

  it("downgrades inline-flash to toast when inline is unavailable but toast exists", () => {
    const plan = service.reconcile(
      {
        success: true,
        operation: "INSERT",
        message: "OK",
        feedback: { kind: ChannelKind.INLINE_FLASH }
      },
      {
        scenario: FeedbackScenario.SUBMIT,
        availableTransports: [ChannelKind.TOAST]
      }
    );
    expect(plan.transports).toEqual([ChannelKind.TOAST]);
  });
});

describe("FeedbackService.reconcile — modal behavior downgrade", () => {
  let svc;

  beforeEach(() => {
    svc = new FeedbackService();
  });

  it("downgrades QUEUED to INLINE_FLASH on stay-open errors", () => {
    const plan = svc.reconcile(
      { success: false, operation: "UPDATE", error: "Validation failed" },
      {
        scenario: "submit",
        overridePolicy: {
          defaultKind: ChannelKind.QUEUED,
          stayOpenOnError: true
        }
      }
    );

    expect(plan.transports).toContain(ChannelKind.INLINE_FLASH);
    expect(plan.transports).not.toContain(ChannelKind.QUEUED);
    expect(plan.payload.message).toBe("Validation failed");
  });

  it("keeps QUEUED on close-on-error modals", () => {
    const plan = svc.reconcile(
      { success: false, operation: "DELETE", error: "Cannot delete" },
      {
        scenario: "submit",
        overridePolicy: {
          defaultKind: ChannelKind.QUEUED,
          stayOpenOnError: false
        }
      }
    );

    expect(plan.transports).toContain(ChannelKind.QUEUED);
  });

  it("keeps QUEUED on success even when stayOpenOnError is true", () => {
    const plan = svc.reconcile(
      { success: true, operation: "INSERT", message: "Saved" },
      {
        scenario: "submit",
        overridePolicy: {
          defaultKind: ChannelKind.QUEUED,
          stayOpenOnError: true
        }
      }
    );

    expect(plan.transports).toContain(ChannelKind.QUEUED);
  });
});
describe("FeedbackService.reconcile — success/error kind split", () => {
  it("uses defaultSuccessKind on success", () => {
    const svc = new FeedbackService({
      defaultKind: "inline-flash",
      defaultSuccessKind: "queued",
      defaultErrorKind: "inline-flash"
    });
    const plan = svc.reconcile(
      { success: true, operation: "UPDATE", message: "Saved" },
      { scenario: "submit" }
    );
    expect(plan.transports).toContain("queued");
  });

  it("uses defaultErrorKind on error", () => {
    const svc = new FeedbackService({
      defaultKind: "inline-flash",
      defaultSuccessKind: "queued",
      defaultErrorKind: "inline-flash"
    });
    const plan = svc.reconcile(
      { success: false, operation: "UPDATE", error: "Failed" },
      { scenario: "submit" }
    );
    expect(plan.transports).toContain("inline-flash");
    expect(plan.transports).not.toContain("queued");
  });
});
