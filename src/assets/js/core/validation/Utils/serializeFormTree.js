import BrowserLogger from "js/core/utils/logger";

const logger = new BrowserLogger("serializeFormTree");

/**
 * Serialize a nested form-data tree to application/x-www-form-urlencoded
 * bracket notation.
 *
 * Wire-shape rule for array-shaped containers:
 *
 *   A field declared as list-shaped is emitted as a list — only its
 *   numeric-keyed entries. Non-numeric keys (UI slots like `add`,
 *   `draft`, `_new`, ...) are dropped. This holds even when the
 *   container currently has no numeric keys (e.g. no committed rows
 *   yet); in that case the field contributes nothing to the wire.
 *
 *   Any other object with at least one numeric key is ALSO emitted as a
 *   list, because numeric keys are the wire's own list marker.
 *
 *   Any other object without numeric keys is emitted as a plain map.
 *
 * Examples (with listFields = ["movements"]):
 *
 *   { movements: { 0: {...}, add: {...} } }       → movements[0][...]
 *   { movements: { 0: {...}, 1: {...} } }         → movements[0][...]&movements[1][...]
 *   { movements: { add: {...} } }                 → (nothing)
 *   { movements: {} }                             → (nothing)
 *
 * Scalars and files are emitted verbatim. Fields whose tree key already
 * ends with `[]` are treated as repeated scalars: each element is
 * appended under the same key.
 *
 * @param  {Object}   tree        nested form data
 * @param  {string[]} listFields  field names declared as list-shaped
 * @return {URLSearchParams}
 */
export function flattenToBracketNotation(tree, listFields = []) {
  const params = new URLSearchParams();
  walk(tree, "", params, new Set(listFields));
  return params;
}

function walk(node, prefix, params, listFields) {
  if (node === null || node === undefined) {
    if (prefix) params.append(prefix, "");
    return;
  }

  if (typeof node !== "object" || node instanceof File || node instanceof Blob) {
    if (prefix) params.append(prefix, node);
    return;
  }

  if (Array.isArray(node)) {
    // Repeated-scalar field: key already ends with `[]`.
    if (prefix.endsWith("[]")) {
      node.forEach((value) => walk(value, prefix, params, listFields));
      return;
    }
    node.forEach((value, index) => walk(value, joinKey(prefix, index), params, listFields));
    return;
  }

  const keys = Object.keys(node);
  const numericKeys = keys.filter((k) => /^\d+$/.test(k));

  // Emit as list when either:
  //   - the field is declared list-shaped (regardless of current keys), or
  //   - the container has numeric keys (the wire's own list marker).
  const isListField = listFields.has(prefix);
  const looksLikeList = numericKeys.length > 0;

  if (isListField || looksLikeList) {
    numericKeys
      .sort((a, b) => Number(a) - Number(b))
      .forEach((k) => walk(node[k], joinKey(prefix, k), params, listFields));
    return;
  }

  // Plain map: emit every key.
  keys.forEach((k) => walk(node[k], joinKey(prefix, k), params, listFields));
}

function joinKey(prefix, key) {
  return prefix ? `${prefix}[${key}]` : String(key);
}

/**
 * Build a FormData from a nested tree — for multipart submissions
 * (file uploads). Same wire-shape rules as flattenToBracketNotation.
 *
 * Files are appended as File objects; everything else is stringified.
 *
 * @param  {Object}   tree
 * @param  {string[]} listFields
 * @return {FormData}
 */
export function treeToFormData(tree, listFields = []) {
  const formData = new FormData();
  walkFormData(tree, "", formData, new Set(listFields));
  return formData;
}

function walkFormData(node, prefix, formData, listFields) {
  if (node === null || node === undefined) {
    if (prefix) formData.append(prefix, "");
    return;
  }

  if (node instanceof File || node instanceof Blob) {
    if (prefix) formData.append(prefix, node);
    return;
  }

  if (typeof node !== "object") {
    if (prefix) formData.append(prefix, node);
    return;
  }

  if (Array.isArray(node)) {
    if (prefix.endsWith("[]")) {
      node.forEach((value) => walkFormData(value, prefix, formData, listFields));
      return;
    }
    node.forEach((value, index) =>
      walkFormData(value, joinKey(prefix, index), formData, listFields)
    );
    return;
  }

  const keys = Object.keys(node);
  const numericKeys = keys.filter((k) => /^\d+$/.test(k));

  const isListField = listFields.has(prefix);
  const looksLikeList = numericKeys.length > 0;

  if (isListField || looksLikeList) {
    numericKeys
      .sort((a, b) => Number(a) - Number(b))
      .forEach((k) => walkFormData(node[k], joinKey(prefix, k), formData, listFields));
    return;
  }

  keys.forEach((k) => walkFormData(node[k], joinKey(prefix, k), formData, listFields));
}
