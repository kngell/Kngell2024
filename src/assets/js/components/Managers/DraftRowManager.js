import RowFactory from "./RowFactory.js";
import RowValueAccessor from "./RowValueAccessor.js";

export default class DraftRowManager {
  constructor(options = {}) {
    this.form = options.form;
    this.config = options.config ?? {};
    this.manager = options.manager;

    this.rowFactory = new RowFactory({ config: this.config });
    this.valueAccessor = new RowValueAccessor({ fields: this.config.fields });

    this.draftArea = null;
    this.addSlot = null;
    this.nextIndex = 0;
    this.boundHandlers = [];
  }

  init() {
    this.draftArea = this.form.querySelector(this.config.draftAreaSelector);
    if (!this.draftArea) return this;

    this.addSlot = this.draftArea.querySelector(this.config.addSlotSelector);
    this.nextIndex = this.draftArea.querySelectorAll(this.config.committedRowSelector).length;

    this.wireAddSlot();
    this.wireExistingRows();

    return this;
  }

  destroy() {
    this.boundHandlers.forEach(({ el, event, handler }) => {
      el?.removeEventListener(event, handler);
    });
    this.boundHandlers = [];
  }

  // ─── Wiring ─────────────────────────────────────────────

  wireAddSlot() {
    if (!this.addSlot) return;

    const btn = this.addSlot.querySelector(this.config.commitButtonSelector);
    if (btn && !btn.dataset.bound) {
      const handler = (e) => {
        e.preventDefault();
        this.commitAddSlot();
      };
      btn.addEventListener("click", handler);
      btn.dataset.bound = "true";
      this.boundHandlers.push({ el: btn, event: "click", handler });
    }
  }

  wireExistingRows() {
    this.draftArea
      .querySelectorAll(this.config.committedRowSelector)
      .forEach((row) => this.wireRow(row));
  }

  wireRow(row) {
    const btn = row.querySelector(this.config.removeButtonSelector);
    if (btn && !btn.dataset.bound) {
      const handler = (e) => {
        e.preventDefault();
        this.removeRow(row);
      };
      btn.addEventListener("click", handler);
      btn.dataset.bound = "true";
      this.boundHandlers.push({ el: btn, event: "click", handler });
    }
  }

  // ─── Commit / Remove ────────────────────────────────────

  commitAddSlot() {
    if (!this.addSlot) return null;

    const values = this.valueAccessor.read(this.addSlot);

    if (!values.product || !values.quantity || !values.condition) {
      this.highlightIncomplete(this.addSlot, values);
      return null;
    }

    const template = this.form.querySelector(this.config.committedRowTemplateSelector);
    if (!template) return null;

    const index = this.nextIndex++;
    const row = this.rowFactory.create(template, index);

    this.valueAccessor.write(row, values);
    this.addSlot.insertAdjacentElement("beforebegin", row);
    this.wireRow(row);

    this.valueAccessor.clear(this.addSlot);
    this.clearHighlights(this.addSlot);

    const trigger = this.addSlot.querySelector(this.config.fields.product.triggerSelector);
    trigger?.focus();

    return row;
  }

  removeRow(row) {
    const values = this.valueAccessor.read(row);
    const hasData = Object.values(values).some((v) => v !== "" && v != null);

    if (hasData && this.config.confirmRemove && !confirm(this.config.confirmRemove)) {
      return;
    }

    row.remove();
  }

  // ─── UI Feedback ────────────────────────────────────────

  highlightIncomplete(row, values) {
    this.clearHighlights(row);

    if (!values.product) {
      row.querySelector('[data-error-for="product_id"]').textContent = "Product is required.";
    }
    if (!values.quantity) {
      row.querySelector('[data-error-for="quantity"]').textContent = "Quantity is required.";
    }
    if (!values.condition) {
      row.querySelector('[data-error-for="item_condition"]').textContent = "Condition is required.";
    }

    row.classList.add("is-invalid");
  }

  clearHighlights(row) {
    row.classList.remove("is-invalid");
    row.querySelectorAll("[data-error-for]").forEach((el) => {
      el.textContent = "";
    });
  }
}
