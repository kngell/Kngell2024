import ModalActionHandler from "js/components/Modals/ModalActionHandler";
import AjaxHandler from "js/core/utils/AjaxHandler";
import CsrfHandler from "js/core/handlers/CsrfHandler";
import { ButtonTokenSource } from "js/core/csrf/TokenSource";

jest.mock("js/core/utils/AjaxHandler");
jest.mock("js/core/handlers/CsrfHandler");

describe("ModalActionHandler CSRF retry", () => {
  let handler, button, tokenSource;

  beforeEach(() => {
    document.body.innerHTML = "";
    jest.clearAllMocks();
    button = document.createElement("button");
    button.dataset.csrfToken = "old";
    button.dataset.frmName = "delete_frm_button";
    document.body.appendChild(button);
    tokenSource = new ButtonTokenSource(button);
    handler = new ModalActionHandler();
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValue(false);
  });

  test("retries once when retryable:true and succeeds", async () => {
    AjaxHandler.prototype.post
      .mockResolvedValueOnce({
        status: 419,
        error: "page expired",
        reason: "token_mismatch",
        retryable: true
      })
      .mockResolvedValueOnce({ status: 200, html: "<div>modal</div>" });
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true);
    CsrfHandler.prototype.refreshToken.mockImplementation(async (source) => {
      source.token = "fresh"; // ← the side effect the real method does
      return { ok: true, token: "fresh", reason: null, message: null };
    });

    const result = await handler.post("/confirm", {
      tokenSource,
      buildPayload: () => {
        const fd = new FormData();
        fd.append("csrfToken", tokenSource.token);
        return fd;
      }
    });

    expect(result.isSuccess).toBe(true);
    expect(AjaxHandler.prototype.post).toHaveBeenCalledTimes(2);
    expect(CsrfHandler.prototype.refreshToken).toHaveBeenCalledTimes(1);
    expect(tokenSource.token).toBe("fresh"); // ← now passes

    // Bonus: prove the retry carried the new token
    const secondPayload = AjaxHandler.prototype.post.mock.calls[1][1];
    expect(secondPayload.get("csrfToken")).toBe("fresh");
  });

  test("does not retry when retryable:false", async () => {
    AjaxHandler.prototype.post.mockResolvedValue({
      status: 419,
      error: "Security check failed.",
      reason: "origin_mismatch",
      retryable: false
    });
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true);

    const result = await handler.post("/confirm", { tokenSource });

    expect(result.isSuccess).toBe(false);
    expect(AjaxHandler.prototype.post).toHaveBeenCalledTimes(1);
    expect(CsrfHandler.prototype.refreshToken).not.toHaveBeenCalled();
    expect(result.failureReason).toBe("origin_mismatch");
    expect(result.error).toBe("Security check failed.");
  });

  test("retries when retryable is absent (fail-open)", async () => {
    AjaxHandler.prototype.post
      .mockResolvedValueOnce({ status: 419, error: "page expired" }) // no retryable
      .mockResolvedValueOnce({ status: 200 });
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true).mockReturnValueOnce(false);
    CsrfHandler.prototype.refreshToken.mockResolvedValue({ ok: true, token: "fresh" });

    const result = await handler.post("/confirm", { tokenSource });
    expect(result.isSuccess).toBe(true);
    expect(AjaxHandler.prototype.post).toHaveBeenCalledTimes(2);
  });

  test("gives up after MAX_RETRIES", async () => {
    AjaxHandler.prototype.post.mockResolvedValue({
      status: 419,
      reason: "token_mismatch",
      retryable: true
    });
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValue(true);
    CsrfHandler.prototype.refreshToken.mockResolvedValue({ ok: true, token: "fresh" });

    const result = await handler.post("/confirm", { tokenSource });

    expect(result.isSuccess).toBe(false);
    // MAX_RETRIES=2 → initial + 2 retries = 3 POSTs
    expect(AjaxHandler.prototype.post).toHaveBeenCalledTimes(3);
  });

  test("refresh failure surfaces refresh message, not original", async () => {
    AjaxHandler.prototype.post.mockResolvedValue({
      status: 419,
      error: "page expired",
      reason: "token_mismatch",
      retryable: true
    });
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true);
    CsrfHandler.prototype.refreshToken.mockResolvedValue({
      ok: false,
      reason: "session_expired",
      message: "Please log in again."
    });

    const result = await handler.post("/confirm", { tokenSource });

    expect(result.isSuccess).toBe(false);
    expect(result.failureReason).toBe("session_expired");
    expect(result.error).toBe("Please log in again.");
  });

  test("onCsrfRetry fires with (attempt, reason)", async () => {
    AjaxHandler.prototype.post
      .mockResolvedValueOnce({ status: 419, reason: "token_mismatch", retryable: true })
      .mockResolvedValueOnce({ status: 200 });
    CsrfHandler.prototype.isTokenMismatchError.mockReturnValueOnce(true).mockReturnValueOnce(false);
    CsrfHandler.prototype.refreshToken.mockResolvedValue({ ok: true, token: "fresh" });

    const onCsrfRetry = jest.fn();
    await handler.post("/confirm", { tokenSource, onCsrfRetry });

    expect(onCsrfRetry).toHaveBeenCalledWith(1, "token_mismatch");
  });
});
