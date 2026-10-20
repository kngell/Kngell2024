import BrowserLogger from "js/core/utils/BrowserLogger";

export default class CheckoutStepService {
  constructor(options = {}) {
    this.logger = new BrowserLogger("CheckoutStepService");
    this.contentHandler = options.contentHandler || null;
    this.csrfToken = options.csrfToken || null;
    this.formName = options.formName || null;

    this.saveDelay = options.saveDelay || 500;
    this.autoSave = options.autoSave !== false;

    this.isSaving = false;
    this.isValidated = false;
    this._saveTimeout = null;
    this.form = options.form || null;

    this.stepRadios = this.form?.querySelectorAll('input[name="step"]') || [];
    this._handleInputChange = this._handleInputChange.bind(this);
    this._handleNextClick = this._handleNextClick.bind(this);
    this._handleBackClick = this._handleBackClick.bind(this);

    this.verdicts = {};
    this._needsSave = false;
    this._savePromise = null;
  }

  init() {
    this.bindEvents();
    this.bindNavigationEvents();
    this.logger.debug("CheckoutStepService initialized", {
      autoSave: this.autoSave,
      formId: this.form?.id || "unknown",
      stepRadiosCount: this.stepRadios.length,
      hasContentHandler: !!this.contentHandler
    });
    return this;
  }

  bindEvents() {
    if (!this.autoSave || !this.form) return;

    // Delegated listeners: dynamically injected inputs (modals, swapped
    // section markup) are covered without rebinding.
    this.form.addEventListener("change", this._handleInputChange);
    this.form.addEventListener("focusout", this._handleInputChange);

    this.logger.debug(`Bound autosave delegation on form: ${this.form.id}`);
  }
  bindNavigationEvents() {
    if (!this.form) {
      this.logger.warn("No form available, cannot bind navigation events");
      return;
    }
    this.form.addEventListener("click", this._handleNextClick);
    this.form.addEventListener("click", this._handleBackClick);
  }
  async canAdvance(stepId) {
    let verdict = await this.flush();
    if (!verdict) {
      verdict = await this.checkStep(stepId);
    }
    return verdict;
  }
  _renderStepErrors(verdict) {
    const errors = verdict?.errors || {};
    const validator = this.form?._formValidator;

    if (validator && Object.keys(errors).length > 0) {
      validator.displayServerValidationErrors(errors);
      return;
    }

    this.logger.warn("Step incomplete, cannot advance", { verdict });
  }
  _handleInputChange(event) {
    if (event.target.closest(".modal-overlay")) return;
    if (event.target.name === "step") return;
    if (!event.target.closest(".checkout__step")) return;

    const target = event.target;
    if (target.type === "radio" && event.type === "focusout") return;

    this.logger.debug("Input change detected", {
      name: target.name || target.id,
      type: target.type
    });

    const isImmediate =
      ["radio", "checkbox", "SELECT"].includes(target.type) || target.tagName === "SELECT";

    const checkedRadio = this.form?.querySelector('input[name="step"]:checked');
    const currentStep = this.getStepIdFromRadio(checkedRadio);
    if (currentStep) {
      delete this.verdicts[currentStep];
    }

    if (isImmediate) {
      this.saveStep();
    } else {
      this.debounceSaveStep();
    }
  }
  async _handleNextClick(event) {
    const label = event.target.closest("label.btn--checkout-next");

    if (!label) return;

    event.preventDefault();
    event.stopPropagation();

    const targetId = label.getAttribute("for");

    const targetRadio = targetId ? this.form.querySelector(`#${CSS.escape(targetId)}`) : null;

    if (!targetRadio) {
      this.logger.warn("No target radio found for step navigation", { targetId });
      return;
    }

    const panelStep = label.closest(".checkout__step")?.dataset.step;
    const currentStepId = panelStep ? `step${parseInt(panelStep, 10)}` : this.getCurrentStepId();
    if (!currentStepId) return;

    this.logger.debug("Gate: checking step before advance", { currentStepId });

    const verdict = await this.canAdvance(currentStepId);

    if (verdict?.status === "valid") {
      targetRadio.checked = true;
      targetRadio.dispatchEvent(new Event("change", { bubbles: true }));
      return;
    }

    this._renderStepErrors(verdict);
  }
  getStepIdFromRadio(checkedRadio) {
    if (!checkedRadio) return null;
    const stepMatch = checkedRadio.id.match(/step(\d+)/);
    return stepMatch ? `step${parseInt(stepMatch[1], 10)}` : null;
  }

  getCurrentStepId() {
    return this.getStepIdFromRadio(this.form?.querySelector('input[name="step"]:checked'));
  }

  getVerdict(stepId) {
    return (stepId && this.verdicts[stepId]) || null;
  }

  invalidateVerdict(stepId) {
    if (stepId) delete this.verdicts[stepId];
  }

  /**
   * Waits for every pending/debounced/in-flight save to drain and returns
   * the freshest verdict for the active step (or null when unknown).
   */
  async flush() {
    clearTimeout(this._saveTimeout);
    this._saveTimeout = null;

    if (this.isSaving) {
      await this._savePromise;
    }
    if (this._needsSave) {
      await this.saveStep();
    }
    return this.getVerdict(this.getCurrentStepId());
  }

  /**
   * Mirrors saveStep's core (live DOM data -> server merge -> verdict) minus
   * persistence: the server recomputes from what we send but stores only
   * the verdict. Used when no fresh verdict exists after a sync attempt.
   */
  async checkStep(stepId) {
    if (!this.contentHandler || typeof this.contentHandler.post !== "function") {
      this.logger.warn("No contentHandler available, skipping check");
      return null;
    }

    const tokenInput = this.form?.querySelector('input[name="csrfToken"]');
    const currentCsrfToken = tokenInput ? tokenInput.value : this.csrfToken;

    try {
      const response = await this.contentHandler.post(
        "/checkout-step-state/validate-step",
        {
          step: stepId,
          step_data: this.getStepData(parseInt(stepId.replace("step", ""), 10)),
          csrfToken: currentCsrfToken,
          frm_name: this.formName
        },
        {
          form: this.form,
          operation: "update",
          entityType: "checkout-step",
          suppressFeedback: true
        }
      );

      if (response?.success !== false && response?.result?.verdict) {
        this.verdicts[stepId] = response.result.verdict;
        return response.result.verdict;
      }

      return null;
    } catch (error) {
      this.logger.warn("Check step failed:", error);
      return null;
    }
  }

  /**
   * Back navigation cleanup: clears the abandoned step's data and verdict
   * from the server session. Fire-and-forget friendly - navigation itself
   * stays native CSS.
   */
  async cancelStep(stepId) {
    if (!this.contentHandler || typeof this.contentHandler.post !== "function") {
      return null;
    }

    const tokenInput = this.form?.querySelector('input[name="csrfToken"]');
    const currentCsrfToken = tokenInput ? tokenInput.value : this.csrfToken;

    try {
      const response = await this.contentHandler.post(
        "/checkout-step-state/cancel-step",
        {
          step: stepId,
          csrfToken: currentCsrfToken,
          frm_name: this.formName
        },
        {
          form: this.form,
          operation: "update",
          entityType: "checkout-step",
          suppressFeedback: true
        }
      );

      delete this.verdicts[stepId];
      return response;
    } catch (error) {
      this.logger.warn("Cancel step failed:", error);
      return null;
    }
  }

  async _handleBackClick(event) {
    const label = event.target.closest("label.btn--checkout-back");
    if (!label) return;

    // No preventDefault - native label navigation flips back instantly.
    // The checked radio still points at the step being left, so clean it up.
    const leavingStepId = this.getCurrentStepId();
    if (!leavingStepId) return;

    this.logger.debug("Back: cancelling abandoned step", { stepId: leavingStepId });
    await this.cancelStep(leavingStepId);
  }

  saveStep() {
    this._needsSave = true;

    if (this.isSaving) {
      this.logger.debug("Save in flight, coalescing");
      return this._savePromise || Promise.resolve();
    }

    this.isSaving = true;
    this.logger.debug("Saving step");

    this._savePromise = (async () => {
      try {
        while (this._needsSave) {
          this._needsSave = false;

          const payload = this.collectStepPayload();
          if (!payload) break;

          const response = await this.contentHandler.post(
            "/checkout-processing/save-step",
            payload,
            {
              form: this.form,
              operation: "update",
              entityType: "checkout-step",
              suppressFeedback: true // Silent save
            }
          );

          if (response?.success !== false && response?.result?.cartSummaryHtml) {
            this.replaceCartSummary(response.result.cartSummaryHtml);
            this.logger.debug("Cart summary updated after step save");
          }

          if (response?.success !== false && response?.result?.verdict) {
            this.verdicts[payload.step] = response.result.verdict;
          }
        }
      } catch (error) {
        this.logger.warn("Save step failed:", error);
      } finally {
        this.isSaving = false;
      }
    })();

    return this._savePromise;
  }

  collectStepPayload() {
    const step = this.getCurrentStepId();
    if (!step) {
      this.logger.debug("No step radio checked in form");
      return null;
    }

    const stepData = this.getStepData(parseInt(step.replace("step", ""), 10));
    if (Object.keys(stepData).length === 0) {
      this.logger.debug("No data to save for step", { step });
      return null;
    }

    const tokenInput = this.form?.querySelector('input[name="csrfToken"]');
    const currentCsrfToken = tokenInput ? tokenInput.value : this.csrfToken;

    return {
      step: step,
      step_data: stepData,
      csrfToken: currentCsrfToken,
      frm_name: this.formName
    };
  }

  debounceSaveStep() {
    if (this._saveTimeout) {
      clearTimeout(this._saveTimeout);
    }
    this._saveTimeout = setTimeout(() => {
      this.saveStep();
    }, this.saveDelay);
  }

  replaceCartSummary(html) {
    const summaryContainer = this.form?.querySelector(".shopping-cart__summary");
    if (!summaryContainer) return;

    const tempContainer = document.createElement("div");
    tempContainer.innerHTML = html;
    const newSummary = tempContainer.firstElementChild;

    if (newSummary) {
      summaryContainer.replaceWith(newSummary);
      this.logger.debug("Cart summary updated");
    }
  }
  getStepData(step) {
    const stepElement = this.form?.querySelector(`#checkout-step-step${step}`);
    if (!stepElement) return {};

    const inputs = stepElement.querySelectorAll("input, select, textarea");
    const data = {};

    inputs.forEach((input) => {
      const name = input.name;
      if (!name) return;
      if (input.closest('input[name="step"]')) return;

      let value;
      if (input.type === "checkbox") {
        value = input.checked;
      } else if (input.type === "radio") {
        if (!input.checked) return;
        value = input.value;
      } else if (input.tagName === "SELECT" && input.multiple) {
        value = Array.from(input.selectedOptions).map((opt) => opt.value);
      } else {
        value = input.value;
      }

      this._setNestedValue(data, name, value);
    });

    return data;
  }

  /**
   * Parses HTML bracket-notation names like "payment_details[card_number]"
   * into a nested structure: { payment_details: { card_number: value } }.
   * Plain names like "shippingMethod" are set directly with no nesting.
   */
  _setNestedValue(target, name, value) {
    const path = name.match(/[^[\]]+/g); // "a[b][c]" -> ["a", "b", "c"]
    if (!path) return;

    let cursor = target;
    for (let i = 0; i < path.length - 1; i++) {
      const key = path[i];
      if (typeof cursor[key] !== "object" || cursor[key] === null) {
        cursor[key] = {};
      }
      cursor = cursor[key];
    }
    cursor[path[path.length - 1]] = value;
  }

  // getStepData(step) {
  //   const stepElement = this.form?.querySelector(`#checkout-step-step${step}`);
  //   if (!stepElement) return {};

  //   const inputs = stepElement.querySelectorAll("input, select, textarea");
  //   const data = {};

  //   inputs.forEach((input) => {
  //     const name = input.name;
  //     if (!name) return;
  //     if (input.closest('input[name="step"]')) return;

  //     if (input.type === "checkbox") {
  //       data[name] = input.checked;
  //     } else if (input.type === "radio") {
  //       if (input.checked) data[name] = input.value;
  //     } else if (input.tagName === "SELECT" && input.multiple) {
  //       data[name] = Array.from(input.selectedOptions).map((opt) => opt.value);
  //     } else {
  //       data[name] = input.value;
  //     }
  //   });

  //   return data;
  // }

  // populateStepData(data) {
  //   if (!data) return;

  //   for (const [step, stepData] of Object.entries(data.steps || {})) {
  //     const stepNum = parseInt(step.replace("step", ""), 10);
  //     const stepElement = this.form?.querySelector(`#checkout-step-step${stepNum}`);
  //     if (!stepElement) continue;

  //     for (const [name, value] of Object.entries(stepData)) {
  //       const input = stepElement.querySelector(`[name="${name}"]`);
  //       if (!input) continue;

  //       if (input.type === "checkbox") {
  //         input.checked = Boolean(value);
  //       } else if (input.type === "radio") {
  //         const radio = stepElement.querySelector(`[name="${name}"][value="${value}"]`);
  //         if (radio) radio.checked = true;
  //       } else {
  //         input.value = value;
  //       }
  //     }
  //   }
  // }
  populateStepData(data) {
    if (!data) return;

    for (const [step, stepData] of Object.entries(data.steps || {})) {
      const stepNum = parseInt(step.replace("step", ""), 10);
      const stepElement = this.form?.querySelector(`#checkout-step-step${stepNum}`);
      if (!stepElement) continue;

      this._populateNested(stepElement, stepData);
    }
  }

  _populateNested(stepElement, obj, prefix = "") {
    for (const [key, value] of Object.entries(obj)) {
      const name = prefix ? `${prefix}[${key}]` : key;

      if (value !== null && typeof value === "object" && !Array.isArray(value)) {
        this._populateNested(stepElement, value, name);
        continue;
      }

      const input = stepElement.querySelector(`[name="${name}"]`);
      if (!input) continue;

      if (input.type === "checkbox") {
        input.checked = Boolean(value);
      } else if (input.type === "radio") {
        const radio = stepElement.querySelector(`[name="${name}"][value="${value}"]`);
        if (radio) radio.checked = true;
      } else {
        input.value = value;
      }
    }
  }
  destroy() {
    clearTimeout(this._saveTimeout);
    if (this.form) {
      this.form.removeEventListener("change", this._handleInputChange);
      this.form.removeEventListener("focusout", this._handleInputChange);
      this.form.removeEventListener("click", this._handleNextClick);
      this.form.removeEventListener("click", this._handleBackClick);
    }
    this.logger.debug("CheckoutStepService destroyed");
  }
}
