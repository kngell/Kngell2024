import { parsePath, resolveFieldPath, getParentPath, joinPath } from "../FieldPathResolver.js";

describe("FieldPathResolver.parsePath", () => {
  it("parses a simple field name", () => {
    expect(parsePath("stock_reference_type")).toEqual(["stock_reference_type"]);
  });

  it("parses a bracket path", () => {
    expect(parsePath("movements[add][product_id]")).toEqual(["movements", "add", "product_id"]);
  });

  it("parses a dot path", () => {
    expect(parsePath("movements.add.product_id")).toEqual(["movements", "add", "product_id"]);
  });

  it("parses a mixed dot/bracket path", () => {
    expect(parsePath("movements[0].attributes[1].name")).toEqual([
      "movements",
      "0",
      "attributes",
      "1",
      "name"
    ]);
  });

  it("returns an empty array for an empty path", () => {
    expect(parsePath("")).toEqual([]);
  });

  it("returns an empty array for a non-string path", () => {
    expect(parsePath(null)).toEqual([]);
    expect(parsePath(undefined)).toEqual([]);
    expect(parsePath(42)).toEqual([]);
  });
});

describe("FieldPathResolver.resolveFieldPath", () => {
  // ── Transitional fast path (flat key lookup) ─────────────

  it("returns the flat value when the key exists as an own property", () => {
    // This is the hybrid formData shape used during the flat→nested
    // transition. The fast path preserves exact current behaviour.
    const formData = { "movements[add][product_id]": "1" };
    expect(resolveFieldPath(formData, "movements[add][product_id]")).toBe("1");
  });

  // ── Nested tree walk ─────────────────────────────────────

  it("walks a nested tree by bracket path", () => {
    const formData = { movements: { add: { product_id: "1" } } };
    expect(resolveFieldPath(formData, "movements[add][product_id]")).toBe("1");
  });

  it("walks a nested tree by dot path", () => {
    const formData = { a: { b: { c: 3 } } };
    expect(resolveFieldPath(formData, "a.b.c")).toBe(3);
  });

  it("walks a nested tree by mixed path", () => {
    const formData = { movements: { 0: { attributes: { 1: { name: "Blue" } } } } };
    expect(resolveFieldPath(formData, "movements[0].attributes[1].name")).toBe("Blue");
  });

  // ── Missing / boundary ───────────────────────────────────

  it("returns undefined when an intermediate segment is missing", () => {
    const formData = { movements: { add: { product_id: "1" } } };
    expect(resolveFieldPath(formData, "movements[0][product_id]")).toBeUndefined();
  });

  it("returns undefined when the leaf is missing", () => {
    const formData = { movements: { add: { product_id: "1" } } };
    expect(resolveFieldPath(formData, "movements[add][quantity]")).toBeUndefined();
  });

  it("returns undefined for a null formData", () => {
    expect(resolveFieldPath(null, "a.b")).toBeUndefined();
  });

  it("returns undefined for an empty path", () => {
    expect(resolveFieldPath({ a: 1 }, "")).toBeUndefined();
  });

  it("returns undefined when traversing into a scalar", () => {
    // Once you reach a primitive, you can't descend further.
    const formData = { a: 1 };
    expect(resolveFieldPath(formData, "a.b")).toBeUndefined();
  });

  // ── Falsy leaf values must be returned, not conflated with "missing" ──

  it("returns falsy leaf values (0, false, empty string) rather than undefined", () => {
    expect(resolveFieldPath({ a: { b: 0 } }, "a.b")).toBe(0);
    expect(resolveFieldPath({ a: { b: false } }, "a.b")).toBe(false);
    expect(resolveFieldPath({ a: { b: "" } }, "a.b")).toBe("");
  });

  it("returns null when the leaf is explicitly null", () => {
    // null is a present value, distinct from "missing".
    expect(resolveFieldPath({ a: { b: null } }, "a.b")).toBeNull();
  });
});

describe("FieldPathResolver.getParentPath", () => {
  it("returns the bracket parent", () => {
    expect(getParentPath("movements[add][product_id]")).toBe("movements[add]");
  });

  it("returns the dot parent", () => {
    expect(getParentPath("movements.0.attributes.1.name")).toBe("movements.0.attributes.1");
  });

  it("returns an empty string for a simple field name", () => {
    expect(getParentPath("stock_reference_type")).toBe("");
  });

  it("returns an empty string for an empty path", () => {
    expect(getParentPath("")).toBe("");
  });

  it("returns an empty string for a non-string path", () => {
    expect(getParentPath(null)).toBe("");
  });
});

describe("FieldPathResolver.joinPath", () => {
  it("joins a bracket parent and a child using bracket notation", () => {
    expect(joinPath("movements[add]", "quantity")).toBe("movements[add][quantity]");
  });

  it("joins a dot parent and a child using dot notation", () => {
    expect(joinPath("movements.0.attributes.1", "name")).toBe("movements.0.attributes.1.name");
  });

  it("returns the child when the parent is empty", () => {
    expect(joinPath("", "quantity")).toBe("quantity");
  });

  it("defaults to bracket notation when the parent is a bare name", () => {
    // DOM field names use bracket notation; the join preserves that.
    expect(joinPath("movements", "quantity")).toBe("movements[quantity]");
  });

  it("returns the parent unchanged when the child is empty", () => {
    expect(joinPath("movements[add]", "")).toBe("movements[add]");
  });
});
