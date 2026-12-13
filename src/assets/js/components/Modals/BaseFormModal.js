import BrowserLogger from "js/core/utils/BrowserLogger";
import ModalBase from "./ModalBase";
import AjaxHandler from "js/core/utils/AjaxHandler";
import ModalFeedbackOrchestrator from "./strategy/ModalFeedbackOrchestrator";

import { getModalBehavior, BEHAVIORS } from "./strategy/ModalBehaviorRegistry";
import { ChannelKind } from "js/core/feedback/FeedbackEnums";
import ModalActionHandler from "./ModalActionHandler";
import { FormTokenSource } from "js/core/csrf/TokenSource";

export default class BaseFormModal extends ModalBase {
  constructor(modalName, options = {}) {
    super(modalName, {
      closeOnEsc: true,
      closeOnOverlayClick: true,
      preventBodyScroll: true,
      autoFocus: true,
      ...options.modalOptions
    });

    this.logger = new BrowserLogger(modalName);
    this.onSuccess = options.onSuccess || null;
    this.onError = options.onError || null;
    this.ajax = new AjaxHandler();
    // Modal non-form transport (open, cancel, future modal actions).
    // Every modal gets one for free; overridable via options.actionHandler.
    this.actionHandler =
      options.actionHandler ??
      new ModalActionHandler({
        name: `${modalName}:action`,
        ajaxOptions: {
          timeout: 15000,
          headers: {
            "X-Requested-With": "XMLHttpRequest",
            Accept: "application/json"
          }
        }
      });

    this.formHandler = null;
    this.isRequesting = false;
    this._isSubmitting = false;

    this.modalDataAttr = options.modalDataAttr || "modal";
    this.modalIdentifier = options.modalIdentifier || null;
    this.formId = options.formId || null;
    // Behavior type is resolved in two steps:
    //   1. Prefer the modal's own HTML attribute (data-modal-behavior) —
    //      read after the modal HTML is inserted.
    //   2. Fall back to the constructor option, then to "form".
    //
    // The constructor can't read the attribute yet (the modal HTML isn't
    // in the DOM). We use the option/default here as a provisional value;
    // `_readBehaviorFromModal()` overrides once HTML is present.
    this.modalType = options.modalType || options.modalBehavior || "form";
    this.behavior = getModalBehavior(this.modalType);
    this.disableRedirect = options.disableRedirect || false;
    this.closeOnSuccess =
      options.closeOnSuccess !== undefined ? options.closeOnSuccess : this.behavior.closeOnSuccess;
    this.closeOnError =
      options.closeOnError !== undefined ? options.closeOnError : this.behavior.closeOnError;
    this.submitButtonSelector = options.submitButtonSelector || 'button[type="submit"]';
    this.entityEventName = options.entityEventName || "entity:saved";
    this.triggerSelector = options.triggerSelector || null;
    this.autoBindTriggers = options.autoBindTriggers !== false;
    this._isInitialized = false;
    this.enableRedirectProcessor = options.enableRedirectProcessor !== false;

    // ── Build feedback service + registry ────────────────────────
    const TransportRegistry = require("js/core/feedback/TransportRegistry").default;
    const FeedbackService = require("js/core/feedback/FeedbackService").default;
    const InlineFlashTransport =
      require("js/core/feedback/transports/InlineFlashTransport").default;
    const ToastTransport = require("js/core/feedback/transports/ToastTransport").default;
    const SilentTransport = require("js/core/feedback/transports/SilentTransport").default;
    const QueuedTransport = require("js/core/feedback/transports/QueuedTransport").default;

    const inline = new InlineFlashTransport({
      // Anchor resolution is scoped to the modal's own DOM via a resolver
      // function that runs at emit time — the modal isn't in the DOM yet
      // when the transport is constructed.
      anchorResolver: () => {
        const modalRoot = this.currentModal;
        const isModalActive = modalRoot?.classList.contains("active");

        if (isModalActive) {
          const modalContainer = modalRoot.querySelector(".flash-container");
          if (modalContainer) return modalContainer;
        }
        return document.querySelector(".flash-container");
      },
      containerClass: "flash-container"
    });
    const queued = new QueuedTransport(inline, { flushDelayMs: 320 });

    const registry = new TransportRegistry();
    registry
      .register(queued) // QUEUED kind — deferred
      .register(inline) // INLINE_FLASH kind — immediate (for clickOpenFail)
      .register(new ToastTransport(options.notification || {}))
      .register(new SilentTransport({ logger: this.logger }));

    this.feedbackRegistry = registry;
    this.feedbackService = new FeedbackService(
      {
        ...(options.feedbackPolicy || {}),
        // Override for this service only: submit-in-modal queues.
        defaultKind: ChannelKind.QUEUED
      },
      null,
      registry
    );

    // Apply the behavior-derived policy now (from constructor options) and
    // again after the modal HTML is inserted (from data-modal-behavior).
    this._applyServicePolicyFromBehavior();

    this.feedbackOrchestrator = new ModalFeedbackOrchestrator(this.feedbackService);

    this.notificationConfig = {
      error: {
        permanent: true,
        duration: 8000
      },
      success: {
        permanent: false,
        duration: 3000
      },
      ...options.notificationConfig
    };

    this.onModalOpened = options.onModalOpened || null;
    this.onModalClosed = options.onModalClosed || null;
    this.onEntitySaved = options.onEntitySaved || null;
    this.onEntityDeleted = options.onEntityDeleted || null;

    this.managedTriggers = new Set();
    this._boundGlobalClickHandler = null;
    this._hasError = false;
  }

  init() {
    if (this._isInitialized) return this;

    super.init();

    if (this.autoBindTriggers && this.triggerSelector) {
      this.bindTriggers();
    }

    this.detectExistingModal();
    this._isInitialized = true;
    return this;
  }

  // ─── Trigger Management ─────────────────────────────────────

  registerManagedTrigger(trigger) {
    if (trigger) this.managedTriggers.add(trigger);
  }

  unregisterManagedTrigger(trigger) {
    this.managedTriggers.delete(trigger);
  }

  isManagedTrigger(element) {
    if (this.managedTriggers.has(element)) return true;
    for (const managed of this.managedTriggers) {
      if (managed.contains(element)) return true;
    }
    return false;
  }

  bindTriggers() {
    if (this._boundGlobalClickHandler) {
      document.removeEventListener("click", this._boundGlobalClickHandler);
      this._boundGlobalClickHandler = null;
    }

    this._boundGlobalClickHandler = (e) => {
      const trigger = e.target.closest(this.triggerSelector);

      if (!trigger) return;
      if (this.isManagedTrigger(trigger)) return;
      if (trigger.closest(".modal-overlay") || trigger.closest(".modals-container")) return;
      if (this.isRequesting) {
        this.logger.debug("Request already in progress — skipping");
        return;
      }

      e.preventDefault();
      e.stopPropagation();

      this.openModal(trigger);
    };

    document.addEventListener("click", this._boundGlobalClickHandler);
    this.logger.debug(`Triggers bound for ${this.modalName}`);
  }

  unbindTriggers() {
    if (this._boundGlobalClickHandler) {
      document.removeEventListener("click", this._boundGlobalClickHandler);
      this._boundGlobalClickHandler = null;
      this.logger.debug(`Triggers unbound for ${this.modalName}`);
    }
  }

  // ─── Network Error Detection ────────────────────────────────

  _isNetworkError(error) {
    const msg = error?.message || "";
    return (
      msg.includes("Failed to fetch") ||
      msg.includes("NetworkError") ||
      msg.includes("Cannot connect") ||
      msg.includes("Network request failed")
    );
  }

  // ─── Modal Opening (to be overridden) ───────────────────────

  async openModal(trigger) {
    throw new Error("openModal must be implemented by child class");
  }

  // ─── Server-rendered modal detection ────────────────────────

  detectExistingModal() {
    const selector = this.modalIdentifier
      ? `[data-${this.modalDataAttr}="${this.modalIdentifier}"].active`
      : `.modal-overlay.active`;

    const adopted = this.adoptExistingModal(selector);
    if (!adopted) return;

    this.logger.debug("Found existing modal, enhancing");
    this.initializeModalComponents();

    if (this.onModalOpened) {
      this.onModalOpened(this.currentModal);
    }
  }

  // ─── Modal Component Initialization ─────────────────────────

  initializeModalComponents() {
    if (!this.currentModal) return;

    this.enhanceCancelButtons();
    this.initializeFormHandler();
    this.enhanceSubmitButton();
    this._readBehaviorFromModal();

    if (this.closeManager) {
      this.closeManager.rebind();
    }
  }

  enhanceCancelButtons() {
    if (!this.currentModal) return;

    const nojsForms = this.currentModal.querySelectorAll("[data-nojs-only]");

    nojsForms.forEach((noJsEl) => {
      const button = noJsEl.querySelector("button");
      if (!button) return;

      const enhanced = button.cloneNode(true);
      enhanced.type = "button";
      enhanced.removeAttribute("data-nojs-only");
      enhanced.setAttribute("data-modal-cancel", "true");

      noJsEl.replaceWith(enhanced);
      this.logger.debug("Cancel button enhanced for JS");
    });
  }

  async initializeFormHandler() {
    if (!this.currentModal) return;

    const form = this.currentModal.querySelector(`#${this.formId}`);
    if (!form) {
      this.logger.warn(`No form found with id: ${this.formId}`);
      return;
    }

    if (this.formHandler) {
      this.formHandler.destroy();
      this.formHandler = null;
    }

    try {
      const { default: FormHandler } = await import(
        /* webpackChunkName: "Handlers/FormHandler" */
        "js/core/handlers/FormHandler"
      );
      const processors = this.buildProcessors();

      this.formHandler = new FormHandler(form, {
        rulesName: form.dataset.validationRules || `${this.formId}Rules`,
        enableRealTime: true,
        submissionMode: "ajax",
        ajaxHandler: true,
        ajaxOptions: {
          timeout: 30000,
          json: true,
          headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" }
        },
        enableRedirectProcessor: this.enableRedirectProcessor !== false,
        processors: {
          enabled: true,
          // Deliberately disabled: modal feedback is resolved manually
          // below (via resolveFeedbackMessage), not through
          // BaseHandler's FeedbackProcessor — see the timing note above
          // for why that combination doesn't work inside a modal.
          flash: { enabled: false },
          notification: { enabled: false },
          redirect: {
            enabled: false,
            config: {
              redirectOnInsert: false,
              redirectOnUpdate: false,
              redirectOnDelete: false,
              operationDelays: { insert: 0, update: 0, delete: 0 }
            }
          },
          custom: processors
        },
        notificationConfig: this.notificationConfig,
        // ✅ New
        feedbackService: this.feedbackService,
        customDataProcessors: [
          (data, formEl) => this.processFormData(data, formEl),
          ...(this.customDataProcessors || [])
        ],

        onSuccess: (result, context) => {
          this.logger.debug(`${this.modalName} submission successful`);
          // Feedback for submit success is already emitted by FeedbackProcessor.
          // Do NOT call the orchestrator here — it would double-emit.
          if (this.onSuccess) {
            this.onSuccess(result, context);
          }
          if (this.closeOnSuccess) {
            this.closeCurrentModal("submission-success");
          }
        },

        onError: (error) => {
          this.logger.error(`${this.modalName} submission failed:`, error);
          this._hasError = true;

          const isFieldValidationError =
            error?.status === 422 ||
            (error?.result?.errors && typeof error.result.errors === "object") ||
            (error?.errors && typeof error.errors === "object");

          if (isFieldValidationError) {
            if (this.onError) this.onError(error);
            return;
          }

          // Feedback for submit errors is already emitted by FeedbackProcessor.
          // Do NOT call the orchestrator here — it would double-emit.

          if (this.onError) this.onError(error);

          const shouldStayOpen = this.behavior.stayOpenOnError;
          if (!shouldStayOpen && this.closeOnError) {
            this.closeCurrentModal("submission-error");
          }
        }
      });

      await this.formHandler.initialize();
      this.logger.success(`${this.modalName} form handler initialized`);
    } catch (error) {
      this.logger.error(`Failed to initialize ${this.modalName} form:`, error);
    }
  }

  // ─── Build Processors ────────────────────────────────────────

  buildProcessors() {
    const processors = [];
    const childProcessors = this.getCustomProcessors ? this.getCustomProcessors() : [];
    processors.push(...childProcessors);

    return processors;
  }

  // Hook for child classes to process form data before submission
  processFormData(data, formEl) {
    return data;
  }

  // Hook for child classes to add custom processors
  getCustomProcessors() {
    return [];
  }

  enhanceSubmitButton() {
    if (!this.currentModal) return;

    const submitBtn = this.currentModal.querySelector(this.submitButtonSelector);
    if (!submitBtn) return;

    submitBtn.type = submitBtn.dataset.jsType || "button";

    submitBtn.addEventListener("click", (e) => {
      e.preventDefault();
      this.handleSubmitClick(submitBtn);
    });

    this.logger.debug("Submit button enhanced for JS");
  }

  async handleSubmitClick(button) {
    if (!this.formHandler) {
      this.logger.error("FormHandler not initialized");
      return;
    }

    if (this._isSubmitting) {
      this.logger.debug("Already submitting — ignoring");
      return;
    }
    this._isSubmitting = true;
    this.setSubmitLoading(button, true);

    try {
      await this.formHandler.submit();
    } catch (error) {
      this.logger.debug("Submission failed:", error.message);
    } finally {
      this._isSubmitting = false;
      this.setSubmitLoading(button, false);
    }
  }

  setSubmitLoading(button, isLoading) {
    if (!button) return;

    const label = button.querySelector(".btn__label");

    if (isLoading) {
      button.classList.add("loading");
      button.setAttribute("disabled", "");

      if (label) {
        button.dataset.originalText = label.textContent;
        label.textContent = "Saving...";
      }
    } else {
      button.classList.remove("loading");
      button.removeAttribute("disabled");

      if (label && button.dataset.originalText) {
        label.textContent = button.dataset.originalText;
        delete button.dataset.originalText;
      }
    }
  }

  setLoadingState(element, isLoading) {
    if (!element) return;

    const label = element.querySelector(".btn__label");

    if (isLoading) {
      element.classList.add("loading");
      element.setAttribute("disabled", "");

      if (label) {
        element.dataset.originalText = label.textContent;
        label.textContent = "Loading...";
      }
    } else {
      element.classList.remove("loading");
      element.removeAttribute("disabled");

      if (label && element.dataset.originalText) {
        label.textContent = element.dataset.originalText;
        delete element.dataset.originalText;
      }
    }
  }

  // ─── Close Override ─────────────────────────────────────────

  closeCurrentModal(source = "programmatic") {
    const cancellationSources = ["cancel-button", "esc", "overlay", "close-button"];
    const isCancellation = cancellationSources.includes(source);
    const shouldNotify = isCancellation && !this._hasError && source !== "submission-success";

    if (shouldNotify) {
      this.notifyServerOfCancellation();
    }

    if (this.formHandler) {
      this.formHandler.destroy();
      this.formHandler = null;
    }

    // ✅ deliver any queued feedback to the real page-level channel now
    this.feedbackService?.flush();

    if (this.onModalClosed) {
      this.onModalClosed(source);
    }

    super.closeCurrentModal(source);
  }

  async notifyServerOfCancellation() {
    if (!this.currentModal) return;

    const cancelUrl = this.currentModal.dataset.cancelUrl;
    if (!cancelUrl) {
      this.logger.debug("No cancel URL found");
      return;
    }

    const cancelBtn = this.currentModal.querySelector('[data-modal-cancel="true"]');
    const cancelForm = cancelBtn ? cancelBtn.closest("form") : null;
    const tokenSource = cancelForm ? new FormTokenSource(cancelForm) : null;

    // Fire-and-forget: disable CSRF retry — the modal is closing.
    const result = await this.actionHandler.post(cancelUrl, {
      tokenSource,
      enableCsrfRetry: false,
      buildPayload: () => {
        const fd = new FormData();
        if (tokenSource?.token) fd.append("csrfToken", tokenSource.token);
        if (tokenSource?.name) fd.append("frm_name", tokenSource.name);
        return fd;
      }
    });

    if (result.isSuccess) {
      this.logger.debug("Server cancellation notified");
    } else {
      this.logger.warn("Failed to notify server of cancellation:", result.error);
    }
  }
  /**
   * Reads data-modal-behavior from the modal root once the modal HTML
   * is in the DOM. Overrides this.modalType and this.behavior, then
   * re-applies the behavior-derived policy to the feedback service.
   */
  _readBehaviorFromModal() {
    if (!this.currentModal) return;

    const attr = this.currentModal.dataset?.modalBehavior;
    if (!attr || !BEHAVIORS[attr]) {
      this.logger.debug(`No data-modal-behavior on modal, keeping: ${this.modalType}`);
      return;
    }

    this.modalType = attr;
    this.behavior = BEHAVIORS[attr];
    this._applyServicePolicyFromBehavior();

    this.logger.debug(`Modal behavior resolved: ${attr}`);
  }

  /**
   * Copies behavior-driven fields into the feedback service's policy.
   * Reads on every emit? No — the service reads its policy per reconcile,
   * so mutating policy here is sufficient.
   */
  _applyServicePolicyFromBehavior() {
    if (!this.feedbackService) return;
    const b = this.behavior;
    if (!b) return;

    Object.assign(this.feedbackService.policy, {
      defaultKind: b.defaultKind ?? this.feedbackService.policy.defaultKind,
      defaultSuccessKind: b.defaultSuccessKind ?? this.feedbackService.policy.defaultSuccessKind,
      defaultErrorKind: b.defaultErrorKind ?? this.feedbackService.policy.defaultErrorKind,
      defaultPlacement: b.defaultPlacement ?? this.feedbackService.policy.defaultPlacement,
      queueUntilFlush: b.queueUntilFlush ?? this.feedbackService.policy.queueUntilFlush,
      showToastOnSuccess: b.showToastOnSuccess ?? this.feedbackService.policy.showToastOnSuccess,
      showToastOnError: b.showToastOnError ?? this.feedbackService.policy.showToastOnError,
      showInlineErrors: b.showInlineErrors ?? this.feedbackService.policy.showInlineErrors,
      stayOpenOnError: b.stayOpenOnError ?? this.feedbackService.policy.stayOpenOnError
    });
  }
  _findCsrfToken() {
    if (!this.currentModal) return null;
    const csrfInput = this.currentModal.querySelector('input[name="csrfToken"]');
    return csrfInput?.value || null;
  }

  _extractEntityIdFromForm(form) {
    if (!form) return null;
    const idInput = form.querySelector('input[name="id"]');
    return idInput?.value || null;
  }

  // ─── Cleanup ────────────────────────────────────────────────

  destroy() {
    this.unbindTriggers();

    if (this.formHandler) {
      this.formHandler.destroy();
      this.formHandler = null;
    }

    this.feedbackService?.registry?.destroy();
    this.feedbackService = null;
    this.feedbackRegistry = null;

    this.managedTriggers.clear();
    super.destroy();
  }
}
