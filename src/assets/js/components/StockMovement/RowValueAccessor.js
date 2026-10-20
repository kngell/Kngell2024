import BrowserLogger from "js/core/utils/BrowserLogger";
export default class RowValueAccessor {
  /**
   * @param {object} options
   * @param {object} options.fields - field config: { key: { hiddenName, ... } }
   */
  constructor(options = {}) {
    this.logger = new BrowserLogger("RowValueAccessor");
    this.fields = options.fields ?? {};
  }

  /**
   *
   * @param {HTMLElement} row
   * @returns {object} flat map of key → value
   */
  read(row) {
    const values = {};
    for (const [key, cfg] of Object.entries(this.fields)) {
      const hidden = this._findHidden(row, cfg.hiddenName);
      values[key] = hidden?.value ?? "";

      if (cfg.displaySelector) {
        const display = row.querySelector(cfg.displaySelector);
        values[`${key}_label`] = display?.textContent ?? "";
      }
    }
    this.logger.debug("Read values", { values });
    return values;
  }

  /**
   *
   * @param {HTMLElement} row
   * @param {object} values - key/value map (plus optional `<key>_label` for display text)
   */
  write(row, values) {
    this.logger.debug("Writing values", { values });
    for (const [key, cfg] of Object.entries(this.fields)) {
      const hidden = this._findHidden(row, cfg.hiddenName);
      this.logger.debug(`write: ${key}`, {
        hiddenName: cfg.hiddenName,
        found: hidden?.tagName ?? "NONE",
        value: values[key]
      });
      if (hidden) {
        hidden.value = values[key] ?? "";
      }

      if (cfg.displaySelector && values[`${key}_label`] !== undefined) {
        const display = row.querySelector(cfg.displaySelector);
        if (display) {
          display.textContent = values[`${key}_label`];
          display.classList.remove("placeholder");
        }
      }

      if (cfg.triggerSelector && values[key]) {
        const trigger = row.querySelector(cfg.triggerSelector);
        if (trigger) {
          trigger.setAttribute(cfg.displayAttribute ?? "data-has-value", "true");
          trigger.classList.add("has-value");
        }
      }
    }
  }

  /**
   *
   * @param {HTMLElement} row
   */
  clear(row) {
    this.logger.debug("Clearing row");
    for (const [key, cfg] of Object.entries(this.fields)) {
      const hidden = this._findHidden(row, cfg.hiddenName);
      if (hidden) {
        hidden.value = "";
      }

      if (cfg.displaySelector) {
        const display = row.querySelector(cfg.displaySelector);
        if (display) {
          display.textContent = cfg.placeholderText ?? "";
          display.classList.add("placeholder");
        }
      }

      if (cfg.triggerSelector) {
        const trigger = row.querySelector(cfg.triggerSelector);
        if (trigger) {
          trigger.setAttribute(cfg.displayAttribute ?? "data-has-value", "false");
          trigger.classList.remove("has-value");
        }
      }
    }
  }

  /**
   * Find the hidden input associated with a field name.
   * Uses a `[name*="[<hiddenName>]"]` selector to match the indexed name.
   */
  _findHidden(row, hiddenName) {
    if (!hiddenName) return null;
    return row.querySelector(`[name*="[${hiddenName}]"]`);
  }
}
