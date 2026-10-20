// js/components/List/RowListItemManager.js
import BrowserLogger from "js/core/utils/BrowserLogger";
import FieldEditability from "js/components/Fields/FieldEditability.js";

const logger = new BrowserLogger("RowListItemManager");

export default class RowListItemManager {
  constructor(option = {}) {
    this.form = option.form;
    this.config = option.config ?? {};
    this.manager = option.manager;

    this.rowContainer = null;
    this.templateRow = null;
    this.addButton = null;
    this.boundAdd = null;
    this.editability = null;
  }

  init() {
    this.rowContainer = this.form.querySelector(this.config.rowContainerSelector);
    this.templateRow = this.form.querySelector(this.config.templateSelector);
    this.addButton = this.form.querySelector(this.config.addButtonSelector);

    if (!this.rowContainer) {
      logger.warn("Row container not found", {
        selector: this.config.rowContainerSelector
      });
      return this;
    }

    this.editability = new FieldEditability(this.form, this.config.editability ?? {});

    if (this.addButton) {
      this.boundAdd = this._onAdd.bind(this);
      this.addButton.addEventListener("click", this.boundAdd);
    }

    logger.debug("RowListItemManager initialized", {
      rows: this.rowContainer.querySelectorAll(this.config.rowContainerSelector ?? "").length
    });

    return this;
  }

  destroy() {
    this.editability?.destroy();
    if (this.addButton && this.boundAdd) {
      this.addButton.removeEventListener("click", this.boundAdd);
    }
  }

  _onAdd(e) {
    e.preventDefault();
    this.addRow();
  }

  addRow() {
    if (!this.templateRow) {
      logger.warn("No template row found", {
        selector: this.config.templateSelector
      });
      return null;
    }

    const row = this.templateRow.cloneNode(true);
    row.removeAttribute("data-template");
    this.rowContainer.appendChild(row);

    this.editability?.refresh?.(row);

    logger.debug("Added row");
    return row;
  }
}
