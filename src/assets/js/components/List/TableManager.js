import TableCheckboxManager from "./TableCheckboxManager";
import TableRowManager from "./TableRowManager";
import PaginationManager from "./PaginationManager";
import BrowserLogger from "js/core/utils/BrowserLogger";
import AjaxHandler from "js/core/utils/AjaxHandler";
import ContentHandler from "js/core/handlers/ContentHandler";
import { getModalRegistry } from "js/components/Modals/ModalRegistry";
import TransportRegistry from "js/core/feedback/TransportRegistry";
import FeedbackService from "js/core/feedback/FeedbackService";
import InlineFlashTransport from "js/core/feedback/transports/InlineFlashTransport";
import ToastTransport from "js/core/feedback/transports/ToastTransport";
import SilentTransport from "js/core/feedback/transports/SilentTransport";
import { PlacementStrategy } from "js/core/feedback/FeedbackEnums";

const logger = new BrowserLogger("TableManager");

export default class TableManager {
  constructor(entityConfig = {}, options = {}) {
    const effective = {
      tableType: "products",
      entityName: "product",
      entityDisplayName: "Product",
      entityNamePlural: "products",
      ...entityConfig
    };
    // Derive idAttribute / checkboxName from entityName so that any
    // entity other than "product" gets the right attribute name. Do NOT
    // hardcode "data-product-id" here — it silently breaks row lookup
    // for every other entity (stock_movement, category, etc.).
    if (effective.idAttribute == null) {
      effective.idAttribute = `data-${effective.entityName}-id`;
    }
    if (effective.checkboxName == null) {
      effective.checkboxName = `${effective.entityNamePlural}[]`;
    }

    this.entityConfig = {
      ...effective,
      tableSelector:
        entityConfig.tableSelector || `.table[data-table-type="${effective.tableType}"]`,
      bulkDeleteBtn: entityConfig.bulkDeleteBtn || `#bulk-delete-${effective.tableType}`,
      rowSelector: entityConfig.rowSelector || ".table__body--row",
      emptyStateConfig: {
        title: `No ${effective.entityDisplayName.toLowerCase()}s found`,
        message: `Get started by adding your first ${effective.entityDisplayName.toLowerCase()}`,
        actionUrl: `/${effective.tableType}/create`,
        actionText: `Add ${effective.entityDisplayName}`,
        ...(entityConfig.emptyStateConfig || {})
      },
      ...options
    };

    this.tableElement = options.tableElement || null;
    this.ajaxHandler = new AjaxHandler();

    this.feedbackService =
      options.feedbackService ??
      (() => {
        const registry = new TransportRegistry();
        registry
          .register(
            new InlineFlashTransport({
              selector: this.entityConfig.tableSelector,
              containerClass: "flash-container table-flash",
              placement: PlacementStrategy.BEFORE_TABLE,
              durations: {
                success: 5000,
                error: 0,
                warning: 5000,
                info: 4000,
                ...(this.entityConfig.flash?.durations || {})
              }
            })
          )
          .register(new ToastTransport({}))
          .register(new SilentTransport({ logger }));
        return new FeedbackService(this.entityConfig.flash?.policy || {}, null, registry);
      })();

    this.contentHandler = new ContentHandler({
      feedbackService: this.feedbackService,
      processors: { enabled: true, redirect: { enabled: false } },
      ajaxOptions: {
        timeout: 30000,
        headers: {
          "X-Requested-With": "XMLHttpRequest",
          Accept: "application/json"
        }
      },
      onSuccess: (response, context) => {
        logger.debug(`${this.entityConfig.entityName} operation successful`, { response, context });
      },
      onError: (error, context) => {
        logger.error(`${this.entityConfig.entityName} operation failed:`, error);
      }
    });

    this._contentReady = this.contentHandler.initialize().catch((err) => {
      logger.error("ContentHandler failed to initialize:", err);
      return null;
    });

    this.modalRegistry = getModalRegistry();
    this.modalRegistry
      .getModal("deletion", {})
      .then((modal) => {
        if (modal && typeof modal.init === "function") {
          modal.init();
          logger.debug("DeletionModal pre-initialized with tableFlash");
        }
      })
      .catch((error) => {
        logger.warn("Failed to pre-initialize DeletionModal:", error);
      });

    this.checkboxManager = null;
    this.rowManager = null;
    this.deletionModal = null;
    this.paginationManager = null;

    this._boundDeletedHandler = null;
    this._boundErrorHandler = null;
    this._boundPaginationHandler = null;

    this._modalPromises = new Map();

    this.init();
  }

  init() {
    logger.debug(`Initializing ${this.entityConfig.entityName} table manager`);

    const table = this.tableElement || document.querySelector(this.entityConfig.tableSelector);
    if (!table) {
      logger.warn(`${this.entityConfig.entityName} table not found`);
      return;
    }
    this.tableElement = table;

    // 1. Pagination manager with AJAX
    const paginationEl =
      table.parentElement?.querySelector(":scope > .pagination") ||
      table.parentElement?.querySelector(".pagination") ||
      document.querySelector(".pagination");

    this.paginationManager = new PaginationManager({
      container: paginationEl,
      tableSelector: this.entityConfig.tableSelector,
      onPageChange: (page, perPage) => this.loadTablePage(page, perPage)
    });

    // 2. Checkbox + Row managers
    this.checkboxManager = new TableCheckboxManager({
      tableElement: table,
      tableSelector: this.entityConfig.tableSelector,
      selectAllSelector: "#select-all-select",
      itemSelector: `input[name="${this.entityConfig.checkboxName}"]`,
      rowSelector: this.entityConfig.rowSelector,
      selectedClass: "row--selected",
      itemValueAttribute: this.entityConfig.idAttribute,
      entityName: this.entityConfig.entityNamePlural,
      onSelectionChange: (selected) => this.updateBulkButton(selected)
    });

    this.rowManager = new TableRowManager({
      tableElement: table,
      tableSelector: this.entityConfig.tableSelector,
      rowSelector: this.entityConfig.rowSelector,
      itemIdAttribute: this.entityConfig.idAttribute,
      entityName: this.entityConfig.entityName,
      entityDisplayName: this.entityConfig.entityDisplayName,
      emptyStateConfig: this.entityConfig.emptyStateConfig,
      onRowRemoved: (id, remaining) => {
        logger.debug(`${this.entityConfig.entityName} ${id} removed, ${remaining} remaining`);
        this.checkboxManager?.refresh();
      }
    });

    // 4. Subscribe to events
    this._bindDeletionEvents();
    this._bindPaginationEvents();

    this.bindBulkDelete();
    this.ensureRowAttributes();

    // Synchronous empty-state check
    if ((this.rowManager?.countRows() || 0) === 0) {
      this.rowManager?.showEmptyState();
    }

    logger.success(`${this.entityConfig.entityName} table manager initialized`);
  }

  _bindPaginationEvents() {
    this._boundPaginationHandler = (e) => this._handlePageChange(e);
    document.addEventListener("pagination:page-change", this._boundPaginationHandler);
  }

  async loadTablePage(page, perPage) {
    logger.debug(`Loading page ${page} with ${perPage} items`);

    const tbody = this.tableElement?.querySelector("tbody");
    const originalHtml = tbody?.innerHTML;
    if (tbody) {
      tbody.style.opacity = "0.5";
    }

    try {
      const url = new URL(window.location.href);
      url.searchParams.set("page", page);
      url.searchParams.set("per_page", perPage);
      url.searchParams.set("ajax", "1");

      await this._contentReady;

      // ✅ Use ContentHandler for the request
      const response = await this.contentHandler.get(url.toString(), {
        operation: "paginate",
        page: page,
        perPage: perPage
      });

      if (response.success && response.html) {
        if (tbody) {
          tbody.innerHTML = response.html;
          tbody.style.opacity = "1";
        }

        if (response.total !== undefined) {
          this.paginationManager?.updateUI(response.total, page, perPage);
        }

        this.ensureRowAttributes();
        this.checkboxManager?.refresh();
        this._refreshRowDeleteButtons();
      } else {
        logger.error("Failed to load page:", response.error);
        if (tbody) {
          tbody.innerHTML = originalHtml || "";
          tbody.style.opacity = "1";
        }
      }
    } catch (error) {
      logger.error("Failed to load page:", error);
      if (tbody) {
        tbody.innerHTML = originalHtml || "";
        tbody.style.opacity = "1";
      }
    }
  }

  _refreshRowDeleteButtons() {
    const rows = this.tableElement?.querySelectorAll(this.entityConfig.rowSelector) || [];
    rows.forEach((row) => {
      if (!row.hasAttribute(this.entityConfig.idAttribute)) {
        const checkbox = row.querySelector(`input[name="${this.entityConfig.checkboxName}"]`);
        if (checkbox && checkbox.value) {
          row.setAttribute(this.entityConfig.idAttribute, checkbox.value);
        }
      }
    });
  }

  _handlePageChange(event) {
    const { page, perPage } = event.detail;
    this.loadTablePage(page, perPage);
  }

  _bindDeletionEvents() {
    this._boundDeletedHandler = (e) => this._handleEntityDeleted(e);
    this._boundErrorHandler = (e) => this._handleDeletionError(e);

    document.addEventListener("modal:delete", this._boundDeletedHandler);
    document.addEventListener("modal:delete-error", this._boundErrorHandler);

    logger.debug(
      `[${this.entityConfig.entityName}] Deletion event listeners registered for modal:delete`
    );
  }

  _belongsToThisTable(entityId) {
    if (!entityId) return false;
    return !!this.rowManager?.findRow(entityId);
  }

  _handleEntityDeleted(event) {
    const { entityId, result } = event.detail || {};
    if (!this._belongsToThisTable(entityId)) return;

    // ✅ Remove the row from DOM
    this.rowManager?.removeRowFromDOM(entityId);

    const remainingOnPage = this.rowManager?.countRows() || 0;
    this.paginationManager?.handleRowRemoved(remainingOnPage);

    if (remainingOnPage === 0 && this.paginationManager?.totalItems === 1) {
      this.rowManager?.showEmptyState();
    }
  }

  _handleDeletionError(event) {
    const { entityId, error, message } = event.detail || {};
    if (entityId && !this._belongsToThisTable(entityId)) return;

    const status = error?.status ?? error?.result?.status ?? null;

    // FeedbackService humanizes + emits. No pre-humanization here.
    const plan = this.feedbackService.reconcile(
      {
        success: false,
        operation: "delete",
        status,
        error: message || error?.message || error?.error || null,
        feedback: {
          extra: { entityLabel: this.entityConfig.entityDisplayName }
        }
      },
      { scenario: "delete" }
    );
    this.feedbackService.execute(plan);

    if (status === 404 && entityId) {
      this.rowManager?.removeRowFromDOM(entityId);
    }
  }

  ensureRowAttributes() {
    const rows = this.tableElement?.querySelectorAll(this.entityConfig.rowSelector) || [];

    rows.forEach((row) => {
      if (!row.hasAttribute(this.entityConfig.idAttribute)) {
        const checkbox = row.querySelector(`input[name="${this.entityConfig.checkboxName}"]`);
        if (checkbox && checkbox.value) {
          row.setAttribute(this.entityConfig.idAttribute, checkbox.value);
        }
      }
    });
  }
  async bindBulkDelete() {
    const btn = document.querySelector(this.entityConfig.bulkDeleteBtn);
    if (!btn) return;

    btn.addEventListener("click", async () => {
      const selectedItems = this.checkboxManager?.getSelectedItems() || [];
      if (selectedItems.length === 0) return;

      const confirmed = confirm(
        `Delete ${selectedItems.length} ${this.entityConfig.entityDisplayName.toLowerCase()}(s)?`
      );
      if (!confirmed) return;

      for (const itemId of selectedItems) {
        const row = this.tableElement?.querySelector(
          `${this.entityConfig.rowSelector}[${this.entityConfig.idAttribute}="${itemId}"]`
        );
        const deleteBtn = row?.querySelector(
          '.modal-open-btn[data-action="confirm-delete"], .modal-open-btn[data-action="delete-link"], .modal-open-btn[data-action="delete-social"]'
        );
        if (!deleteBtn) continue;

        await this.getDeletionModal().then((m) => m.openModal(deleteBtn));

        await new Promise((resolve) => {
          const cleanup = () => {
            document.removeEventListener("modal:delete", onDone);
            document.removeEventListener("modal:delete-error", onDone);
            document.removeEventListener("modal:closed", onDone);
          };
          const onDone = () => {
            cleanup();
            resolve();
          };
          document.addEventListener("modal:delete", onDone);
          document.addEventListener("modal:delete-error", onDone);
          document.addEventListener("modal:closed", onDone);
        });
      }
    });
  }

  updateBulkButton(selected) {
    const btn = document.querySelector(this.entityConfig.bulkDeleteBtn);
    if (!btn) return;

    const count = selected.length;
    btn.style.display = count > 0 ? "inline-flex" : "none";
    btn.textContent = count > 0 ? `Delete Selected (${count})` : "";
  }

  refresh() {
    this.ensureRowAttributes();
    this.checkboxManager?.refresh();
    this.rowManager?.refresh();
    this.loadTablePage(
      this.paginationManager?.currentPage || 1,
      this.paginationManager?.perPage || 10
    );
  }

  destroy() {
    if (this._boundDeletedHandler) {
      document.removeEventListener("modal:delete", this._boundDeletedHandler);
    }
    if (this._boundErrorHandler) {
      document.removeEventListener("modal:delete-error", this._boundErrorHandler);
    }
    if (this._boundPaginationHandler) {
      document.removeEventListener("pagination:page-change", this._boundPaginationHandler);
    }

    this._boundDeletedHandler = null;
    this._boundErrorHandler = null;
    this._boundPaginationHandler = null;

    // ✅ Destroy ContentHandler
    if (this.contentHandler) {
      this._contentReady = null;
      this.contentHandler.destroy();
      this.contentHandler = null;
    }

    this.checkboxManager?.destroy();
    this.rowManager?.destroy();

    if (this.deletionModal) {
      this.deletionModal.destroy?.();
      this.deletionModal = null;
    }

    this.paginationManager?.destroy();
    this._modalPromises.clear();
    this.tableElement = null;

    this.feedbackService?.registry?.destroy();
    this.feedbackService = null;
  }
}
