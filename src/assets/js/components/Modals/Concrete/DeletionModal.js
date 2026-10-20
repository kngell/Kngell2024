import BaseFormModal from "../BaseFormModal";
import RadioOptions from "js/components/Options/RadioOptions";

export default class DeletionModal extends BaseFormModal {
  constructor(options = {}) {
    super("DeletionModal", {
      modalType: "confirmation",
      modalDataAttr: "modal",
      modalIdentifier: "confirm-deletion",
      formId: "confirm-deletion-frm",
      triggerSelector:
        '[data-action="confirm-delete"], [data-action="delete-link"], [data-action="delete-social"]',
      enableRedirectProcessor: false,
      submitButtonSelector: 'button[form="confirm-deletion-frm"]',
      autoBindTriggers: false,
      ...options
    });

    this.radioOptions = null;
    this._isOpening = false;
    this._boundDeletionHandler = null;
    this._triggersBound = false;

    // ✅ Initialize these properties
    this._entityData = null;
    this._entityId = null;
    this._deleteUrl = null;
    this._deleteForm = null;
    this._deleteTrigger = null;
    this._deleteIdField = null;
    this._deleteBlockType = null;

    this.init();
  }

  init() {
    super.init();

    if (!this._triggersBound) {
      this._bindDeletionTriggers();
      this._triggersBound = true;
    }

    return this;
  }

  _bindDeletionTriggers() {
    if (this._boundDeletionHandler) {
      document.removeEventListener("click", this._boundDeletionHandler);
      this._boundDeletionHandler = null;
    }

    this._boundDeletionHandler = this._handleDeletionClick.bind(this);
    document.addEventListener("click", this._boundDeletionHandler);

    this.logger.debug("Deletion triggers bound");
  }

  _handleDeletionClick(event) {
    const trigger = event.target.closest(this.triggerSelector);
    if (!trigger) return;
    if (this._isOpening || this.isRequesting) {
      this.logger.debug("Deletion modal already opening, ignoring click");
      event.preventDefault();
      event.stopPropagation();
      return;
    }

    if (this.currentModal && this.currentModal.contains(trigger)) {
      this.logger.debug("Trigger is inside modal, ignoring");
      return;
    }

    event.preventDefault();
    event.stopPropagation();

    this.openModal(trigger);
  }

  // ─── Backward compatibility ───
  async requestConfirmation(trigger) {
    return this.openModal(trigger);
  }

  // ─── Override: Open Modal with deletion-specific logic ───
  // withForm:true path is untouched (form ancestor). !withForm (embedded table) uses
  // dataset-driven FormData — no virtual <form> DOM, no lifecycle leak.
  async openModal(trigger) {
    if (this._isOpening) {
      this.logger.warn("Deletion modal is already opening");
      return;
    }

    if (!trigger) {
      this.logger.error("No trigger provided");
      this._showError("Unable to open deletion confirmation. Please refresh and try again.");
      return;
    }

    // Determine transport: form-based (list pages) vs button-dataset (embedded table)
    // Embedded table buttons live INSIDE outer <form id="stock-movement-form-id">
    // so trigger.closest('form') would return the outer stock_event-save form → wrong URL.
    // Prioritize dataset path when button carries data-modal-url (withForm:false).
    const hasDatasetUrl = trigger.hasAttribute("data-modal-url") || !!trigger.dataset.modalUrl;
    const form = trigger.closest("form");
    const isFormBased = !hasDatasetUrl && !!form;

    let url = null;
    let entityId = null;
    let formData = null;
    // Keep reference for withForm path; for !withForm keep trigger for label resolution
    let deleteFormRef = isFormBased ? form : null;
    this._deleteTrigger = trigger;

    if (isFormBased) {
      // ── withForm:true — keep original behavior untouched ──
      if (form.getAttribute("id") === this.formId) {
        this.logger.warn("Trigger is inside the confirmation form — skipping");
        return;
      }

      url = form.getAttribute("action");
      if (!url) {
        this.logger.error("Delete form has no action URL");
        this._showError("Unable to process deletion. Please refresh and try again.");
        return;
      }

      this._deleteForm = form;
      this._deleteUrl = url;
      this._entityId = this._extractEntityIdFromForm(form);
      entityId = this._entityId;
      formData = new FormData(form);
    } else {
      // ── !withForm: button with data-* attributes (StockMovementTableConfigFactory) ──
      url = trigger.getAttribute("data-modal-url") || trigger.dataset.modalUrl || null;

      if (!url) {
        this.logger.error("No form and no data-modal-url for delete trigger", trigger);
        this._showError("Unable to find the delete action. Please refresh and try again.");
        return;
      }

      const idField = trigger.getAttribute("data-id-field") || trigger.dataset.idField || "id";
      entityId =
        trigger.getAttribute("data-entity-id") ||
        trigger.dataset.entityId ||
        trigger.dataset.entityId ||
        this._extractEntityIdFromTrigger(trigger);

      if (!entityId) {
        this.logger.error("No entity id on delete trigger", trigger);
        this._showError("Unable to identify the item to delete. Please refresh and try again.");
        return;
      }

      const blockType =
        trigger.getAttribute("data-block-type") || trigger.dataset.blockType || null;
      // support both data-csrf-token and legacy csrfToken attr
      const csrfToken =
        trigger.getAttribute("data-csrf-token") ||
        trigger.getAttribute("csrfToken") ||
        trigger.dataset.csrfToken ||
        null;
      const frmName =
        trigger.getAttribute("data-frm-name") ||
        trigger.getAttribute("frm_name") ||
        trigger.dataset.frmName ||
        null;

      // Store for processFormData / _initializeConfirmCheckbox / processors
      this._deleteForm = null;
      this._deleteUrl = url;
      this._entityId = entityId;
      this._deleteIdField = idField;
      this._deleteBlockType = blockType;

      formData = new FormData();
      formData.append(idField, String(entityId));
      if (blockType) formData.append("block_type", String(blockType));
      if (csrfToken) formData.append("csrfToken", String(csrfToken));
      if (frmName) formData.append("frm_name", String(frmName));
      // Mirror form ref for orchestrator (null is fine — orchestrator handles missing form)
      deleteFormRef = null;
    }

    this._isOpening = true;
    this.isRequesting = true;
    this.setLoadingState(trigger, true);

    // Helper to rebuild FormData for retry (important for !withForm where FormData is not backed by a form)
    const buildRetryFormData = () => {
      if (isFormBased && form) return new FormData(form);
      // dataset path — rebuild from trigger dataset (idempotent)
      const fd = new FormData();
      const idField = trigger.getAttribute("data-id-field") || trigger.dataset.idField || "id";
      const eid =
        trigger.getAttribute("data-entity-id") || trigger.dataset.entityId || this._entityId;
      const bt = trigger.getAttribute("data-block-type") || trigger.dataset.blockType;
      const ct =
        trigger.getAttribute("data-csrf-token") ||
        trigger.getAttribute("csrfToken") ||
        trigger.dataset.csrfToken;
      const fn =
        trigger.getAttribute("data-frm-name") ||
        trigger.getAttribute("frm_name") ||
        trigger.dataset.frmName;
      if (eid) fd.append(idField, String(eid));
      if (bt) fd.append("block_type", String(bt));
      if (ct) fd.append("csrfToken", String(ct));
      if (fn) fd.append("frm_name", String(fn));
      return fd;
    };

    try {
      this.logger.debug(`Requesting deletion confirmation from: ${url}`, {
        entityId,
        isFormBased
      });

      const result = await this.ajax.post(url, formData, {
        json: true,
        timeout: 15000
      });

      if (result.success === false) {
        this.logger.warn("Confirmation rejected by server:", result.error);
        await this.feedbackOrchestrator.handleError({
          scenario: "clickOpenFail",
          modal: this,
          error: new Error(result.error || "Confirmation rejected"),
          result,
          form: deleteFormRef,
          retryFn: async () =>
            await this.ajax.post(url, buildRetryFormData(), { json: true, timeout: 15000 })
        });
        return;
      }

      if (!result.confirmDeletionModal) {
        this.logger.error("Server did not return confirmation modal:", result);
        this._showError("Unable to load the deletion confirmation. Please refresh and try again.");
        return;
      }

      if (result.entity) {
        this._entityData = result.entity;
      }

      this.showModal(result.confirmDeletionModal);
      this.initializeModalComponents();
      this._initializeDeletionComponents();

      if (this.onModalOpened) {
        this.onModalOpened(this.currentModal);
      }
    } catch (error) {
      this.logger.error("Failed to open deletion modal:", error);

      if (this._isNetworkError(error)) {
        await this.feedbackOrchestrator.handleError({
          scenario: "clickOpenFail",
          modal: this,
          error,
          result: { error: error.message, status: error.status },
          form: deleteFormRef
        });
        // Only native fallback when we have a real form (list pages). Embedded button has no form to submit.
        if (isFormBased && form) {
          this.logger.warn("Network error — falling back to native form submission");
          form.submit();
        }
      } else {
        await this.feedbackOrchestrator.handleError({
          scenario: "clickOpenFail",
          modal: this,
          error,
          result: { error: error.message },
          form: deleteFormRef
        });
      }
    } finally {
      this._isOpening = false;
      this.isRequesting = false;
      this.setLoadingState(trigger, false);
    }
  }

  /**
   * Initialize deletion-specific components after modal is shown
   */
  _initializeDeletionComponents() {
    if (!this.currentModal) return;

    // Initialize radio options for deletion type
    this._initializeRadioOptions();

    // Initialize entity summary (if available)
    this._initializeEntitySummary();

    // Initialize deletion impacts
    this._initializeDeletionImpacts();

    // Enhance the checkbox label
    this._initializeConfirmCheckbox();
  }

  /**
   * Initialize radio options (permanent vs archive)
   */
  _initializeRadioOptions() {
    const optionsContainer = this.currentModal.querySelector(".option");
    if (!optionsContainer) return;

    const firstRadio = optionsContainer.querySelector('input[type="radio"]');
    if (!firstRadio) return;

    const radioName = firstRadio.name;
    if (!radioName) return;

    let initialValue = null;
    const hiddenInput = this.currentModal.querySelector(
      `input[name="${radioName}"][type="hidden"]`
    );
    if (hiddenInput?.value) {
      initialValue = hiddenInput.value.toLowerCase();
    }

    this.radioOptions = new RadioOptions(optionsContainer, {
      value: initialValue || "archive",
      onChange: (event) => {
        this.logger.debug("Deletion option changed:", event.value);

        if (hiddenInput) {
          hiddenInput.value = event.value;
        }

        this._updateConfirmLabel(event.value);
      }
    });
  }

  _initializeEntitySummary() {
    if (!this.currentModal || !this._entityData) return;

    const summaryContainer = this.currentModal.querySelector(".entity-summary");
    if (!summaryContainer) return;

    if (this._entityData.title) {
      const titleEl = summaryContainer.querySelector(".entity-title");
      if (titleEl) titleEl.textContent = this._entityData.title;
    }

    if (this._entityData.description) {
      const descEl = summaryContainer.querySelector(".entity-description");
      if (descEl) descEl.textContent = this._entityData.description;
    }

    if (this._entityData.metadata) {
      const metaEl = summaryContainer.querySelector(".entity-metadata");
      if (metaEl) {
        metaEl.innerHTML = Object.entries(this._entityData.metadata)
          .map(([key, value]) => `<span class="meta-item"><strong>${key}:</strong> ${value}</span>`)
          .join("");
      }
    }
  }

  _initializeDeletionImpacts() {
    if (!this.currentModal) return;

    const impactsContainer = this.currentModal.querySelector(".deletion-impacts");
    if (!impactsContainer) return;

    const impacts = this._entityData?.impacts || this.currentModal.dataset.impacts || [];

    if (Array.isArray(impacts) && impacts.length > 0) {
      const list = impactsContainer.querySelector(".impact-list") || document.createElement("ul");
      list.className = "impact-list";

      impacts.forEach((impact) => {
        const item = document.createElement("li");
        item.textContent = impact;
        list.appendChild(item);
      });

      impactsContainer.appendChild(list);
    }
  }

  _initializeConfirmCheckbox() {
    if (!this.currentModal) return;

    const checkbox = this.currentModal.querySelector('input[name="confirm_delete"]');
    if (!checkbox) return;

    const label = checkbox.closest("label");
    if (!label) return;

    const entityLabel =
      this._deleteForm?.dataset?.entityLabel ||
      this._deleteTrigger?.dataset?.entityLabel ||
      this._entityData?.label ||
      "item";
    const entityLower = entityLabel.toLowerCase();

    const labelSpan =
      label.querySelector(".input-field__checkbox-label") ||
      label.querySelector(".input-box__label") ||
      label;

    const selectedRadio = this.currentModal.querySelector('input[name="delete_option"]:checked');
    const deletionOption = selectedRadio?.value || "archive";

    if (deletionOption === "permanent") {
      labelSpan.textContent = `I understand this ${entityLower} will be permanently deleted`;
    } else {
      labelSpan.textContent = `I understand this ${entityLower} will be archived`;
    }
  }

  _updateConfirmLabel(deletionOption) {
    if (!this.currentModal) return;

    const checkbox = this.currentModal.querySelector('input[name="confirm_delete"]');
    if (!checkbox) return;

    const label = checkbox.closest("label");
    if (!label) return;

    const labelSpan =
      label.querySelector(".input-field__checkbox-label") ||
      label.querySelector(".input-box__label") ||
      label;

    const entityLabel =
      this._deleteForm?.dataset?.entityLabel ||
      this._deleteTrigger?.dataset?.entityLabel ||
      this._entityData?.label ||
      "item";
    const entityLower = entityLabel.toLowerCase();

    if (deletionOption === "permanent") {
      labelSpan.textContent = `I understand this ${entityLower} will be permanently deleted`;
    } else {
      labelSpan.textContent = `I understand this ${entityLower} will be archived`;
    }
  }

  // ─── Override: Process form data before submission ─────────────────────

  processFormData(data, formEl) {
    const checkbox = formEl.querySelector('input[name="confirm_delete"]');
    if (checkbox) {
      data.confirm_delete = checkbox.checked;
    }

    if (this.radioOptions) {
      const value = this.radioOptions.getValue();
      if (value) {
        data.delete_option = value;
      }
    }

    if (this._entityId) {
      data.entity_id = this._entityId;
    }

    return data;
  }

  // ─── Custom processors for deletion modal – single modal:delete strategy ──

  getCustomProcessors() {
    const deletionEventProcessor = {
      handle: (context) => {
        const { result } = context;
        if (result?.success === true && result?.data) {
          const form = this.currentModal?.querySelector("#confirm-deletion-frm");
          const entityId = this._extractEntityIdFromForm(form) || this._entityId;

          // ✅ Store entityId in context for BaseHandler
          context.entityId = entityId;
          context.entityType = this.entityType || "column";

          document.dispatchEvent(
            new CustomEvent("modal:delete", {
              detail: {
                modalType: this.modalType || "confirmation",
                entityType: this.entityType || "column",
                entityId: entityId,
                result: result,
                operation: "delete"
              },
              bubbles: true
            })
          );

          if (this.onEntityDeleted) {
            this.onEntityDeleted(entityId, result);
          }
        } else if (result?.success === false) {
          document.dispatchEvent(
            new CustomEvent("modal:delete-error", {
              detail: {
                modalType: this.modalType || "confirmation",
                entityType: this.entityType || "column",
                error: result?.error,
                result: result,
                operation: "delete"
              },
              bubbles: true
            })
          );
        }
      }
    };

    return [deletionEventProcessor];
  }

  // ─── Override: Custom success handling ────────────────────────────────

  onSuccess(result, context) {
    this.logger.debug("Deletion successful");
  }

  // ─── Override: Close modal with cleanup ───

  closeModal() {
    super.closeModal();
    this._isOpening = false;
    this.isRequesting = false;
    // Clear !withForm transient state (no DOM leak)
    this._deleteTrigger = null;
    this._deleteIdField = null;
    this._deleteBlockType = null;
  }

  // ─── Helper: Show error through channel (BaseFormModal strategy, no MessageHandler) ──

  _showError(message) {
    this.logger.error(message);
    this.feedbackOrchestrator.handleError({
      scenario: "open",
      modal: this,
      error: new Error(message),
      result: { error: message }
    });
  }

  // ─── Helper: Extract entity ID from form ──────────────────────────────

  _extractEntityIdFromForm(form) {
    if (!form) return null;

    const idInput = form.querySelector('input[name="id"]');
    if (idInput?.value) return idInput.value;

    const entityIdInput = form.querySelector('input[name="entity_id"]');
    if (entityIdInput?.value) return entityIdInput.value;

    if (form.dataset.entityId) return form.dataset.entityId;

    const action = form.getAttribute("action");
    if (action) {
      const match = action.match(/\/(\d+)(?:\/|$)/);
      if (match) return match[1];
    }

    return null;
  }

  // ─── Helper: Extract entity ID from button dataset / row ───────────────
  // Used only for !withForm branch — no virtual <form> created.

  _extractEntityIdFromTrigger(trigger) {
    if (!trigger) return null;
    // direct dataset
    if (trigger.dataset.entityId) return trigger.dataset.entityId;
    if (trigger.getAttribute("data-entity-id")) return trigger.getAttribute("data-entity-id");
    // closest row fallback (TableBodyRenderer:58 data-{{entity}}-id)
    const row = trigger.closest("tr");
    if (row) {
      for (const attr of row.attributes) {
        if (attr.name.startsWith("data-") && attr.name.endsWith("-id") && attr.value) {
          return attr.value;
        }
      }
    }
    return null;
  }

  // ─── Network error detection ──────────────────────────────────────────

  _isNetworkError(error) {
    return (
      error.name === "NetworkError" ||
      error.name === "TypeError" ||
      error.message?.includes("network") ||
      error.message?.includes("fetch") ||
      error.message?.includes("Failed to fetch")
    );
  }

  // ─── Cleanup ─────────────────────────────────────────────────────────

  destroy() {
    if (this._boundDeletionHandler) {
      document.removeEventListener("click", this._boundDeletionHandler);
      this._boundDeletionHandler = null;
    }

    this._triggersBound = false;
    this._isOpening = false;
    this._entityData = null;
    this._entityId = null;
    this._deleteUrl = null;
    this._deleteForm = null;
    this._deleteTrigger = null;
    this._deleteIdField = null;
    this._deleteBlockType = null;

    if (this.radioOptions) {
      this.radioOptions.destroy();
      this.radioOptions = null;
    }

    super.destroy();

    this.logger.debug("DeletionModal destroyed");
  }
}
