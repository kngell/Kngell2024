import BaseFormManager from "js/components/Managers/BaseFormManager";

export default class EntityFormManager extends BaseFormManager {
  constructor(entityConfig, options = {}) {
    const {
      entityKey,
      entityLabel,
      validationRulesMatch,
      formIdSelector,
      validationRules,
      flash = {},
      notification = {},
      channelStrategy = "flash",
      processors = {},
      actionBarSelectors = {},
      baseOptions = {},
      hooks = {},
      listFields = []
    } = entityConfig;

    super({
      resetOnSuccess: options.resetOnSuccess ?? true,
      notificationContainerId: options.notificationContainerId || `${entityKey}-notifications`,

      flash: {
        selector: `.${entityKey}-form`,
        containerClass: `flash-container ${entityKey}-flash`,
        position: "prepend",
        durations: { success: 3000, error: 0, warning: 5000, info: 4000 },
        ...flash
      },
      notification: {
        containerId: "app-notifications",
        position: "top-right",
        ...notification
      },
      channelStrategy,

      processors: {
        enabled: true,
        redirect: {
          enabled: true,
          config: {
            redirectOnInsert: true,
            redirectOnUpdate: false,
            redirectOnDelete: true,
            operationDelays: { insert: 1500, update: 0, delete: 1500 }
          }
        },
        ...processors
      },
      listFields,
      ...baseOptions,
      ...options
    });

    this._entityKey = entityKey;
    this._entityLabel = entityLabel;
    this._validationRulesMatch = validationRulesMatch;
    this._formIdSelector = formIdSelector;
    this._validationRules = validationRules;
    this._actionBarSelectors = actionBarSelectors;
    this._hooks = hooks;
    this._listFields = listFields;

    this._hooks.afterConstruct?.(this);
  }

  // ─── Identity — fully derived from config ───

  getFlashSelector() {
    return this.getFormSelector();
  }

  getDefaultNotificationContainerId() {
    return `${this._entityKey}-notifications`;
  }

  getFormSelector() {
    return `form[data-validate="true"][data-validation-rules*="${this._validationRulesMatch}"], form${this._formIdSelector}`;
  }

  getValidationRules() {
    return this._validationRules;
  }

  getActionBarConfig() {
    return {
      addButtonSelector: this._actionBarSelectors.add || `.btn-add-${this._entityKey}`,
      deleteButtonSelector: this._actionBarSelectors.delete || `.btn-delete-${this._entityKey}`
    };
  }

  // ─── Shared lifecycle ───

  getDeletionModalConfig() {
    return {
      onEntityDeleted: (entityId, result) => this.onEntityDeleted(entityId, result),
      notificationConfig: {
        error: { permanent: true, duration: 8000 },
        success: { permanent: false, duration: 3000 }
      },
      ...this._hooks.getDeletionModalConfig?.(this)
    };
  }

  onEntityDeleted(entityId, result) {
    this.logger.success(`${this._entityLabel} deleted:`, entityId);
    if (result?.redirect) {
      window.location.href = result.redirect;
    }
    this._hooks.onEntityDeleted?.(entityId, result, this);
  }

  onSuccess(result, context) {
    this.logger.success(`${this._entityLabel} form submitted successfully`);

    if (this.options.resetOnSuccess && result.operation === "insert") {
      this.formHandler?.form?.reset();
      this.dropzoneInstances?.forEach((dz) => dz.reset?.());
      this._hooks.onResetAfterInsert?.(this);
    }

    this._hooks.onSuccess?.(result, context, this);
  }

  onError(error) {
    super.onError(error);
    this._hooks.onError?.(error, this);
  }

  onBeforeDelete(context) {
    return this._hooks.onBeforeDelete ? this._hooks.onBeforeDelete(context, this) : true;
  }

  getCustomSelectConfigs() {
    return this._hooks.getCustomSelectConfigs?.(this) ?? [];
  }

  getCustomDataProcessors() {
    return this._hooks.getCustomDataProcessors?.(this) ?? [];
  }

  // ─── Lifecycle ───

  async _init() {
    await this._hooks.onInit?.(this); // before form/plugin init
    await super._init(); // waits for form, builds FormHandler, initializes plugins
    await this._hooks.afterInit?.(this); // after form is ready
  }

  destroy() {
    this._hooks.onDestroy?.(this);
    super.destroy();
  }
}
