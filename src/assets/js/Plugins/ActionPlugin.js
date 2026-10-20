import BrowserLogger from "js/core/utils/BrowserLogger";

/**
 * Overall ActionPlugin – single source for admin actions feedback (tables, forms, pages)
 * Replaces ActionBarPlugin + ad-hoc Table/Page modal wiring.
 * - Works for any container (form header .title-right, .table, .footer, checkout)
 * - Delegates all toast/419/humanize to ModalFeedbackOrchestrator (single source)
 * - Usable front and back (rename from AdminActionPlugin)
 */
export default class ActionPlugin {
  constructor(form, config, manager) {
    this.form = form; // may be null for table/page plugins (manager provides container)
    this.config = config || {};
    this.manager = manager;
    this.logger = new BrowserLogger("ActionPlugin");
    this.instances = new Map(); // type -> instance (AdminActionBar, TableActionBar, etc.)
  }

  async init() {
    try {
      const modalType = this.config.modalType || this._inferModalType();
      const containerSelector = this.config.containerSelector || this._inferContainerSelector();

      // Resolve feedback orchestrator – prefer manager's, fallback to modal's, fallback to new
      let orchestrator = this.manager.feedbackOrchestrator || null;
      let deletionModal = null;

      // Try to get DeletionModal (or generic modal) for delete actions
      if (typeof this.manager.getDeletionModal === "function") {
        try {
          deletionModal = await this.manager.getDeletionModal();
        } catch (e) {
          this.logger.warn("No DeletionModal available", e);
        }
      } else if (typeof this.manager.getModal === "function") {
        try {
          deletionModal = await this.manager.getModal("deletion");
        } catch (e) {}
      }

      // If manager has no orchestrator but has feedbackChannel, create one
      // The manager's feedback orchestrator (if any) is the source of truth.
      // Managers that own a FeedbackService set this in their constructor.
      // Managers without one simply don't have feedback for plugin-driven flows.
      if (!orchestrator && deletionModal?.feedbackOrchestrator) {
        orchestrator = deletionModal.feedbackOrchestrator;
      }

      // Init AdminActionBar for header forms (category, warehouse) if container found
      const headerContainer = document.querySelector(containerSelector);
      if (headerContainer && headerContainer.querySelector('form[id$="_delete_form"]')) {
        const AdminActionBar = (await import("js/components/AdminHeaderTop/AdminActionBar"))
          .default;
        const bar = new AdminActionBar({
          containerSelector,
          deletionModal: deletionModal,
          onBeforeDelete: (ctx) => this.manager.onBeforeDelete?.(ctx) ?? true,
          onBeforeAdd: (ctx) => this.manager.onBeforeAdd?.(ctx) ?? true,
          ...this.config.actionBarConfig
        }).init();
        this.instances.set("adminBar", bar);
        this.logger.debug(`ActionPlugin: AdminActionBar bound to ${containerSelector}`);
      }

      // For tables: ensure DeletionModal is pre-initialized with tableFlash (TableManager already does)
      // For pages (FooterManager, CheckoutManager): ensure modals are pre-initialized
      // No extra wiring needed – orchestrator will handle flash/humanize for all

      this.logger.debug(`ActionPlugin initialized for ${modalType} @ ${containerSelector}`);
      return this;
    } catch (error) {
      this.logger.error("ActionPlugin initialization failed:", error);
      return this;
    }
  }

  _inferModalType() {
    if (this.manager._entityKey) return this.manager._entityKey;
    if (this.manager.entityConfig?.entityName) return this.manager.entityConfig.entityName;
    return "generic";
  }

  _inferContainerSelector() {
    // Default to header action bar, fallback to table or body
    if (document.querySelector(".title-right")) return ".title-right";
    if (document.querySelector(".table")) return ".table";
    return "body";
  }

  getDataProcessor() {
    return (data, formEl) => data;
  }
  onFormSuccess(_result, _context) {
    // Feedback for form success is already emitted by FeedbackProcessor
    // inside FormHandler. Calling the orchestrator here would double-emit.
  }
  onFormError(_error, _context) {
    // Feedback for form errors is already emitted by FeedbackProcessor.
    // Orchestrator handles non-FormHandler scenarios only (open, clickOpenFail).
  }
  // onFormSuccess(result, context) {
  //   // All success toasts go through orchestrator – humanized, behavior-aware
  //   const modal = this._resolveModalFromContext(context);
  //   if (modal?.feedbackOrchestrator) {
  //     modal.feedbackOrchestrator.handleSuccess({ modal, result });
  //   } else if (this.manager.feedbackOrchestrator) {
  //     this.manager.feedbackOrchestrator.handleSuccess({ modal: this._fakeModal(), result });
  //   }
  // }

  // onFormError(error, context) {
  //   const modal = this._resolveModalFromContext(context);
  //   const result = error?.result || error;
  //   if (modal?.feedbackOrchestrator) {
  //     modal.feedbackOrchestrator.handleError({
  //       scenario: "submit",
  //       modal,
  //       error,
  //       result,
  //       form: context?.form
  //     });
  //   } else if (this.manager.feedbackOrchestrator) {
  //     this.manager.feedbackOrchestrator.handleError({
  //       scenario: "submit",
  //       modal: this._fakeModal(),
  //       error,
  //       result,
  //       form: context?.form
  //     });
  //   }
  // }

  _resolveModalFromContext(context) {
    // Try to find modal instance that matches the form
    if (context?.form) {
      const formId = context.form.getAttribute("id") || context.form.getAttribute("name");
      // Check if any modal's formId matches
      if (this.manager.formHandler?.form?.getAttribute("id") === formId) {
        return this.manager;
      }
    }
    return this.manager;
  }

  _fakeModal() {
    return {
      modalType: this._inferModalType(),
      currentModal: document.querySelector(".modal-overlay.active") || null,
      feedbackOrchestrator: this.manager.feedbackOrchestrator
    };
  }

  getInstance(type = "adminBar") {
    return this.instances.get(type) || null;
  }

  destroy() {
    for (const [key, inst] of this.instances) {
      inst?.destroy?.();
    }
    this.instances.clear();
  }
}
