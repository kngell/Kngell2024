import BaseFormModal from "../BaseFormModal";
import RadioOptions from "js/components/Options/RadioOptions";
import { FormTokenSource, ButtonTokenSource } from "js/core/csrf/TokenSource";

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
    this._openingPhase = null;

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
      const phase = this._openingPhase ?? "open";
      this.logger.debug(`Deletion click ignored — previous request in flight (${phase})`);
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

  async openModal(trigger) {
    if (this._isOpening) {
      this.logger.warn("Deletion modal is already opening — openModal called twice");
      return;
    }
    if (!trigger) {
      this.logger.error("No trigger provided");
      this._showError("Unable to open deletion confirmation. Please refresh and try again.");
      return;
    }

    const hasDatasetUrl = trigger.hasAttribute("data-modal-url") || !!trigger.dataset.modalUrl;
    const form = trigger.closest("form");
    const isFormBased = !hasDatasetUrl && !!form;

    let url = null;
    let entityId = null;
    let tokenSource = null;
    let buildPayload = null;

    this._deleteTrigger = trigger;

    if (isFormBased) {
      // ── Form-based path: <form action=…> wraps the delete button. ──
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
      tokenSource = new FormTokenSource(form);
      buildPayload = () => new FormData(form);
    } else {
      // ── Dataset path: standalone button with data-modal-url + data-csrf-token. ──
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
        this._extractEntityIdFromTrigger(trigger);
      if (!entityId) {
        this.logger.error("No entity id on delete trigger", trigger);
        this._showError("Unable to identify the item to delete. Please refresh and try again.");
        return;
      }
      const blockType =
        trigger.getAttribute("data-block-type") || trigger.dataset.blockType || null;

      this._deleteForm = null;
      this._deleteUrl = url;
      this._entityId = entityId;
      this._deleteIdField = idField;
      this._deleteBlockType = blockType;

      tokenSource = new ButtonTokenSource(trigger);
      buildPayload = () => {
        const fd = new FormData();
        fd.append(idField, String(entityId));
        if (blockType) fd.append("block_type", String(blockType));
        if (tokenSource.token) fd.append("csrfToken", tokenSource.token);
        if (tokenSource.name) fd.append("frm_name", tokenSource.name);
        return fd;
      };
    }

    this._isOpening = true;
    this._openingPhase = "open";
    this.isRequesting = true;
    this.setLoadingState(trigger, true);

    try {
      this.logger.debug(`Requesting deletion confirmation from: ${url}`, {
        entityId,
        isFormBased,
        source: tokenSource.constructor.name
      });

      const result = await this.actionHandler.post(url, {
        tokenSource,
        operation: "delete-confirm",
        entityId,
        buildPayload,
        onCsrfRetry: () => {
          this._openingPhase = "csrf-retry";
        }
      });

      if (!result.isSuccess) {
        this.logger.warn("Confirmation rejected by server:", {
          status: result.status,
          error: result.error,
          reason: result.result?.extraData?.reason
        });

        // if (result.status === 419) {
        //   this._showError("Your session expired. Refresh the page and try again.");
        //   return;
        // }

        await this.feedbackOrchestrator.handleError({
          scenario: "clickOpenFail",
          modal: this,
          error: new Error(result.error || "Confirmation rejected"),
          result: result.result ?? result,
          form: isFormBased ? form : null
        });
        return;
      }

      const html =
        result.result?.confirmDeletionModal ?? result.result?.data?.confirmDeletionModal ?? null;

      if (!html) {
        this.logger.error("Server did not return confirmation modal:", result.result);
        this._showError("Unable to load the deletion confirmation. Please refresh and try again.");
        return;
      }
      if (result.result?.entity) this._entityData = result.result.entity;

      this.showModal(html);
      this.initializeModalComponents();
      this._initializeDeletionComponents();
      if (this.onModalOpened) this.onModalOpened(this.currentModal);
    } catch (error) {
      this.logger.error("Failed to open deletion modal:", error);

      if (this._isNetworkError(error)) {
        await this.feedbackOrchestrator.handleError({
          scenario: "clickOpenFail",
          modal: this,
          error,
          result: { error: error.message, status: error.status },
          form: isFormBased ? form : null
        });
        if (isFormBased && form) form.submit();
      } else {
        await this.feedbackOrchestrator.handleError({
          scenario: "clickOpenFail",
          modal: this,
          error,
          result: { error: error.message },
          form: isFormBased ? form : null
        });
      }
    } finally {
      this._isOpening = false;
      this._openingPhase = null;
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
