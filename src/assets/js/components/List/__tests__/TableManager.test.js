import TableManager from "js/components/List/TableManager";
import FeedbackService from "js/core/feedback/FeedbackService";
import ContentHandler from "js/core/handlers/ContentHandler";
import { getModalRegistry } from "js/components/Modals/ModalRegistry";

jest.mock("js/core/handlers/ContentHandler");
jest.mock("js/components/Modals/ModalRegistry");
jest.mock("js/core/feedback/FeedbackService");

// Silence BrowserLogger during tests — otherwise every manager construction
// dumps 10+ lines to the console. Tests should be silent by default.
jest.mock("js/core/utils/BrowserLogger", () => {
  return jest.fn().mockImplementation(() => ({
    debug: jest.fn(),
    info: jest.fn(),
    warn: jest.fn(),
    error: jest.fn(),
    success: jest.fn(),
    trace: jest.fn()
  }));
});

// ─── Fixtures ──────────────────────────────────────────────────────

function makeTable(rows = []) {
  const table = document.createElement("table");
  table.className = "table";
  table.dataset.tableType = "stock_movement";
  table.dataset.entityName = "stock_movement";
  table.dataset.entityDisplayName = "Stock Movement";
  table.dataset.entityNamePlural = "stock_movements";

  const thead = document.createElement("thead");
  thead.innerHTML = "<tr><th>A</th><th>B</th><th>C</th></tr>";
  table.appendChild(thead);

  const tbody = document.createElement("tbody");
  tbody.className = "table__body";
  rows.forEach((id, i) => {
    const tr = document.createElement("tr");
    tr.className = "table__body--row";
    tr.setAttribute("data-stock_movement-id", id);
    tr.innerHTML = `
      <td><input type="checkbox" name="stock_movements[]" value="${id}"></td>
      <td>row ${i}</td>
      <td><button class="modal-open-btn" data-action="confirm-delete" data-entity-id="${id}"></button></td>
    `;
    tbody.appendChild(tr);
  });
  table.appendChild(tbody);
  document.body.appendChild(table);
  return table;
}

function makeConfig(overrides = {}) {
  return {
    tableType: "stock_movement",
    entityName: "stock_movement",
    entityDisplayName: "Stock Movement",
    entityNamePlural: "stock_movements",
    ...overrides
  };
}

function makeFeedbackServiceMock() {
  return {
    reconcile: jest.fn().mockReturnValue({ transports: [], payload: null }),
    execute: jest.fn(),
    registry: { destroy: jest.fn() }
  };
}

// ─── Suite ─────────────────────────────────────────────────────────

describe("TableManager", () => {
  let table;
  let manager;
  let feedbackService;
  let modalInstance;

  beforeEach(() => {
    document.body.innerHTML = "";
    jest.clearAllMocks();

    // FeedbackService mock — injected into TableManager so this mock,
    // not a self-constructed instance, is what _handleDeletionError uses.
    feedbackService = makeFeedbackServiceMock();
    FeedbackService.mockImplementation(() => feedbackService);

    // ContentHandler mock — initialize() resolves so _contentReady settles.
    ContentHandler.mockImplementation(() => ({
      initialize: jest.fn().mockResolvedValue(undefined),
      get: jest.fn(),
      post: jest.fn(),
      destroy: jest.fn()
    }));

    // ModalRegistry mock — returns a shared modal stub.
    modalInstance = {
      init: jest.fn(),
      openModal: jest.fn().mockResolvedValue(undefined),
      destroy: jest.fn()
    };
    getModalRegistry.mockReturnValue({
      getModal: jest.fn().mockResolvedValue(modalInstance)
    });

    table = makeTable(["hash:1", "hash:2"]);
    manager = new TableManager(makeConfig(), {
      tableElement: table,
      feedbackService // ← the fix
    });
  });

  afterEach(() => {
    manager?.destroy?.();
  });

  // ─── Initialization ────────────────────────────────────────────

  describe("initialization", () => {
    test("registers modal:delete and modal:delete-error listeners", () => {
      const addSpy = jest.spyOn(document, "addEventListener");
      const m = new TableManager(makeConfig(), {
        tableElement: makeTable(),
        feedbackService
      });
      expect(addSpy).toHaveBeenCalledWith("modal:delete", expect.any(Function));
      expect(addSpy).toHaveBeenCalledWith("modal:delete-error", expect.any(Function));
      m.destroy();
    });

    test("initialize()s the ContentHandler on construction", () => {
      const instance = ContentHandler.mock.results[ContentHandler.mock.results.length - 1].value;
      expect(instance.initialize).toHaveBeenCalled();
    });

    test("injected feedbackService wins over self-construction", () => {
      const m = new TableManager(makeConfig(), {
        tableElement: makeTable(),
        feedbackService
      });
      expect(m.feedbackService).toBe(feedbackService);
      m.destroy();
    });

    test("pre-initializes DeletionModal via ModalRegistry", async () => {
      // Modal pre-init happens in the constructor's microtask chain.
      await Promise.resolve();
      await Promise.resolve();
      expect(modalInstance.init).toHaveBeenCalled();
    });
  });

  // ─── _handleEntityDeleted ──────────────────────────────────────

  describe("_handleEntityDeleted", () => {
    test("calls removeRowFromDOM on the row manager for known entities", () => {
      const spy = jest.spyOn(manager.rowManager, "removeRowFromDOM");
      document.dispatchEvent(
        new CustomEvent("modal:delete", {
          detail: { entityId: "hash:1", result: { success: true } }
        })
      );
      expect(spy).toHaveBeenCalledWith("hash:1");
    });

    test("ignores events for unknown entity IDs", () => {
      const spy = jest.spyOn(manager.rowManager, "removeRowFromDOM");
      document.dispatchEvent(
        new CustomEvent("modal:delete", {
          detail: { entityId: "hash:unknown", result: { success: true } }
        })
      );
      expect(spy).not.toHaveBeenCalled();
    });

    test("delegates pagination bookkeeping to PaginationManager", () => {
      const spy = jest.spyOn(manager.paginationManager, "handleRowRemoved");
      document.dispatchEvent(
        new CustomEvent("modal:delete", {
          detail: { entityId: "hash:1", result: { success: true } }
        })
      );
      expect(spy).toHaveBeenCalled();
    });
  });

  // ─── _handleDeletionError ──────────────────────────────────────

  describe("_handleDeletionError", () => {
    test("delegates humanization to FeedbackService (raw error passed through)", () => {
      document.dispatchEvent(
        new CustomEvent("modal:delete-error", {
          detail: {
            entityId: "hash:1",
            error: { status: 409, message: "FK constraint on stock_movement.fk_product" }
          }
        })
      );

      expect(feedbackService.reconcile).toHaveBeenCalledWith(
        expect.objectContaining({
          success: false,
          operation: "delete",
          status: 409,
          // The raw SQL text must be present — FeedbackService humanizes it.
          // If TableManager re-introduces pre-humanization, this fails.
          error: expect.stringContaining("FK constraint"),
          feedback: expect.objectContaining({
            extra: expect.objectContaining({ entityLabel: "Stock Movement" })
          })
        }),
        { scenario: "delete" }
      );
      expect(feedbackService.execute).toHaveBeenCalledTimes(1);
    });

    test("passes operation:'delete' (lowercase)", () => {
      document.dispatchEvent(
        new CustomEvent("modal:delete-error", {
          detail: { entityId: "hash:1", error: { status: 500 } }
        })
      );
      const [envelope] = feedbackService.reconcile.mock.calls[0];
      expect(envelope.operation).toBe("delete");
    });

    test("passes entityDisplayName as feedback.extra.entityLabel", () => {
      document.dispatchEvent(
        new CustomEvent("modal:delete-error", {
          detail: { entityId: "hash:1", error: { status: 422 } }
        })
      );
      const [envelope] = feedbackService.reconcile.mock.calls[0];
      expect(envelope.feedback.extra.entityLabel).toBe("Stock Movement");
    });

    test("removes the row from the DOM on 404", () => {
      const spy = jest.spyOn(manager.rowManager, "removeRowFromDOM");
      document.dispatchEvent(
        new CustomEvent("modal:delete-error", {
          detail: { entityId: "hash:1", error: { status: 404 } }
        })
      );
      expect(spy).toHaveBeenCalledWith("hash:1");
    });

    test("does not remove row on non-404 statuses", () => {
      const spy = jest.spyOn(manager.rowManager, "removeRowFromDOM");
      document.dispatchEvent(
        new CustomEvent("modal:delete-error", {
          detail: { entityId: "hash:1", error: { status: 500 } }
        })
      );
      expect(spy).not.toHaveBeenCalled();
    });

    test("ignores events for entity IDs not in this table", () => {
      document.dispatchEvent(
        new CustomEvent("modal:delete-error", {
          detail: { entityId: "hash:unknown", error: { status: 500 } }
        })
      );
      expect(feedbackService.reconcile).not.toHaveBeenCalled();
    });

    test("reads status from error.result.status as fallback", () => {
      document.dispatchEvent(
        new CustomEvent("modal:delete-error", {
          detail: { entityId: "hash:1", error: { result: { status: 403 } } }
        })
      );
      const [envelope] = feedbackService.reconcile.mock.calls[0];
      expect(envelope.status).toBe(403);
    });

    test("message fallback order: message → error.message → error.error", () => {
      document.dispatchEvent(
        new CustomEvent("modal:delete-error", {
          detail: {
            entityId: "hash:1",
            message: "explicit message",
            error: { status: 500, message: "error.message" }
          }
        })
      );
      const [envelope] = feedbackService.reconcile.mock.calls[0];
      expect(envelope.error).toBe("explicit message");
    });
  });

  // ─── Pagination ────────────────────────────────────────────────

  describe("_handlePageChange", () => {
    test("delegates to loadTablePage with the event detail", () => {
      const spy = jest.spyOn(manager, "loadTablePage").mockResolvedValue(undefined);
      document.dispatchEvent(
        new CustomEvent("pagination:page-change", {
          detail: { page: 3, perPage: 20 }
        })
      );
      expect(spy).toHaveBeenCalledWith(3, 20);
    });
  });

  // ─── refresh() ─────────────────────────────────────────────────

  describe("refresh", () => {
    test("reloads the current page", () => {
      const spy = jest.spyOn(manager, "loadTablePage").mockResolvedValue(undefined);
      manager.refresh();
      expect(spy).toHaveBeenCalled();
    });
  });

  // ─── destroy() ─────────────────────────────────────────────────

  describe("destroy", () => {
    test("removes document-level listeners", () => {
      const spy = jest.spyOn(document, "removeEventListener");
      manager.destroy();
      expect(spy).toHaveBeenCalledWith("modal:delete", expect.any(Function));
      expect(spy).toHaveBeenCalledWith("modal:delete-error", expect.any(Function));
      expect(spy).toHaveBeenCalledWith("pagination:page-change", expect.any(Function));
    });

    test("destroys ContentHandler, feedbackService.registry, and sub-managers", () => {
      const contentDestroy = jest.spyOn(manager.contentHandler, "destroy");
      const checkboxDestroy = jest.spyOn(manager.checkboxManager, "destroy");
      const rowDestroy = jest.spyOn(manager.rowManager, "destroy");
      const paginationDestroy = jest.spyOn(manager.paginationManager, "destroy");

      manager.destroy();

      expect(contentDestroy).toHaveBeenCalled();
      expect(checkboxDestroy).toHaveBeenCalled();
      expect(rowDestroy).toHaveBeenCalled();
      expect(paginationDestroy).toHaveBeenCalled();
      expect(feedbackService.registry.destroy).toHaveBeenCalled();
    });
  });
});
