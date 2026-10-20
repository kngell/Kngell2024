// js/components/Fields/FieldEditability.js
import BrowserLogger from "js/core/utils/BrowserLogger";

const logger = new BrowserLogger("FieldEditability");

/**
 * Removes the server-rendered disabled state on focus, restores it on blur
 * when the field is empty.
 *
 * Server renders native fields and custom selects the same way:
 *   <div class="input-field is-disabled" tabindex="0">
 *     <input disabled>
 *   </div>
 *   <div class="input-field is-disabled custom-select" tabindex="0">
 *     <button disabled>…</button>
 *     <input type="hidden" …>
 *   </div>
 */
export default class FieldEditability {
  static defaults = {
    wrapperSelector: ".input-field",

    // Controls whose `disabled` attribute the server sets and the helper
    // toggles. This intentionally includes the custom-select trigger button.
    controlSelector:
      'input:not([type="hidden"]), select, textarea, button.input-field__custom-select',

    disabledClass: "is-disabled",
    skipSelector: "[data-editability-skip]"
  };

  constructor(root, descriptor = {}) {
    this.root = root;
    this.config = { ...FieldEditability.defaults, ...descriptor };

    this._onFocusIn = this._onFocusIn.bind(this);
    this._onFocusOut = this._onFocusOut.bind(this);

    this.root.addEventListener("focusin", this._onFocusIn);
    this.root.addEventListener("focusout", this._onFocusOut);

    this._ensureFocusableWrappers();
  }

  destroy() {
    this.root.removeEventListener("focusin", this._onFocusIn);
    this.root.removeEventListener("focusout", this._onFocusOut);
  }

  // ─── Events ───────────────────────────────────────────────────

  _onFocusIn(e) {
    const wrapper = this._wrapper(e.target);
    if (!wrapper) return;

    this._unlock(wrapper);
  }

  _onFocusOut(e) {
    const wrapper = this._wrapper(e.target);
    if (!wrapper) return;

    if (this._hasValue(wrapper)) return;

    this._lock(wrapper);
  }

  // ─── Lock / unlock ────────────────────────────────────────────

  _unlock(wrapper) {
    wrapper.classList.remove(this.config.disabledClass);

    this._controls(wrapper).forEach((el) => {
      el.disabled = false;
    });
    const button = wrapper.querySelector("button.input-field__custom-select");
    if (button && !button.disabled && wrapper === document.activeElement) {
      button.focus({ preventScroll: true });
    }
  }

  _lock(wrapper) {
    wrapper.classList.add(this.config.disabledClass);

    this._controls(wrapper).forEach((el) => {
      el.disabled = true;
    });

    logger.trace("locked", { field: this._describe(wrapper) });
  }

  // ─── Helpers ──────────────────────────────────────────────────

  /**
   * A field "has a value" if:
   *   - it's a custom select whose hidden input is non-empty, OR
   *   - it's a native control with a non-empty value.
   */
  _hasValue(wrapper) {
    // Custom select: the hidden input is the source of truth.
    const hidden = wrapper.querySelector('input[type="hidden"]');
    if (hidden) {
      return String(hidden.value ?? "").trim() !== "";
    }

    const control = this._controls(wrapper)[0];
    if (!control) return false;

    if (control instanceof HTMLSelectElement) {
      return control.value !== "";
    }

    return String(control.value ?? "").trim() !== "";
  }

  _controls(wrapper) {
    return Array.from(wrapper.querySelectorAll(this.config.controlSelector));
  }

  _wrapper(target) {
    if (!(target instanceof Element)) return null;

    const wrapper = target.closest(this.config.wrapperSelector);
    if (!wrapper) return null;
    if (wrapper.matches(this.config.skipSelector)) return null;

    return wrapper;
  }

  /**
   * A disabled wrapper can't receive focus unless it has tabindex >= 0.
   * The server doesn't add tabindex, so we add it here for every disabled
   * wrapper we manage.
   */
  _ensureFocusableWrappers() {
    this.root
      .querySelectorAll(`${this.config.wrapperSelector}.${this.config.disabledClass}`)
      .forEach((wrapper) => {
        if (wrapper.tabIndex < 0) {
          wrapper.tabIndex = 0;
        }
      });
  }

  _describe(wrapper) {
    return wrapper.querySelector("[name]")?.getAttribute("name") || wrapper.className;
  }
}
