/**
 * Feedback vocabulary — frozen string maps.
 *
 * Five of these mirror PHP enums and MUST stay in sync:
 *   MessageType        ← App\Enum\MessageType.php
 *   FeedbackOperation  ← App\Enum\FeedbackOperation.php
 *   ChannelKind        ← App\Enum\ChannelKind.php
 *   ChannelStrategy    ← App\Enum\ChannelStrategy.php
 *   PlacementStrategy  ← App\Enum\PlacementStrategy.php
 *
 * FeedbackScenario is JS-only — it describes caller context, not wire data.
 *
 * These are `Object.freeze` string maps, not Symbols and not class enums,
 * because the values cross the wire as JSON. Symbols don't serialize and
 * class enums break `===` against raw strings from the server.
 */

export const MessageType = Object.freeze({
  SUCCESS: "success",
  ERROR: "error",
  WARNING: "warning",
  INFO: "info"
});

export const FeedbackOperation = Object.freeze({
  INSERT: "insert",
  UPDATE: "update",
  DELETE: "delete",
  SKIP: "skip"
});

export const ChannelKind = Object.freeze({
  INLINE_FLASH: "inline-flash",
  TABLE_FLASH: "table-flash",
  TOAST: "toast",
  SILENT: "silent",
  QUEUED: "queued"
});

export const ChannelStrategy = Object.freeze({
  SINGLE: "single",
  DUAL: "dual",
  AUTO: "auto",
  SILENT: "silent"
});

export const PlacementStrategy = Object.freeze({
  BEFORE_FORM: "before-form",
  BEFORE_TABLE: "before-table",
  PAGE_TOP: "page-top",
  ADOPT: "adopt-existing"
});

export const FeedbackScenario = Object.freeze({
  OPEN: "open",
  SUBMIT: "submit",
  CLOSE: "close",
  CLICK_OPEN_FAIL: "clickOpenFail",
  DELETE: "delete",
  BACKGROUND: "background"
});

// Convenience: Set-based membership tests for the five wire-backed enums.
// Using Sets avoids `Object.values(X).includes(v)` in hot paths and keeps
// the validation logic in one place.

export const MESSAGE_TYPE_VALUES = new Set(Object.values(MessageType));
export const OPERATION_VALUES = new Set(Object.values(FeedbackOperation));
export const CHANNEL_KIND_VALUES = new Set(Object.values(ChannelKind));
export const CHANNEL_STRATEGY_VALUES = new Set(Object.values(ChannelStrategy));
export const PLACEMENT_VALUES = new Set(Object.values(PlacementStrategy));
