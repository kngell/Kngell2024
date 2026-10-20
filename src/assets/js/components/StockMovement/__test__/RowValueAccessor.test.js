/**
 * @jest-environment jsdom
 */

import RowValueAccessor from "../RowValueAccessor.js";

describe("RowValueAccessor", () => {
  // ─── Fixtures ─────────────────────────────────────────

  const fields = {
    product: {
      hiddenName: "product_id",
      displaySelector: "[data-product-trigger] .text",
      triggerSelector: "[data-product-trigger]",
      displayAttribute: "data-has-value",
      placeholderText: "Search by name or SKU..."
    },
    quantity: { hiddenName: "quantity" },
    condition: { hiddenName: "item_condition" },
    variant: { hiddenName: "variant_id" }
  };

  function createRow(index = 0) {
    const row = document.createElement("div");
    row.className = "movement-draft-row";
    row.innerHTML = `
            <button type="button"
                    data-product-trigger
                    data-has-value="false">
                <span class="text placeholder">Search by name or SKU...</span>
            </button>
            <input type="hidden" name="movements[${index}][product_id]" value="">
            <input type="hidden" name="movements[${index}][variant_id]" value="">
            <input type="number" name="movements[${index}][quantity]" value="">
            <select name="movements[${index}][item_condition]">
                <option value=""></option>
                <option value="new">New</option>
                <option value="refurbished">Refurbished</option>
            </select>
        `;
    return row;
  }

  let accessor;

  beforeEach(() => {
    accessor = new RowValueAccessor({ fields });
    document.body.innerHTML = "";
  });

  // ─── read() ───────────────────────────────────────────

  describe("read()", () => {
    it("returns empty strings for a blank row", () => {
      const row = createRow();
      const values = accessor.read(row);

      expect(values.product).toBe("");
      expect(values.quantity).toBe("");
      expect(values.condition).toBe("");
      expect(values.variant).toBe("");
    });

    it("reads hidden input values", () => {
      const row = createRow();
      row.querySelector('[name="movements[0][product_id]"]').value = "hash:abc";
      row.querySelector('[name="movements[0][quantity]"]').value = "50";
      row.querySelector('[name="movements[0][item_condition]"]').value = "new";

      const values = accessor.read(row);

      expect(values.product).toBe("hash:abc");
      expect(values.quantity).toBe("50");
      expect(values.condition).toBe("new");
    });

    it("reads the display label via displaySelector", () => {
      const row = createRow();
      row.querySelector("[data-product-trigger] .text").textContent = "iPhone 14";

      const values = accessor.read(row);

      expect(values.product_label).toBe("iPhone 14");
    });

    it("returns empty label if display element is missing", () => {
      const row = createRow();
      row.querySelector("[data-product-trigger]").remove();

      const values = accessor.read(row);

      expect(values.product_label).toBe("");
    });

    it("handles a missing hidden input gracefully", () => {
      const row = createRow();
      row.querySelector('[name="movements[0][product_id]"]').remove();

      const values = accessor.read(row);

      expect(values.product).toBe("");
    });
  });

  // ─── write() ──────────────────────────────────────────

  describe("write()", () => {
    it("writes hidden input values", () => {
      const row = createRow();

      accessor.write(row, {
        product: "hash:xyz",
        quantity: "25",
        condition: "new"
      });

      expect(row.querySelector('[name="movements[0][product_id]"]').value).toBe("hash:xyz");
      expect(row.querySelector('[name="movements[0][quantity]"]').value).toBe("25");
      expect(row.querySelector('[name="movements[0][item_condition]"]').value).toBe("new");
    });

    it("writes the display label when provided", () => {
      const row = createRow();

      accessor.write(row, {
        product: "hash:xyz",
        product_label: "iPhone 14"
      });

      const display = row.querySelector("[data-product-trigger] .text");
      expect(display.textContent).toBe("iPhone 14");
      expect(display.classList.contains("placeholder")).toBe(false);
    });

    it("sets the trigger attribute and class when a value is present", () => {
      const row = createRow();

      accessor.write(row, { product: "hash:xyz" });

      const trigger = row.querySelector("[data-product-trigger]");
      expect(trigger.getAttribute("data-has-value")).toBe("true");
      expect(trigger.classList.contains("has-value")).toBe(true);
    });

    it("does not set the trigger when the value is empty", () => {
      const row = createRow();

      accessor.write(row, { product: "" });

      const trigger = row.querySelector("[data-product-trigger]");
      expect(trigger.getAttribute("data-has-value")).toBe("false");
    });

    it("handles empty values for missing keys", () => {
      const row = createRow();

      accessor.write(row, {});

      expect(row.querySelector('[name="movements[0][product_id]"]').value).toBe("");
    });
  });

  // ─── clear() ──────────────────────────────────────────

  describe("clear()", () => {
    it("empties hidden inputs", () => {
      const row = createRow();
      row.querySelector('[name="movements[0][product_id]"]').value = "hash:xyz";
      row.querySelector('[name="movements[0][quantity]"]').value = "50";

      accessor.clear(row);

      expect(row.querySelector('[name="movements[0][product_id]"]').value).toBe("");
      expect(row.querySelector('[name="movements[0][quantity]"]').value).toBe("");
    });

    it("restores the placeholder text", () => {
      const row = createRow();
      row.querySelector("[data-product-trigger] .text").textContent = "iPhone 14";
      row.querySelector("[data-product-trigger] .text").classList.remove("placeholder");

      accessor.clear(row);

      const display = row.querySelector("[data-product-trigger] .text");
      expect(display.textContent).toBe("Search by name or SKU...");
      expect(display.classList.contains("placeholder")).toBe(true);
    });

    it("resets the trigger attribute and class", () => {
      const row = createRow();
      const trigger = row.querySelector("[data-product-trigger]");
      trigger.setAttribute("data-has-value", "true");
      trigger.classList.add("has-value");

      accessor.clear(row);

      expect(trigger.getAttribute("data-has-value")).toBe("false");
      expect(trigger.classList.contains("has-value")).toBe(false);
    });
  });

  // ─── Custom config ────────────────────────────────────

  describe("custom config", () => {
    it("honors a custom displayAttribute", () => {
      const customAccessor = new RowValueAccessor({
        fields: {
          product: {
            hiddenName: "product_id",
            triggerSelector: "[data-product-trigger]",
            displayAttribute: "data-custom-flag"
          }
        }
      });

      const row = createRow();

      customAccessor.write(row, { product: "hash:xyz" });

      const trigger = row.querySelector("[data-product-trigger]");
      expect(trigger.getAttribute("data-custom-flag")).toBe("true");
    });

    it("handles empty fields config", () => {
      const emptyAccessor = new RowValueAccessor({ fields: {} });
      const row = createRow();

      expect(emptyAccessor.read(row)).toEqual({});
      expect(() => emptyAccessor.write(row, {})).not.toThrow();
      expect(() => emptyAccessor.clear(row)).not.toThrow();
    });
  });
});
