/**
 * TokenSource — adapter over "anything that owns a CSRF token".
 *
 *   - FormTokenSource   wraps a <form>   (input[name="csrfToken"], input[name="frm_name"])
 *   - ButtonTokenSource wraps a <button> (data-csrf-token, data-frm-name)
 *
 * CsrfHandler and all three pipelines depend only on this shape.
 */

export class FormTokenSource {
  constructor(form) {
    if (!form) throw new TypeError("FormTokenSource requires a <form> element");
    this.form = form;
  }
  get name() {
    return this.form.querySelector('input[name="frm_name"]')?.value ?? null;
  }
  get token() {
    return this.form.querySelector('input[name="csrfToken"]')?.value ?? null;
  }
  set token(value) {
    let input = this.form.querySelector('input[name="csrfToken"]');
    if (!input) {
      input = document.createElement("input");
      input.type = "hidden";
      input.name = "csrfToken";
      this.form.prepend(input);
    }
    input.value = value ?? "";
  }
  isConnected() {
    return this.form?.isConnected ?? false;
  }
}

export class ButtonTokenSource {
  constructor(button) {
    if (!button) throw new TypeError("ButtonTokenSource requires an element");
    this.button = button;
  }
  get name() {
    return this.button.dataset.frmName ?? null;
  }
  get token() {
    return this.button.dataset.csrfToken ?? null;
  }
  set token(value) {
    this.button.dataset.csrfToken = value ?? "";
  }
  isConnected() {
    return this.button?.isConnected ?? false;
  }
}

/**
 * Precedence:
 *   1. explicit tokenSource (already a source)
 *   2. a <form> element                → FormTokenSource
 *   3. an element with data-csrf-token → ButtonTokenSource
 */
export function resolveTokenSource(input) {
  if (!input) return null;

  // Duck-type: already a TokenSource
  if (typeof input.isConnected === "function" && "token" in input) {
    return input;
  }

  if (typeof HTMLElement !== "undefined" && input instanceof HTMLElement) {
    if (input.tagName === "FORM") return new FormTokenSource(input);
    if ("csrfToken" in input.dataset) return new ButtonTokenSource(input);
  }

  return null;
}
