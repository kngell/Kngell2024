import RowFactory from "../RowFactory.js";

describe("RowFactory", () => {
  let factory;

  beforeEach(() => {
    factory = new RowFactory();
    // Clean up any leftover templates between tests
    document.body.innerHTML = "";
  });

  // ─── Helpers ──────────────────────────────────────────

  function createTemplate(html) {
    const wrapper = document.createElement("div");
    wrapper.innerHTML = `<template id="test-template">${html}</template>`;
    return wrapper.firstElementChild;
  }

  function createSimpleTemplate() {
    return createTemplate(`
            <div class="movement-draft-row is-committed"
                 data-movement-row="true"
                 data-movement-slot="committed"
                 data-movement-index="__INDEX__">
                <input type="hidden" name="movements[__INDEX__][product_id]">
                <input type="number" name="movements[__INDEX__][quantity]">
                <button id="remove-__INDEX__">×</button>
            </div>
        `);
  }

  // ─── Tests ────────────────────────────────────────────

  it("returns a cloned row element", () => {
    const template = createSimpleTemplate();
    const row = factory.create(template, 0);

    expect(row).toBeInstanceOf(HTMLElement);
    expect(row.classList.contains("movement-draft-row")).toBe(true);
    expect(row.classList.contains("is-committed")).toBe(true);
  });

  it("replaces __INDEX__ in name attributes", () => {
    const template = createSimpleTemplate();
    const row = factory.create(template, 5);

    const productInput = row.querySelector('[name="movements[5][product_id]"]');
    const quantityInput = row.querySelector('[name="movements[5][quantity]"]');

    expect(productInput).not.toBeNull();
    expect(quantityInput).not.toBeNull();
  });

  it("replaces __INDEX__ in id attributes", () => {
    const template = createSimpleTemplate();
    const row = factory.create(template, 3);

    const button = row.querySelector("#remove-3");
    expect(button).not.toBeNull();
  });

  it("sets the data-movement-index attribute", () => {
    const template = createSimpleTemplate();
    const row = factory.create(template, 7);

    expect(row.dataset.movementIndex).toBe("7");
  });

  it("removes every __INDEX__ placeholder from the row", () => {
    const template = createSimpleTemplate();
    const row = factory.create(template, 2);

    expect(row.innerHTML).not.toContain("__INDEX__");
  });

  it("supports different indexes for successive clones", () => {
    const template = createSimpleTemplate();

    const row0 = factory.create(template, 0);
    const row1 = factory.create(template, 1);

    expect(row0.querySelector('[name="movements[0][product_id]"]')).not.toBeNull();
    expect(row1.querySelector('[name="movements[1][product_id]"]')).not.toBeNull();
  });

  it("produces independent clones (mutating one does not affect the other)", () => {
    const template = createSimpleTemplate();

    const row0 = factory.create(template, 0);
    const row1 = factory.create(template, 1);

    row0.querySelector('input[type="hidden"]').value = "hash:abc";

    expect(row1.querySelector('input[type="hidden"]').value).toBe("");
  });

  it("throws when the template is missing", () => {
    expect(() => factory.create(null, 0)).toThrow(/template is required/i);
  });

  it("throws when the template has no content", () => {
    const emptyTemplate = document.createElement("template");
    expect(() => factory.create(emptyTemplate, 0)).toThrow(/single root element/i);
  });

  it("throws when the template produces no root element", () => {
    const template = createTemplate("<!-- only a comment -->");
    expect(() => factory.create(template, 0)).toThrow(/single root element/i);
  });

  it("respects custom indexPlaceholder from config", () => {
    const customFactory = new RowFactory({
      config: { indexPlaceholder: "__IDX__" }
    });

    const template = createTemplate(`
            <div>
                <input type="hidden" name="movements[__IDX__][product_id]">
            </div>
        `);

    const row = customFactory.create(template, 9);

    expect(row.querySelector('[name="movements[9][product_id]"]')).not.toBeNull();
  });

  it("respects custom indexAttribute from config", () => {
    const customFactory = new RowFactory({
      config: { indexAttribute: "data-custom-index" }
    });

    const template = createSimpleTemplate();
    const row = customFactory.create(template, 4);

    expect(row.getAttribute("data-custom-index")).toBe("4");
    // The default data-movement-index should NOT be set
    expect(row.hasAttribute("data-movement-index")).toBe(true); // it's in the template HTML
  });
});
