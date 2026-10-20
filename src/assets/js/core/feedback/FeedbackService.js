import {
  MessageType,
  FeedbackOperation,
  ChannelKind,
  ChannelStrategy,
  PlacementStrategy,
  FeedbackScenario,
  MESSAGE_TYPE_VALUES,
  OPERATION_VALUES,
  CHANNEL_KIND_VALUES,
  CHANNEL_STRATEGY_VALUES,
  PLACEMENT_VALUES
} from "./FeedbackEnums.js";

/**
 * FeedbackService — owns the reconciliation of one server envelope into
 * one emission plan and its execution against registered transports.
 *
 * `reconcile()` is pure modulo the dedupe window. `execute()` fans out
 * to transports. `flush()` drains any queued transports.
 */
export const SCENARIO_PRESETS = Object.freeze({
  [FeedbackScenario.OPEN]: {
    stayOpenOnError: false,
    closeOnSuccess: false,
    closeOnError: false,
    showToastOnSuccess: true,
    showToastOnError: true,
    showInlineErrors: true,
    strategy: ChannelStrategy.SINGLE,
    defaultKind: ChannelKind.INLINE_FLASH,
    defaultPlacement: PlacementStrategy.BEFORE_FORM,
    queueUntilFlush: false
  },
  [FeedbackScenario.SUBMIT]: {
    stayOpenOnError: true,
    closeOnSuccess: true,
    closeOnError: false,
    showToastOnSuccess: true,
    showToastOnError: true,
    showInlineErrors: true,
    strategy: ChannelStrategy.SINGLE,
    defaultKind: ChannelKind.INLINE_FLASH,
    defaultPlacement: PlacementStrategy.BEFORE_FORM,
    queueUntilFlush: false
  },
  [FeedbackScenario.CLOSE]: {
    stayOpenOnError: false,
    closeOnSuccess: false,
    closeOnError: false,
    showToastOnSuccess: false,
    showToastOnError: false,
    showInlineErrors: false,
    strategy: ChannelStrategy.SILENT,
    defaultKind: ChannelKind.SILENT,
    defaultPlacement: PlacementStrategy.BEFORE_FORM,
    queueUntilFlush: false
  },
  [FeedbackScenario.CLICK_OPEN_FAIL]: {
    stayOpenOnError: false,
    closeOnSuccess: false,
    closeOnError: false,
    showToastOnSuccess: false,
    showToastOnError: true,
    showInlineErrors: false,
    strategy: ChannelStrategy.SINGLE,
    defaultKind: ChannelKind.INLINE_FLASH,
    defaultPlacement: PlacementStrategy.BEFORE_FORM,
    queueUntilFlush: false
  },
  [FeedbackScenario.DELETE]: {
    stayOpenOnError: false,
    closeOnSuccess: true,
    closeOnError: true,
    showToastOnSuccess: true,
    showToastOnError: true,
    showInlineErrors: true,
    strategy: ChannelStrategy.SINGLE,
    defaultKind: ChannelKind.INLINE_FLASH,
    defaultPlacement: PlacementStrategy.BEFORE_TABLE,
    queueUntilFlush: true
  },
  [FeedbackScenario.BACKGROUND]: {
    stayOpenOnError: true,
    closeOnSuccess: false,
    closeOnError: false,
    showToastOnSuccess: false,
    showToastOnError: false,
    showInlineErrors: false,
    strategy: ChannelStrategy.SILENT,
    defaultKind: ChannelKind.SILENT,
    defaultPlacement: PlacementStrategy.BEFORE_FORM,
    queueUntilFlush: false
  }
});

/**
 * Default policy applied when a field is missing from both server
 * feedback.* and the scenario preset. Every service constructs one of
 * these at build time; callers rarely override.
 */
export const DEFAULT_POLICY = Object.freeze({
  strategy: ChannelStrategy.SINGLE,
  defaultKind: ChannelKind.INLINE_FLASH,
  defaultPlacement: PlacementStrategy.BEFORE_FORM,
  defaultDuration: Object.freeze({
    [MessageType.SUCCESS]: 5000,
    [MessageType.ERROR]: 0,
    [MessageType.WARNING]: 5000,
    [MessageType.INFO]: 4000
  }),
  defaultDismissible: true,
  defaultShowProgress: true,
  dedupeWindowMs: 0,
  humanizeErrors: true,
  queueUntilFlush: false,
  flushDelayMs: 320,
  emitDelayMs: 0
});

/**
 * FeedbackService — owns the reconciliation of one server envelope into
 * one emission plan.
 *
 * Commit 4 ships only `reconcile()`. `execute(plan)` and `flush()` arrive
 * in Commit 5 when transports exist. `reconcile()` is pure and testable
 * in isolation.
 */
export default class FeedbackService {
  /**
   * @param {TransportRegistry} registry — transports available for execution
   * @param {object}            policy   — merged policy (see Commit 4)
   * @param {Function}          [legacyOp]
   */
  constructor(policy = {}, legacyOp = null, registry = null) {
    this.policy = { ...DEFAULT_POLICY, ...policy };
    this._seenHashes = new Map();
    this.registry = registry; // may be null in Commit 4 mode
  }
  /**
   * Execute a plan produced by reconcile(). Fans out to the plan's
   * transports in order, honoring delayMs. Returns the number of
   * messages delivered (0 for empty plans).
   *
   * @param {object} plan
   * @returns {number}
   */
  execute(plan) {
    if (!plan || !plan.transports || plan.transports.length === 0) {
      return 0;
    }
    if (!this.registry) {
      // No registry wired — reconcile-only mode. This is a no-op so
      // Commit 4's tests keep passing unchanged.
      return 0;
    }

    const delay = plan.delayMs || 0;
    const deliver = () => {
      let count = 0;
      for (const kind of plan.transports) {
        const transport = this.registry.get(kind);
        if (!transport) continue;

        const { type, message, ...rest } = plan.payload;
        const fn = transport[type];
        if (typeof fn !== "function") continue;

        fn.call(transport, message, {
          ...rest,
          placement: plan.placement
        });
        count++;
      }
      return count;
    };

    if (delay > 0) {
      setTimeout(deliver, delay);
      return plan.transports.length; // scheduled count
    }
    return deliver();
  }

  /**
   * Flush any queued transports. Called by modal close handlers.
   * Idempotent.
   */
  flush() {
    if (!this.registry) return;
    for (const kind of this.registry.availableKinds()) {
      this.registry.get(kind)?.flush?.();
    }
  }
  /**
   * Reconcile one envelope + context into an emission plan.
   * Pure modulo the dedupe window (which is stateful by design).
   *
   * @param {object} envelope — server AJAX payload
   * @param {object} context  — { scenario, form, overridePolicy? }
   * @returns {EmissionPlan}
   */
  reconcile(envelope = {}, context = {}) {
    const scenario = context.scenario || FeedbackScenario.SUBMIT;

    // ── Step 1: normalize operation ────────────────────────
    // `operation` is used ONLY by downstream steps (humanization).
    // It NEVER decides whether feedback is emitted. The server
    // already decided that by sending (or not sending) a message.
    const operation = this._resolveOperation(envelope);

    // ── Step 2: resolve effective policy ───────────────────
    const preset = SCENARIO_PRESETS[scenario] || SCENARIO_PRESETS[FeedbackScenario.SUBMIT];
    const effective = {
      ...this.policy,
      ...preset,
      ...this.overridePolicy, // if this exists
      ...(context.overridePolicy || {})
    };

    // ── Step 3: resolve kind ───────────────────────────────
    // Priority: server override > behavior's success/error-specific kind
    // > behavior's defaultKind > hardcoded inline-flash.
    let kind = envelope.feedback?.kind;
    if (!CHANNEL_KIND_VALUES.has(kind)) {
      const isSuccess = envelope.success !== false;
      const preferredKind = isSuccess
        ? (effective.defaultSuccessKind ?? effective.defaultKind)
        : (effective.defaultErrorKind ?? effective.defaultKind);
      kind = CHANNEL_KIND_VALUES.has(preferredKind) ? preferredKind : ChannelKind.INLINE_FLASH;
    }
    // ── Step 3b: downgrade QUEUED on stay-open errors ─────
    if (
      kind === ChannelKind.QUEUED &&
      envelope.success === false &&
      effective.stayOpenOnError === true
    ) {
      kind = ChannelKind.INLINE_FLASH;
    }

    // ── Step 4: resolve strategy ───────────────────────────
    let strategy = envelope.feedback?.strategy;
    if (!CHANNEL_STRATEGY_VALUES.has(strategy)) {
      strategy = CHANNEL_STRATEGY_VALUES.has(effective.strategy)
        ? effective.strategy
        : ChannelStrategy.SINGLE;
    }

    // ── Step 5: expand strategy → kinds[] ──────────────────
    const kinds = this._expandStrategy(strategy, kind, context.form);

    // ── Step 6: resolve placement (only consulted if any kind is inline) ──
    const needsPlacement = kinds.some(
      (k) => k === ChannelKind.INLINE_FLASH || k === ChannelKind.TABLE_FLASH
    );
    let placement = null;
    if (needsPlacement) {
      placement = envelope.feedback?.placement;
      if (!PLACEMENT_VALUES.has(placement)) {
        placement = PLACEMENT_VALUES.has(effective.defaultPlacement)
          ? effective.defaultPlacement
          : PlacementStrategy.BEFORE_FORM;
      }
    }

    // ── Step 7: resolve payload ────────────────────────────
    const type = this._resolveType(envelope, effective);
    let message = this._resolveMessage(envelope, type);
    const title = envelope.feedback?.title ?? null;
    const duration = this._resolveDuration(envelope, effective, type);
    const dismissible = envelope.feedback?.dismissible ?? effective.defaultDismissible;
    const showProgress =
      Boolean(envelope.feedback?.showProgress ?? effective.defaultShowProgress) &&
      Boolean(duration);
    const extra = envelope.feedback?.extra ?? {};

    // Step 8 — humanize (policy-gated)
    if (!envelope.success && effective.humanizeErrors) {
      message = this._humanizeError({
        status: envelope.status ?? null,
        message,
        displayName: extra.entityLabel || "item",
        operation
      });
    }

    // ── Step 9: scenario gates ─────────────────────────────
    if (envelope.success && effective.showToastOnSuccess === false) {
      return this._emptyPlan(operation);
    }
    if (!envelope.success && effective.showToastOnError === false) {
      return this._emptyPlan(operation);
    }

    // ── Step 10: dedupe ────────────────────────────────────
    if (effective.dedupeWindowMs > 0) {
      if (this._isDuplicate(type, message, effective.dedupeWindowMs)) {
        return this._emptyPlan(operation);
      }
    }

    // ── Step 11: transport availability fallback ───────────
    const availableTransports = context.availableTransports ?? this.buildAvailableTransports();
    const availableKinds = this._applyTransportFallback(kinds, availableTransports);

    // ── Step 12: build plan ────────────────────────────────
    return {
      transports: availableKinds,
      payload: {
        message,
        type,
        title,
        duration,
        dismissible,
        showProgress,
        extra
      },
      placement,
      operation,
      delayMs: effective.queueUntilFlush ? 0 : effective.emitDelayMs || 0,
      queueUntilFlush: Boolean(effective.queueUntilFlush),
      flushDelayMs: effective.flushDelayMs || 320
    };
  }

  // ────────────────────────────────────────────────────────
  // Resolution helpers
  // ────────────────────────────────────────────────────────

  _humanizeError({ status, message, displayName = "item", operation = "save" }) {
    if (typeof message === "string" && message.trim().startsWith("<!DOCTYPE")) {
      return message;
    }
    const lower = displayName.toLowerCase();
    const isDelete = operation === "delete";
    const looksLikeSql = (m) =>
      typeof m === "string" &&
      /SQLSTATE|Integrity constraint|FOREIGN KEY|Cannot delete or update a parent row|SQL syntax|Duplicate entry|Cannot add or update a child row/i.test(
        m
      );

    if (isDelete) {
      // Deletion-specific phrasing
      if (status == null) {
        if (looksLikeSql(message))
          return `This ${lower} can't be deleted because it's still referenced by other records.`;
        return message || "Couldn't reach the server. Please check your connection and try again.";
      }
      if (status === 401 || status === 403)
        return "You don't have permission to perform this action.";
      if (status === 404) return `This ${lower} no longer exists. The list will refresh.`;
      if (status === 409)
        return `This ${lower} can't be deleted because it's still in use by other records.`;
      if (status === 422)
        return looksLikeSql(message)
          ? `This ${lower} can't be deleted right now.`
          : message || `This ${lower} can't be deleted.`;
      if (status >= 500) return "Something went wrong on our end. Please try again.";
      if (looksLikeSql(message))
        return `This ${lower} can't be deleted because it's still referenced by other records.`;
      return message || `Failed to delete ${lower}. Please try again.`;
    }

    // Save/update/insert — general humanization
    if (looksLikeSql(message)) return "A database error occurred. Please try again.";
    if (status === 401 || status === 403)
      return "You don't have permission to perform this action.";
    if (status === 404) return `This ${lower} no longer exists.`;
    if (status >= 500 && (!message || message.includes("database"))) {
      return "Something went wrong on our end. Please try again.";
    }

    return message || `Failed to ${operation} ${lower}. Please try again.`;
  }

  /**
   * Returns the kinds this service can actually deliver to, based on
   * its registry. Empty array if no registry is wired (Commit-4 mode).
   */
  buildAvailableTransports() {
    if (!this.registry) return [];
    return this.registry.availableKinds();
  }
  _resolveOperation(envelope) {
    const raw = envelope?.operation;
    if (typeof raw === "string") {
      const normalized = raw.trim().toLowerCase();
      if (OPERATION_VALUES.has(normalized)) {
        return normalized;
      }
    }
    return FeedbackOperation.SKIP;
  }

  _resolveType(envelope, effective) {
    const raw = envelope?.feedback?.type;
    if (MESSAGE_TYPE_VALUES.has(raw)) return raw;

    return envelope?.success ? MessageType.SUCCESS : MessageType.ERROR;
  }

  _resolveMessage(envelope, type) {
    if (envelope?.feedback?.message) return envelope.feedback.message;
    if (envelope?.success && envelope?.message) return envelope.message;
    if (!envelope?.success && envelope?.error) return envelope.error;

    // Non-JSON response (PHP error page, HTML 500, etc.). Produce a
    // diagnostic message instead of the generic fallback so the developer
    // has something to work with.
    const raw = envelope?.data || envelope?.response;
    if (typeof raw === "string" && raw.trim().startsWith("<!DOCTYPE")) {
      return `Server error (${envelope.status ?? 500}). Check the PHP error log.`;
    }

    return envelope?.success ? "Operation successful" : "An error occurred";
  }

  _resolveDuration(envelope, effective, type) {
    const raw = envelope?.feedback?.duration;
    if (raw === null) return null;
    if (Number.isFinite(raw)) return raw;
    return effective.defaultDuration?.[type] ?? null;
  }

  _expandStrategy(strategy, kind, _form) {
    switch (strategy) {
      case ChannelStrategy.SINGLE:
        return [kind];
      case ChannelStrategy.DUAL:
        return [ChannelKind.INLINE_FLASH, ChannelKind.TOAST];
      case ChannelStrategy.AUTO:
        // Commit 4 stubs this to single-kind; Commit 5 fills in the DOM sniff.
        return [kind];
      case ChannelStrategy.SILENT:
        return [ChannelKind.SILENT];
      default:
        return [kind];
    }
  }

  _applyTransportFallback(kinds, available) {
    // If no availability list is provided, trust the plan as-is.
    // Commit 5 will pass a real list. Tests pass nothing and get identity.
    if (!Array.isArray(available) || available.length === 0) {
      return kinds;
    }
    const availableSet = new Set(available);
    return kinds.map((k) => {
      if (availableSet.has(k)) return k;
      if (k === ChannelKind.TOAST && availableSet.has(ChannelKind.INLINE_FLASH)) {
        return ChannelKind.INLINE_FLASH;
      }
      if (k === ChannelKind.INLINE_FLASH && availableSet.has(ChannelKind.TOAST)) {
        return ChannelKind.TOAST;
      }
      return ChannelKind.SILENT;
    });
  }

  _isDuplicate(type, message, windowMs) {
    const now = Date.now();
    const key = `${type}|${message}`;

    const last = this._seenHashes.get(key);
    if (last !== undefined && now - last < windowMs) {
      return true;
    }

    this._seenHashes.set(key, now);
    // Opportunistic prune — keeps the map from growing unbounded in long sessions.
    if (this._seenHashes.size > 100) {
      for (const [k, t] of this._seenHashes) {
        if (now - t > windowMs) this._seenHashes.delete(k);
      }
    }
    return false;
  }

  _emptyPlan(operation) {
    return {
      transports: [],
      payload: null,
      placement: null,
      operation,
      delayMs: 0,
      queueUntilFlush: false,
      flushDelayMs: 320
    };
  }
}
