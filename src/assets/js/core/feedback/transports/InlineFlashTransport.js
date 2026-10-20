import FeedbackTransport from "./FeedbackTransport.js";
import { ChannelKind, PlacementStrategy } from "../FeedbackEnums.js";
import FlashMessage from "js/components/Flash/FlashMessage";
import BrowserLogger from "js/core/utils/BrowserLogger";

/**
 * Inline flash transport — renders messages in a DOM container adjacent
 * to a target element, using the existing FlashMessage atom.
 *
 * Placement strategy determines where the container is anchored:
 *   BEFORE_FORM   — sibling before a form (default for entity forms)
 *   BEFORE_TABLE  — sibling before a table (embedded tables)
 *   PAGE_TOP      — first child of a page container
 *   ADOPT         — reuse an existing .flash-container if one is present
 *
 * Falls back to page top if the anchor can't be resolved. Never throws
 * on missing DOM — logs a warning and stays inert.
 */
export default class InlineFlashTransport extends FeedbackTransport {
  static kind = ChannelKind.INLINE_FLASH;

  constructor(options = {}) {
    super();
    this.logger = new BrowserLogger("InlineFlashTransport");
    this.selector = options.selector || null;
    this.containerClass = options.containerClass || "flash-container";
    this.anchorResolver = options.anchorResolver || null;
    this.selector = options.selector || null;
    this.autoHide = options.autoHide !== false;
    this.dismissible = options.dismissible !== false;
    this.showIcon = options.showIcon !== false;
    this.showProgress = options.showProgress !== false;
    this.pauseOnHover = options.pauseOnHover !== false;
    this.defaultPlacement = options.defaultPlacement || PlacementStrategy.BEFORE_FORM;
    this.durations = {
      success: 5000,
      error: 0,
      warning: 5000,
      info: 4000,
      ...(options.durations || {})
    };

    this.container = null;
    this.flashMessage = null;
  }

  /**
   * Resolve the container once, lazily. Called by every _show() if the
   * container has been detached (SPA-ish partial re-renders).
   */
  _ensureContainer(placement) {
    if (this.container?.isConnected && this.flashMessage) {
      return true;
    }

    const container = this._resolveContainer(placement);
    if (!container) {
      this.logger.warn(`No container could be resolved for placement: ${placement}`);
      return false;
    }

    this.container = container;
    if (this.flashMessage) this.flashMessage.destroy();
    this.flashMessage = new FlashMessage({
      container,
      dismissible: this.dismissible,
      showIcon: this.showIcon,
      showProgress: this.showProgress,
      pauseOnHover: this.pauseOnHover
    });
    return true;
  }

  _resolveContainer(placement) {
    // ADOPT: reuse any existing container on the page.
    if (placement === PlacementStrategy.ADOPT) {
      const existing = document.querySelector(`.${this.containerClass}`);
      if (existing) return existing;
    }

    // Anchor-based placements.
    const anchor = this._resolveAnchor(placement);
    if (!anchor?.parentElement) {
      return this._fallbackContainer();
    }

    // Look for a sibling container at the anchor's level.
    const parent = anchor.parentElement;
    let container = parent.querySelector(`:scope > .${this.containerClass.split(" ").join(".")}`);
    if (container) return container;

    // Create and place.
    container = this._buildContainer();
    switch (placement) {
      case PlacementStrategy.BEFORE_TABLE:
      case PlacementStrategy.BEFORE_FORM:
        parent.insertBefore(container, anchor);
        break;
      case PlacementStrategy.PAGE_TOP:
        parent.prepend(container);
        break;
      default:
        parent.insertBefore(container, anchor);
    }
    return container;
  }

  _resolveAnchor(placement) {
    // Anchor resolver takes precedence when provided — lets the caller
    // defer resolution to emit time (e.g., modals whose DOM isn't ready
    // at construction).
    if (typeof this.anchorResolver === "function") {
      const resolved = this.anchorResolver();
      console.debug("[InlineFlashTransport] anchor resolved to:", {
        resolved: resolved?.className,
        isInModal: Boolean(resolved?.closest(".modal-overlay")),
        currentModalActive: this.currentModalRoot?.classList.contains("active")
      });
      if (resolved) return resolved;
    }
    if (this.selector) {
      const el = document.querySelector(this.selector);
      if (el) return el;
    }

    switch (placement) {
      case PlacementStrategy.BEFORE_FORM:
        return document.querySelector('form[data-validate="true"]');
      case PlacementStrategy.BEFORE_TABLE:
        // Prefer a table inside the active form, else the first table.
        return (
          document.querySelector('form[data-validate="true"] table[data-with-flash]') ||
          document.querySelector(
            'form[data-validate="true"] table:not([data-with-flash="false"])'
          ) ||
          document.querySelector("table:not([data-with-flash='false'])")
        );
      case PlacementStrategy.PAGE_TOP:
        return document.querySelector("main") || document.body;
      default:
        return document.body;
    }
  }

  _fallbackContainer() {
    // Page-top fallback. Never throws.
    const existing = document.querySelector(`body > .${this.containerClass}`);
    if (existing) return existing;

    const container = this._buildContainer();
    document.body.prepend(container);
    return container;
  }

  _buildContainer() {
    const el = document.createElement("div");
    el.className = this.containerClass;
    el.setAttribute("aria-live", "polite");
    el.setAttribute("aria-atomic", "true");
    if (this.autoHide) el.style.display = "none";
    return el;
  }

  _show(type, message, options = {}) {
    if (!message) return;
    const placement = options.placement || this.defaultPlacement;
    if (!this._ensureContainer(placement)) return;

    if (this.autoHide && this.container) {
      this.container.style.display = "block";
    }

    this.flashMessage.show({
      type,
      message,
      title: options.title ?? null,
      duration: options.duration ?? this.durations[type] ?? 0,
      dismissible: options.dismissible ?? this.dismissible,
      showProgress: options.showProgress !== undefined ? options.showProgress : this.showProgress,
      clearPrevious: false
    });
  }

  success(message, options) {
    this._show("success", message, options);
  }
  error(message, options) {
    this._show("error", message, options);
  }
  warning(message, options) {
    this._show("warning", message, options);
  }
  info(message, options) {
    this._show("info", message, options);
  }

  clear() {
    if (this.flashMessage) this.flashMessage.clear();
    if (this.autoHide && this.container) {
      this.container.style.display = "none";
    }
  }

  destroy() {
    if (this.flashMessage) {
      this.flashMessage.destroy();
      this.flashMessage = null;
    }
    this.container = null;
  }
}
