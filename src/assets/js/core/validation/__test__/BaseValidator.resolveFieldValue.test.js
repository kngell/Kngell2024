import BaseValidator from "../BaseValidator.js";

/**
 * Minimal concrete subclass — BaseValidator is abstract (validate throws).
 * The tests only exercise resolveFieldValue, so validate is a no-op.
 */
class TestValidator extends BaseValidator {
  validate() {
    return null;
  }
}

function make(formData, fieldPath) {
  return new TestValidator({ fieldPath, classes: [] }, "Test", undefined, null, formData);
}

describe("BaseValidator.resolveFieldValue — flat formData", () => {
  it("returns the flat value when the key exists", () => {
    const v = make({ "movements[add][quantity]": 12 }, "movements[add][product_id]");
    expect(v.resolveFieldValue("movements[add][quantity]")).toBe(12);
  });

  it("returns undefined when the flat key is missing", () => {
    const v = make({ other: "x" }, "movements[add][product_id]");
    expect(v.resolveFieldValue("movements[add][quantity]")).toBeUndefined();
  });
});

describe("BaseValidator.resolveFieldValue — nested formData", () => {
  const formData = {
    movements: {
      add: { product_id: "", quantity: 12, item_condition: "" }
    }
  };

  it("resolves a fully-qualified bracket path against the tree", () => {
    const v = make(formData, "some.other.field");
    expect(v.resolveFieldValue("movements[add][quantity]")).toBe(12);
  });

  it("resolves a fully-qualified dot path against the tree", () => {
    const v = make(formData, "some.other.field");
    expect(v.resolveFieldValue("movements.add.quantity")).toBe(12);
  });

  it("resolves a top-level simple name", () => {
    const v = make({ stock_reference_type: "purchase_order" }, "");
    expect(v.resolveFieldValue("stock_reference_type")).toBe("purchase_order");
  });

  it("resolves a sibling name using the current fieldPath", () => {
    // This is the case RequiredIf relies on:
    //   fieldPath = "movements[add][product_id]"
    //   ruleValue = "quantity|item_condition"
    // quantity must resolve to movements.add.quantity, not a top-level "quantity".
    const v = make(formData, "movements[add][product_id]");
    expect(v.resolveFieldValue("quantity")).toBe(12);
  });

  it("returns undefined for a missing sibling", () => {
    const v = make(formData, "movements[add][product_id]");
    // "variant_id" isn't defined in the fixture
    expect(v.resolveFieldValue("variant_id")).toBeUndefined();
  });

  it("falls back to top-level lookup when the sibling is absent", () => {
    const v = make({ quantity: 99, movements: { add: {} } }, "movements[add][product_id]");
    // Sibling path resolves to undefined; top-level "quantity" is 99.
    // The current implementation prefers top-level on simple names — assert that.
    expect(v.resolveFieldValue("quantity")).toBe(99);
  });
});

describe("BaseValidator.resolveFieldValue — non-object formData", () => {
  it("returns undefined when formData is falsy", () => {
    const v = make(null, "a[b][c]");
    expect(v.resolveFieldValue("a[b][c]")).toBeUndefined();
  });
});
