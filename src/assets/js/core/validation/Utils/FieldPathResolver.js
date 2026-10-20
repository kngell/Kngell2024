import BrowserLogger from "js/core/utils/logger";

const logger = new BrowserLogger("FieldPathResolver");

/**
 * Parse a field path into segments.
 *
 * Accepts:
 *   - bracket notation: "movements[add][product_id]"   → ["movements", "add", "product_id"]
 *   - dot notation:     "movements.add.product_id"     → ["movements", "add", "product_id"]
 *   - mixed:            "movements[0].attributes[1].name"
 *                                                       → ["movements", "0", "attributes", "1", "name"]
 *   - simple:           "stock_reference_type"         → ["stock_reference_type"]
 *
 * @param {string} path
 * @returns {string[]}
 */
export function parsePath(path) {
  if (typeof path !== "string" || path === "") return [];

  // Bracket form:  a[b][c]  → split on "[" or "]"
  // Dot form:      a.b.c    → split on "."
  // Mixed:         split on any of [ ] .
  return path
    .replace(/\]/g, "")
    .split(/[.[]/)
    .filter((segment) => segment !== "");
}

/**
 * Resolve a field path against a (possibly nested) formData object.
 *
 * Behaviour:
 *   1. If `path` exists as a flat own-property of formData, return it.
 *      (Preserves current flat-key behaviour during the transition.)
 *   2. Otherwise, walk the tree by parsed segments.
 *   3. If any segment is missing, return undefined.
 *
 * @param {object} formData
 * @param {string} path
 * @returns {*}
 */
export function resolveFieldPath(formData, path) {
  if (!formData || typeof formData !== "object") return undefined;
  if (typeof path !== "string" || path === "") return undefined;

  // Fast path: exact flat-key lookup (safe during the flat→nested transition).
  if (Object.prototype.hasOwnProperty.call(formData, path)) {
    return formData[path];
  }

  const segments = parsePath(path);
  if (segments.length === 0) return undefined;

  let current = formData;
  for (const segment of segments) {
    if (current === null || current === undefined) return undefined;
    if (typeof current !== "object") return undefined;
    if (!Object.prototype.hasOwnProperty.call(current, segment)) return undefined;
    current = current[segment];
  }

  return current;
}

/**
 * Return the path of the container for a given field path.
 *
 *   "movements[add][product_id]"    → "movements[add]"
 *   "movements.0.attributes.1.name" → "movements.0.attributes.1"
 *   "stock_reference_type"          → ""
 *
 * The convention (bracket vs dot) of the input is preserved.
 *
 * @param {string} fieldPath
 * @returns {string}
 */
export function getParentPath(fieldPath) {
  if (typeof fieldPath !== "string" || fieldPath === "") return "";

  if (fieldPath.includes("[")) {
    // Bracket form: cut before the last "["
    const lastOpen = fieldPath.lastIndexOf("[");
    if (lastOpen === -1) return "";
    return fieldPath.slice(0, lastOpen);
  }

  if (fieldPath.includes(".")) {
    const lastDot = fieldPath.lastIndexOf(".");
    if (lastDot === -1) return "";
    return fieldPath.slice(0, lastDot);
  }

  // Simple name → no parent
  return "";
}

/**
 * Join a parent path and a child name using the parent's own convention.
 *
 *   ("movements[add]", "quantity")        → "movements[add][quantity]"
 *   ("movements.0.attributes.1", "name")  → "movements.0.attributes.1.name"
 *   ("", "quantity")                      → "quantity"
 *
 * @param {string} parentPath
 * @param {string} childName
 * @returns {string}
 */
export function joinPath(parentPath, childName) {
  if (!childName) return parentPath || "";
  if (!parentPath) return childName;

  if (parentPath.includes("[")) {
    return `${parentPath}[${childName}]`;
  }

  if (parentPath.includes(".")) {
    return `${parentPath}.${childName}`;
  }

  // Parent is a bare name — default to bracket notation for consistency with DOM names
  return `${parentPath}[${childName}]`;
}
