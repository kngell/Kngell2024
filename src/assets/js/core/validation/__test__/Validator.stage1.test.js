import Validator from "../Validator.js";

/**
 * Canonical rule shape as emitted by the server after resolveRuleMessage():
 * every rule value is { ruleValue, message }.
 */
const wrappedRules = {
  movements: {
    array: {
      ruleValue: true,
      message: "Add at least one movement before saving."
    },
    items: {
      rules: {
        product_id: {
          display: "Product",
          required_if: {
            ruleValue: "quantity|item_condition",
            message: "%s is required when %s is present."
          }
        },
        quantity: {
          display: "Quantity",
          required_if: {
            ruleValue: "product_id|item_condition",
            message: "%s is required when %s is present."
          },
          numeric: {
            ruleValue: true,
            message: "%s must be a number."
          },
          min_value: {
            ruleValue: 1,
            message: "%s must be at least %s."
          }
        },
        item_condition: {
          display: "Condition",
          required_if: {
            ruleValue: "product_id|quantity",
            message: "%s is required when %s is present."
          },
          in: {
            ruleValue: ["new", "refurbished", "used", "damaged"],
            message: "%s must be one of: %s."
          }
        }
      }
    }
  }
};

const targets = [
  "movements[add][product_id]",
  "movements[add][quantity]",
  "movements[add][item_condition]"
];

const flatFormData = {
  "movements[add][product_id]": "",
  "movements[add][quantity]": 12,
  "movements[add][item_condition]": ""
};

const nestedFormData = {
  movements: { add: { product_id: "", quantity: 12, item_condition: "" } }
};

describe("Validator — formData shape independence", () => {
  it("produces the same result for flat and nested formData (invalid case)", () => {
    const fv = new Validator(wrappedRules);
    fv.formData = flatFormData;
    expect(fv.validateAll(targets)).toBe(false);

    const nv = new Validator(wrappedRules);
    nv.formData = nestedFormData;
    expect(nv.validateAll(targets)).toBe(false);

    expect(Object.keys(fv.getErrors()).sort()).toEqual([
      "movements[add][item_condition]",
      "movements[add][product_id]"
    ]);
    expect(Object.keys(nv.getErrors()).sort()).toEqual(Object.keys(fv.getErrors()).sort());

    for (const key of Object.keys(fv.getErrors())) {
      expect(nv.getErrors()[key].message).toBe(fv.getErrors()[key].message);
    }
  });

  it("produces the same result for flat and nested formData (valid case)", () => {
    const complete = { product_id: "1", quantity: 12, item_condition: "new" };

    const fv = new Validator(wrappedRules);
    fv.formData = {
      "movements[add][product_id]": complete.product_id,
      "movements[add][quantity]": complete.quantity,
      "movements[add][item_condition]": complete.item_condition
    };
    expect(fv.validateAll(targets)).toBe(true);

    const nv = new Validator(wrappedRules);
    nv.formData = { movements: { add: { ...complete } } };
    expect(nv.validateAll(targets)).toBe(true);
  });
});

describe("Validator — rule value wrapper", () => {
  it("reads ruleValue and message from the wrapper", () => {
    const v = new Validator(wrappedRules);
    v.formData = {
      movements: { add: { product_id: "", quantity: 12, item_condition: "" } }
    };
    v.validateAll([
      "movements[add][product_id]",
      "movements[add][quantity]",
      "movements[add][item_condition]"
    ]);

    const errors = v.getErrors();
    // The wrapper message is a template; it is composed with the display
    // name and the failing condition before it becomes the error message.
    expect(errors["movements[add][product_id]"].message).toBe(
      "Product is required when quantity is present."
    );
  });

  it("uses the wrapper's message when the wrapped rule fails", () => {
    const v = new Validator(wrappedRules);
    v.formData = {
      movements: {
        add: { product_id: "", quantity: 12, item_condition: "" }
      }
    };

    const isValid = v.validateAll(["movements"]);
    const errors = v.getErrors();

    expect(isValid).toBe(false);
    expect(errors["movements"]).toBeDefined();
    expect(errors["movements"].message).toBe("Add at least one movement before saving.");
  });

  it("ignores a stray field-level custom_message key", () => {
    // Field-level custom_message is no longer honored. A stray sibling
    // key must not affect the resolved message.
    const rules = {
      reference_number: {
        display: "Reference Number",
        required: { ruleValue: true, message: "%s is required." },
        custom_message: "Please provide a reference." // ← stale, must be ignored
      }
    };

    const v = new Validator(rules);
    v.formData = { reference_number: "" };
    v.validateAll(["reference_number"]);

    expect(v.getErrors()["reference_number"].message).toBe("Reference Number is required.");
  });
});

describe("Validator — targets contract", () => {
  it("only validates the supplied targets — no form-wide leak", () => {
    const rulesWithExtra = {
      ...wrappedRules,
      reference_number: {
        display: "Reference Number",
        required: { ruleValue: true, message: "%s is required." }
      }
    };

    const v = new Validator(rulesWithExtra);
    v.formData = { ...flatFormData, reference_number: "" };
    v.validateAll(targets);

    expect(v.getErrors()["reference_number"]).toBeUndefined();
  });

  it("returns true with no errors when targets is an empty array", () => {
    const v = new Validator(wrappedRules);
    v.formData = flatFormData;
    expect(v.validateAll([])).toBe(true);
    expect(Object.keys(v.getErrors())).toEqual([]);
  });
});
