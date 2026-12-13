import BrowserLogger from "js/core/utils/BrowserLogger";
import RowFactory from "./RowFactory.js";
import RowValueAccessor from "./RowValueAccessor.js";

export default class DraftRowManager {
  constructor(options = {}) {
    this.logger = new BrowserLogger("DraftRowManager");
    this.form = options.form;
    this.config = options.config ?? {};
    this.manager = options.manager;
    this.formHandler = options.formHandler ?? null; // ← new

    this.rowFactory = new RowFactory({ config: this.config });
    this.valueAccessor = new RowValueAccessor({ fields: this.config.fields });

    this.draftArea = null;
    this.addSlot = null;
    this.nextIndex = 0;
    this.boundHandlers = [];
  }

  init() {
    this.logger.debug("Initializing DraftRowManager");

    this.draftArea = this.form.querySelector(this.config.draftAreaSelector);
    if (!this.draftArea) {
      this.logger.warn("Draft area not found", {
        selector: this.config.draftAreaSelector
      });
      return this;
    }

    this.addSlot = this.draftArea.querySelector(this.config.addSlotSelector);
    if (!this.addSlot) {
      this.logger.warn("Add slot not found", {
        selector: this.config.addSlotSelector
      });
      return this;
    }

    // this.nextIndex = this.draftArea.querySelectorAll(this.config.committedRowSelector).length;

    this.nextIndex = this.computeNextIndex();
    this.logger.debug(
      `Computed nextIndex: ${this.nextIndex} ` + `(existing table + draft rows considered)`
    );

    this.wireAddSlot();
    this.wireExistingRows();

    this.logger.success(`DraftRowManager initialized (nextIndex: ${this.nextIndex})`);

    return this;
  }

  computeNextIndex() {
    const re = /^movements\[(\d+)\]/;
    const indices = new Set();

    this.form
      .querySelectorAll(
        'input[name^="movements["], select[name^="movements["], textarea[name^="movements["]'
      )
      .forEach((el) => {
        const m = el.name.match(re);
        if (m) indices.add(Number(m[1]));
      });

    return indices.size === 0 ? 0 : Math.max(...indices) + 1;
  }
  validateAddSlot() {
    if (!this.formHandler) {
      // Fallback: basic completeness check
      const values = this.valueAccessor.read(this.addSlot);
      return !!(values.product && values.quantity && values.condition);
    }

    const targets = [
      "movements[add][product_id]",
      "movements[add][quantity]",
      "movements[add][item_condition]"
    ];

    return this.formHandler.validateAll(targets);
  }

  wireAddSlot() {
    const btn = this.addSlot.querySelector(this.config.commitButtonSelector);
    if (!btn) {
      this.logger.warn("Add button not found", {
        selector: this.config.commitButtonSelector
      });
      return;
    }

    if (!btn.dataset.bound) {
      const handler = (e) => {
        e.preventDefault();
        this.logger.debug("Add button clicked");
        this.commitAddSlot();
      };
      btn.addEventListener("click", handler);
      btn.dataset.bound = "true";
      this.boundHandlers.push({ el: btn, event: "click", handler });
    }

    if (!this.addSlot.dataset.inputBound) {
      const clearHandler = () => {
        this.addSlot.classList.remove("is-invalid");
      };
      this.addSlot.addEventListener("input", clearHandler);
      this.addSlot.dataset.inputBound = "true";
      this.boundHandlers.push({
        el: this.addSlot,
        event: "input",
        handler: clearHandler
      });
    }

    this.logger.debug("Add slot wired");
  }

  wireExistingRows() {
    const rows = this.draftArea.querySelectorAll(this.config.committedRowSelector);
    this.logger.debug(`Wiring ${rows.length} existing committed rows`);
    rows.forEach((row) => this.wireRow(row));
  }

  wireRow(row) {
    const btn = row.querySelector(this.config.removeButtonSelector);
    if (!btn || btn.dataset.bound) return;

    const handler = (e) => {
      e.preventDefault();
      this.removeRow(row);
    };
    btn.addEventListener("click", handler);
    btn.dataset.bound = "true";
    this.boundHandlers.push({ el: btn, event: "click", handler });
  }

  commitAddSlot() {
    if (!this.addSlot) return null;

    const values = this.valueAccessor.read(this.addSlot);
    this.logger.debug("Commit requested", { values: JSON.stringify(values) });

    const isEmpty = !values.product && !values.quantity && !values.condition;
    if (isEmpty) return null;

    if (!this.validateAddSlot()) {
      this.addSlot.classList.add("is-invalid");
      return null;
    }

    const template = this.form.querySelector(this.config.committedRowTemplateSelector);
    if (!template) {
      this.logger.error("Committed row template not found");
      return null;
    }

    // ← THE KEY CHANGE
    const index = this.computeNextIndex();
    this.nextIndex = index + 1; // keep the cached value meaningful for logging / asserts
    this.logger.debug(`Committing to index ${index}`);

    const row = this.rowFactory.create(template, index);
    this.valueAccessor.write(row, values);
    this.draftArea.appendChild(row);
    this.wireRow(row);

    this.valueAccessor.clear(this.addSlot);
    this.addSlot.classList.remove("is-invalid");

    const trigger = this.addSlot.querySelector(this.config.fields.product.triggerSelector);
    trigger?.focus();

    this.logger.success(`Row committed at index ${index}`, { row });

    return row;
  }

  removeRow(row) {
    const values = this.valueAccessor.read(row);
    const hasData = Object.values(values).some((v) => v !== "" && v != null);

    if (hasData && this.config.confirmRemove && !confirm(this.config.confirmRemove)) {
      this.logger.debug("Remove cancelled by user");
      return;
    }

    const index = row.getAttribute(this.config.indexAttribute) ?? "?";
    row.remove();
    this.nextIndex = this.computeNextIndex(); // reflect reality in the cached value
    this.logger.debug(`Row removed at index ${index}; nextIndex now ${this.nextIndex}`);
  }
  destroy() {
    this.logger.debug("Destroying DraftRowManager");
    this.boundHandlers.forEach(({ el, event, handler }) => {
      el?.removeEventListener(event, handler);
    });
    this.boundHandlers = [];
  }
}
