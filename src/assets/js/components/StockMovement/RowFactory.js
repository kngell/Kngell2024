import BrowserLogger from "js/core/utils/BrowserLogger";

export default class RowFactory {
  constructor(options = {}) {
    this.logger = new BrowserLogger("RowFactory");
    this.config = {
      indexPlaceholder: "__INDEX__",
      indexAttribute: "data-movement-index",
      ...options.config
    };
  }

  create(template, index) {
    if (!template || !template.content) {
      this.logger.error("Template is required and must be a <template> element", { template });
      throw new Error("RowFactory: template is required and must be a <template> element.");
    }

    const fragment = template.content.cloneNode(true);
    const wrapper = document.createElement("div");
    wrapper.appendChild(fragment);

    const row = wrapper.firstElementChild;
    if (!row) {
      this.logger.error("Template must produce a single root element", { template });
      throw new Error("RowFactory: template must produce a single root element.");
    }

    this.applyIndex(row, index);
    this.applyIndexAttribute(row, index);

    this.logger.debug(`Row created at index ${index}`, { row });

    return row;
  }

  applyIndex(row, index) {
    const stringIndex = String(index);
    const regex = new RegExp(this.config.indexPlaceholder, "g");

    let renamedCount = 0;

    const attrs = ["name", "id", "aria-labelledby", "aria-describedby", "for", "data-field-name"];

    row.querySelectorAll(attrs.map((a) => `[${a}]`).join(", ")).forEach((el) => {
      attrs.forEach((attr) => {
        if (el.hasAttribute(attr)) {
          const oldVal = el.getAttribute(attr);
          const newVal = oldVal.replace(regex, stringIndex);
          if (oldVal !== newVal) {
            el.setAttribute(attr, newVal);
            renamedCount++;
          }
        }
      });
    });

    this.logger.debug(`Reindexed ${renamedCount} attributes to index ${index}`);
  }

  applyIndexAttribute(row, index) {
    row.setAttribute(this.config.indexAttribute, String(index));
  }
}
