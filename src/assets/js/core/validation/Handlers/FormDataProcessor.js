import BrowserLogger from "js/core/utils/logger";
// import VariationProcessor from "./VariationProcessor";

const logger = new BrowserLogger("FormDataProcessor");

export default class FormDataProcessor {
  constructor() {
    // this.variationProcessor = new VariationProcessor();
  }

  /**
   * Process a form into a nested data tree suitable for validation and submission.
   *
   * Output shape rules (recursive):
   *   - A container with at least one numeric first-level key becomes an Array.
   *     Non-numeric siblings (e.g. the draft "add" slot) are dropped.
   *   - A container with no numeric keys remains an object.
   *   - Repeated-scalar fields (name ending in "[]") stay as flat keys; they
   *     are handled by _processMultiValue and are not part of the bracket tree.
   *
   * @param {HTMLFormElement} form
   * @returns {Object} Nested data tree
   */
  processFormData(form) {
    const flat = {};

    this._processFormDataEntries(form, flat);
    this._processOmittedFields(form, flat);

    let tree = this._buildNestedStructures(flat);
    // tree = this.variationProcessor.process(tree);

    console.log("movements subtree:", JSON.stringify(tree.movements, null, 2));

    logger.debug("Form data processed", {
      flatKeyCount: Object.keys(flat).length,
      treeKeys: Object.keys(tree)
    });
    return tree;
  }

  // ─── Step 1: FormData entries (unchanged) ─────────────────────────────
  _processFormDataEntries(form, result) {
    const formData = new FormData(form);

    const keyCounts = {};
    for (const [key] of formData.entries()) {
      keyCounts[key] = (keyCounts[key] || 0) + 1;
    }

    const collected = new Set();

    for (const [key, value] of formData.entries()) {
      if (keyCounts[key] > 1 && !collected.has(key)) {
        collected.add(key);
        const allValues = formData.getAll(key);
        const field = this._findField(form, key);
        result[key] = this._processMultiValue(field, key, allValues, form);
        continue;
      }
      if (collected.has(key)) continue;

      const field = this._findField(form, key);
      result[key] = this._processValue(field, key, value);
    }

    // Captured disabled-placeholder selects are unchanged.
    const selects = form.querySelectorAll("select[name]");
    selects.forEach((select) => {
      if (!(select.name in result)) {
        const selectedOption = select.options?.[select.selectedIndex];
        if (selectedOption && selectedOption.disabled && selectedOption.value === "") {
          result[select.name] = "";
          logger.debug(`Captured omitted select for validation: ${select.name} = ""`);
        } else {
          result[select.name] = select.value || "";
          logger.debug(`Captured omitted select: ${select.name} = "${select.value}"`);
        }
      }
    });
  }

  // ─── Step 2: Omitted fields (unchanged) ───────────────────────────────
  _processOmittedFields(form, result) {
    const checkboxes = form.querySelectorAll('input[type="checkbox"][name]');
    checkboxes.forEach((cb) => {
      if (!(cb.name in result)) {
        result[cb.name] = false;
      }
    });

    const radioNames = new Set();
    form.querySelectorAll('input[type="radio"][name]').forEach((radio) => {
      radioNames.add(radio.name);
    });

    radioNames.forEach((name) => {
      if (!(name in result)) {
        result[name] = null;
      }
    });
  }

  // ─── Value processing (unchanged) ─────────────────────────────────────
  _processValue(field, key, value) {
    if (!field) return value;

    const tag = field.tagName?.toLowerCase();
    const type = (field.type || "").toLowerCase();

    if (tag === "select") {
      const selectedOption = field.options?.[field.selectedIndex];
      if (selectedOption && selectedOption.disabled && selectedOption.value === "") {
        return "";
      }
      return value;
    }

    switch (type) {
      case "checkbox":
        return field.checked;
      case "radio":
        return value;
      case "number":
      case "range":
        return value === "" ? null : Number(value);
      case "file":
        return value;
      default:
        return value;
    }
  }

  _processMultiValue(field, key, values, form) {
    // Checkbox groups and multi-selects both yield arrays of values.
    // This is the correct shape for repeated-scalar fields like:
    //   - attachment_path[]  (multiple files)
    //   - tag[]              (multi-select)
    // These are NOT bracket-keyed containers and are not processed further.
    return values;
  }

  // ─── Field finding (unchanged) ────────────────────────────────────────
  _findField(form, name) {
    try {
      return form.querySelector(`[name="${CSS.escape(name)}"]`);
    } catch (e) {
      return this._findFieldManually(form, name);
    }
  }

  _findFieldManually(form, name) {
    const fields = form.elements;
    for (let i = 0; i < fields.length; i++) {
      if (fields[i].name === name) return fields[i];
    }
    return null;
  }

  _buildNestedStructures(flatData) {
    const tree = {};

    for (const [key, value] of Object.entries(flatData)) {
      if (!this._isBracketKey(key)) {
        tree[key] = value;
        continue;
      }

      const parts = this._parseBracketKey(key);
      if (parts.length === 0) {
        tree[key] = value;
        continue;
      }

      this._assignFlatEntry(tree, parts, value);
    }

    return this._coerceArrays(tree);
  }

  _isBracketKey(key) {
    const match = key.match(/\[([^\]]+)\]/);
    return !!match; // empty brackets ([]) don't match [^\]]+
  }

  _parseBracketKey(key) {
    return key
      .replace(/\]/g, "")
      .split(/[.[]/)
      .filter((part) => part !== "");
  }

  _assignFlatEntry(root, parts, value) {
    let current = root;
    for (let i = 0; i < parts.length - 1; i++) {
      const part = parts[i];
      if (current[part] === undefined) {
        current[part] = {};
      }
      current = current[part];
    }
    current[parts[parts.length - 1]] = value;
  }

  _coerceArrays(node) {
    if (node === null || typeof node !== "object") return node;
    if (Array.isArray(node)) {
      return node.map((child) => this._coerceArrays(child));
    }

    const keys = Object.keys(node);
    const numericKeys = keys.filter((k) => /^\d+$/.test(k));

    if (keys.length > 0 && numericKeys.length === keys.length) {
      // All keys numeric → real array.
      numericKeys.sort((a, b) => parseInt(a, 10) - parseInt(b, 10));
      return numericKeys.map((k) => this._coerceArrays(node[k]));
    }

    // Mixed or no numeric keys → keep as object.
    const out = {};
    for (const k of keys) {
      out[k] = this._coerceArrays(node[k]);
    }
    return out;
  }
}
