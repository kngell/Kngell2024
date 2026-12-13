import BaseHandler from "js/core/handlers/BaseHandler";
import CsrfHandler from "js/core/handlers/CsrfHandler";
import { FormTokenSource } from "js/core/csrf/TokenSource";

jest.mock("js/core/handlers/CsrfHandler");

function makeForm(token = "old") {
  const form = document.createElement("form");
  form.innerHTML = `<input type="hidden" name="csrfToken" value="${token}">`;
  document.body.appendChild(form);
  return form;
}

describe("BaseHandler CSRF retry", () => {
  let handler, form;

  beforeEach(() => {
    document.body.innerHTML = "";
    jest.clearAllMocks();
    handler = new BaseHandler({ processors: { enabled: false } });
    form = makeForm();
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValue(false);
  });

  test("retries via context.retryRequest when retryable:true", async () => {
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true);
    CsrfHandler.prototype.refreshToken.mockResolvedValue({ ok: true, token: "fresh" });

    const retryRequest = jest.fn().mockResolvedValue({ isSuccess: true });

    const result = await handler.processResponse(
      { status: 419, reason: "token_mismatch", retryable: true },
      { form, retryRequest }
    );

    expect(retryRequest).toHaveBeenCalledWith(1);
    expect(result.isSuccess).toBe(true);
  });

  test("does not retry when retryable:false", async () => {
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true);
    const retryRequest = jest.fn();

    await handler.processResponse(
      { status: 419, error: "Security check failed.", reason: "origin_mismatch", retryable: false },
      { form, retryRequest }
    );

    expect(retryRequest).not.toHaveBeenCalled();
    expect(CsrfHandler.prototype.refreshToken).not.toHaveBeenCalled();
  });

  test("respects MAX_RETRIES", async () => {
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true);
    const retryRequest = jest.fn();

    await handler.processResponse(
      { status: 419, reason: "token_mismatch", retryable: true },
      { form, retryRequest, retryCount: BaseHandler.MAX_RETRIES }
    );

    expect(retryRequest).not.toHaveBeenCalled();
  });

  test("falls through to processors when refresh fails", async () => {
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true);
    CsrfHandler.prototype.refreshToken.mockResolvedValue({
      ok: false,
      reason: "session_expired",
      message: "Please log in again."
    });
    const retryRequest = jest.fn();

    const result = await handler.processResponse(
      { status: 419, error: "Security token mismatch.", reason: "token_mismatch", retryable: true },
      { form, retryRequest }
    );

    expect(retryRequest).not.toHaveBeenCalled();
    expect(result.isSuccess).toBe(false);
  });
});
