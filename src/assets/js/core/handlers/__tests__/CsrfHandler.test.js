import CsrfHandler from "js/core/handlers/CsrfHandler";
import AjaxHandler from "js/core/utils/AjaxHandler";
import { FormTokenSource, ButtonTokenSource } from "js/core/csrf/TokenSource";

jest.mock("js/core/utils/AjaxHandler");

function makeForm(initialToken = "old", frmName = "test_form") {
  const form = document.createElement("form");
  form.innerHTML = `
    <input type="hidden" name="csrfToken" value="${initialToken}">
    <input type="hidden" name="frm_name" value="${frmName}">
  `;
  document.body.appendChild(form);
  return form;
}

describe("CsrfHandler", () => {
  beforeEach(() => {
    document.body.innerHTML = "";
    jest.clearAllMocks();
  });

  describe("isTokenMismatchError", () => {
    const h = new CsrfHandler();
    test("419 status", () => expect(h.isTokenMismatchError({ status: 419 })).toBe(true));
    test("token_mismatch code", () =>
      expect(h.isTokenMismatchError({ code: "token_mismatch" })).toBe(true));
    test("null", () => expect(h.isTokenMismatchError(null)).toBe(false));
    test("200", () => expect(h.isTokenMismatchError({ status: 200 })).toBe(false));
  });

  describe("refreshToken", () => {
    test("returns { ok: true, token } on success", async () => {
      AjaxHandler.prototype.get.mockResolvedValue({ token: "fresh" });
      const source = new FormTokenSource(makeForm("old", "test_form"));
      const result = await new CsrfHandler().refreshToken(source);
      expect(result).toEqual({ ok: true, token: "fresh", reason: null, message: null });
      expect(source.token).toBe("fresh");
      expect(AjaxHandler.prototype.get).toHaveBeenCalledWith("/csrf-token", {
        frm_name: "test_form"
      });
    });

    test("returns { ok: false, reason } when server says no", async () => {
      AjaxHandler.prototype.get.mockResolvedValue({
        token: null,
        reason: "session_expired",
        message: "Please log in again."
      });
      const source = new FormTokenSource(makeForm());
      const result = await new CsrfHandler().refreshToken(source);
      expect(result).toEqual({
        ok: false,
        token: null,
        reason: "session_expired",
        message: "Please log in again."
      });
      expect(source.token).toBe("old");
    });

    test("returns { ok: false, reason: 'detached' } when source not connected", async () => {
      const source = new ButtonTokenSource(document.createElement("button"));
      const result = await new CsrfHandler().refreshToken(source);
      expect(result).toMatchObject({ ok: false, reason: "detached" });
      expect(AjaxHandler.prototype.get).not.toHaveBeenCalled();
    });

    test("ButtonTokenSource writes data-csrf-token", async () => {
      AjaxHandler.prototype.get.mockResolvedValue({ token: "fresh" });
      const btn = document.createElement("button");
      btn.dataset.csrfToken = "old";
      btn.dataset.frmName = "delete_frm_button";
      document.body.appendChild(btn);
      const result = await new CsrfHandler().refreshToken(new ButtonTokenSource(btn));
      expect(result.ok).toBe(true);
      expect(btn.dataset.csrfToken).toBe("fresh");
    });
  });
});
