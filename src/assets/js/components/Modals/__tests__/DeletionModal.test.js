import DeletionModal from "js/components/Modals/Concrete/DeletionModal";
import ModalActionHandler from "js/components/Modals/ModalActionHandler";
import { ButtonTokenSource, FormTokenSource } from "js/core/csrf/TokenSource";

jest.mock("js/components/Modals/ModalActionHandler");

describe("DeletionModal openModal", () => {
  let modal;

  beforeEach(() => {
    document.body.innerHTML = "";
    jest.clearAllMocks();
    modal = new DeletionModal({ autoBindTriggers: false });
    // Prevent HTML rendering from breaking tests
    modal.showModal = jest.fn();
    modal.initializeModalComponents = jest.fn();
    modal._initializeDeletionComponents = jest.fn();
    modal.setLoadingState = jest.fn();
    modal._showError = jest.fn();
  });

  afterEach(() => modal.destroy?.());

  test("button-triggered → ButtonTokenSource", async () => {
    const button = document.createElement("button");
    button.dataset.modalUrl = "/confirm";
    button.dataset.entityId = "67";
    button.dataset.csrfToken = "tok";
    button.dataset.frmName = "delete_frm_button";
    document.body.appendChild(button);

    ModalActionHandler.prototype.post.mockResolvedValue({
      isSuccess: true,
      result: { confirmDeletionModal: "<div class='modal-overlay'></div>" }
    });

    await modal.openModal(button);

    const [url, ctx] = ModalActionHandler.prototype.post.mock.calls[0];
    expect(url).toBe("/confirm");
    expect(ctx.tokenSource).toBeInstanceOf(ButtonTokenSource);
    expect(ctx.operation).toBe("delete-confirm");
    expect(ctx.onCsrfRetry).toBeInstanceOf(Function);
  });

  test("form-triggered → FormTokenSource", async () => {
    const form = document.createElement("form");
    form.setAttribute("action", "/confirm");
    form.innerHTML = `
      <input type="hidden" name="csrfToken" value="tok">
      <input type="hidden" name="frm_name" value="category_delete_form">
      <input type="hidden" name="cat_id" value="123">
      <button type="submit">Delete</button>
    `;
    document.body.appendChild(form);
    const button = form.querySelector("button");

    ModalActionHandler.prototype.post.mockResolvedValue({
      isSuccess: true,
      result: { confirmDeletionModal: "<div class='modal-overlay'></div>" }
    });

    await modal.openModal(button);

    const [url, ctx] = ModalActionHandler.prototype.post.mock.calls[0];
    expect(url).toBe("/confirm");
    expect(ctx.tokenSource).toBeInstanceOf(FormTokenSource);
  });

  test("_openingPhase flips to csrf-retry during retry", async () => {
    const button = document.createElement("button");
    button.dataset.modalUrl = "/confirm";
    button.dataset.entityId = "67";
    button.dataset.csrfToken = "tok";
    document.body.appendChild(button);

    let onRetry;
    ModalActionHandler.prototype.post.mockImplementation((_url, ctx) => {
      onRetry = ctx.onCsrfRetry;
      return Promise.resolve({ isSuccess: true, result: { confirmDeletionModal: "<div></div>" } });
    });

    const p = modal.openModal(button);
    expect(modal._openingPhase).toBe("open");
    onRetry?.();
    expect(modal._openingPhase).toBe("csrf-retry");
    await p;
    expect(modal._openingPhase).toBe(null);
  });

  test("non-retryable failure → orchestrator, no _showError branch on 419", async () => {
    const button = document.createElement("button");
    button.dataset.modalUrl = "/confirm";
    button.dataset.entityId = "67";
    button.dataset.csrfToken = "tok";
    document.body.appendChild(button);

    const handleError = jest.fn();
    modal.feedbackOrchestrator = { handleError };

    ModalActionHandler.prototype.post.mockResolvedValue({
      isSuccess: false,
      status: 419,
      error: "Security check failed.",
      failureReason: "origin_mismatch"
    });

    await modal.openModal(button);

    expect(handleError).toHaveBeenCalledTimes(1);
    expect(handleError.mock.calls[0][0].error.message).toBe("Security check failed.");
    expect(modal._showError).not.toHaveBeenCalled();
  });
});
