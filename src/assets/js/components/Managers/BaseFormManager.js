import BrowserLogger from "js/core/utils/BrowserLogger";
import { getModalRegistry } from "js/components/Modals/ModalRegistry";

export default class BaseFormManager {
  constructor(options = {}) {
    this.options = {
      resetOnSuccess: false,
      resetCustomSelectsOnSuccess: false,
      notificationConfig: {
        error: { permanent: true, duration: 8000 },
        success: { permanent: false, duration: 3000 },
        warning: { permanent: false, duration: 5000 },
        info: { permanent: false, duration: 5000 }
      },
      processors: {
        enabled: true,
        notification: { enabled: true, config: { permanentErrors: true } },
        redirect: {
          enabled: true,
          config: {
            redirectOnInsert: true,
            redirectOnUpdate: false,
            redirectOnDelete: true,
            operationDelays: { insert: 1500, update: 0, delete: 1500 }
          }
        }
      },
      ...options
    };

    this.formHandler = null;
    this.logger = new BrowserLogger(this.constructor.name);
    this.feedbackService = null;
    this.modalRegistry = getModalRegistry();
    this._deletionModalPromise = null;
    this._isInitialized = false;
    this._plugins = [];
    this._pluginInstances = new Map();
    this._lastErrorLogKey = null;
    this._lastErrorLogTime = 0;
  }

  registerPlugin(PluginClass, config = {}) {
    this._plugins.push({ class: PluginClass, config });
    return this;
  }

  getPlugin(pluginName) {
    return this._pluginInstances.get(pluginName);
  }

  getFormSelector() {
    return 'form[data-validate="true"]';
  }

  getValidationRules() {
    return "defaultRules";
  }

  getDeletionModalConfig() {
    return {};
  }

  getCustomDataProcessors() {
    return [];
  }

  onSuccess(result, context) {
    this.logger.success(`${this.constructor.name} form submitted successfully`);
    if (this.options.resetOnSuccess && result.operation === "insert") {
      this.formHandler?.form?.reset();
    }
  }

  onError(error) {
    const errorKey = error.message || JSON.stringify(error);
    const now = Date.now();
    if (this._lastErrorLogKey === errorKey && now - this._lastErrorLogTime < 1000) {
      this.logger.debug("Suppressing duplicate error log");
      return;
    }
    this._lastErrorLogKey = errorKey;
    this._lastErrorLogTime = now;
    this.logger.error(`${this.constructor.name} form submission failed:`, error);
  }

  onEntityDeleted(entityId, result) {
    this.logger.success("Entity deleted:", entityId);
  }

  onBeforeDelete(context) {
    return true;
  }

  onBeforeAdd(context) {
    return true;
  }

  async getDeletionModal() {
    if (this._deletionModalPromise) {
      return this._deletionModalPromise;
    }
    const baseConfig = {
      onEntityDeleted: (entityId, result) => {
        this.onEntityDeleted(entityId, result);
      },
      onModalOpened: () => this.logger.debug("Deletion modal opened"),
      onModalClosed: () => this.logger.debug("Deletion modal closed"),
      notificationConfig: {
        error: this.options.notificationConfig?.error || { permanent: true, duration: 8000 },
        success: this.options.notificationConfig?.success || { permanent: false, duration: 3000 }
      }
    };
    const overrides = this.getDeletionModalConfig();
    this._deletionModalPromise = this.modalRegistry.getModal("deletion", {
      ...baseConfig,
      ...overrides
    });
    return this._deletionModalPromise;
  }

  async _init() {
    if (this._isInitialized) {
      this.logger.debug(`${this.constructor.name} already initialized`);
      return this;
    }
    this.logger.debug(`Initializing ${this.constructor.name}`);
    try {
      const form = await this._waitForForm();
      if (!form) {
        this.logger.warn(`No form found for ${this.constructor.name}`);
        this._isInitialized = true;
        return this;
      }

      await this._initPlugins(form);
      await this._initializeFormHandler(form);
      await this._notifyPluginsFormHandlerReady();

      if (this._initErrors?.length > 0) {
        this.logger.warn(
          `${this.constructor.name} initialized with ${this._initErrors.length} plugin error(s)`,
          { failed: this._initErrors.map((e) => e.plugin) }
        );
      }

      this.logger.success(`${this.constructor.name} initialized`);
      this._isInitialized = true;
      return this;
    } catch (error) {
      this.logger.error(`Failed to initialize ${this.constructor.name}`, error);
      throw error;
    }
  }

  async _notifyPluginsFormHandlerReady() {
    if (!this.formHandler) return;

    for (const plugin of this._pluginInstances.values()) {
      if (typeof plugin.onFormHandlerReady !== "function") continue;

      try {
        await plugin.onFormHandlerReady(this);
        this.logger.debug(`Plugin "${plugin.constructor.name}" notified of FormHandler readiness`);
      } catch (error) {
        this._initErrors?.push({
          plugin: plugin.constructor.name,
          error,
          phase: "onFormHandlerReady"
        });
        this.logger.error(`Plugin "${plugin.constructor.name}" onFormHandlerReady failed:`, error);
      }
    }
  }

  async _waitForForm() {
    let form = document.querySelector(this.getFormSelector());
    let attempts = 0;
    const maxAttempts = 10;
    while (!form && attempts < maxAttempts) {
      await new Promise((resolve) => setTimeout(resolve, 100));
      form = document.querySelector(this.getFormSelector());
      attempts++;
    }
    return form;
  }

  async _initializeFormHandler(form) {
    try {
      const FormHandler = (
        await import(
          /* webpackChunkName: "Handlers/FormHandler" */
          "js/core/handlers/FormHandler"
        )
      ).default;

      if (!FormHandler) {
        this.logger.error("Failed to load FormHandler");
        return;
      }

      // ── Build feedback service ────────────────────────────────────
      if (!this.feedbackService) {
        const { default: TransportRegistry } = await import("js/core/feedback/TransportRegistry");
        const { default: FeedbackService } = await import("js/core/feedback/FeedbackService");
        const { default: InlineFlashTransport } =
          await import("js/core/feedback/transports/InlineFlashTransport");
        const { default: ToastTransport } =
          await import("js/core/feedback/transports/ToastTransport");
        const { default: SilentTransport } =
          await import("js/core/feedback/transports/SilentTransport");

        const registry = new TransportRegistry();
        registry
          .register(
            new InlineFlashTransport({
              selector: this.getFormSelector(),
              containerClass: "flash-container",
              ...(this.options.flash || {})
            })
          )
          .register(new ToastTransport(this.options.notification || {}))
          .register(new SilentTransport({ logger: this.logger }));

        this.feedbackService = new FeedbackService(
          this.options.feedbackPolicy || {},
          null,
          registry
        );
      }
      // ── Build plugin + custom data processors (unchanged) ────────
      const pluginProcessors = [];
      this._pluginInstances.forEach((plugin) => {
        if (plugin.getDataProcessor) {
          pluginProcessors.push(plugin.getDataProcessor());
        }
      });
      const customDataProcessors = [...this.getCustomDataProcessors(), ...pluginProcessors];

      this.formHandler = new FormHandler(form, {
        rulesName: form.dataset.validationRules || this.getValidationRules(),
        enableRealTime: true,
        submissionMode: "ajax",
        ajaxHandler: true,
        processors: this.options.processors,
        feedbackService: this.feedbackService, // ← new
        listFields: this.options.listFields ?? [],
        ajaxOptions: {
          timeout: 300000,
          headers: {
            "X-Requested-With": "XMLHttpRequest",
            Accept: "application/json"
          }
        },
        enableRedirectProcessor: true,
        customDataProcessors,
        onSuccess: (result, context) => {
          this._pluginInstances.forEach((plugin) => {
            if (plugin.onFormSuccess) plugin.onFormSuccess(result, context);
          });
          this.onSuccess(result, context);
        },
        onError: (error) => {
          this._pluginInstances.forEach((plugin) => {
            if (plugin.onFormError) plugin.onFormError(error);
          });
          this.onError(error);
        }
      });

      await this.formHandler.initialize();
    } catch (error) {
      this.logger.error("Failed to dynamically import FormHandler:", error);
      throw error;
    }
  }

  async _initPlugins(form) {
    this._initErrors = [];

    for (const pluginDef of this._plugins) {
      const PluginClass = pluginDef.class;
      const config = pluginDef.config;

      if (typeof PluginClass !== "function") {
        this._initErrors.push({
          plugin: String(PluginClass),
          error: new TypeError(`Plugin is not a constructor: ${PluginClass}`)
        });
        this.logger.error(`Plugin is not a constructor: ${PluginClass}`);
        continue;
      }

      const name = PluginClass.name || "AnonymousPlugin";

      try {
        const plugin = new PluginClass(form, config, this);
        await plugin.init();
        this._pluginInstances.set(plugin.constructor.name, plugin);
        this.logger.debug(`Plugin "${name}" initialized`);
      } catch (error) {
        this._initErrors.push({ plugin: name, error });
        this.logger.error(`Failed to initialize plugin: ${name}`, error);
      }
    }

    if (this._initErrors.length > 0) {
      this.logger.warn(
        `${this.constructor.name} initializing with ${this._initErrors.length} plugin error(s)`,
        { failed: this._initErrors.map((e) => e.plugin) }
      );
    }
  }

  getFormHandler() {
    return this.formHandler;
  }

  async getDeletionModalInstance() {
    return this.getDeletionModal();
  }

  async validateForm() {
    return this.formHandler?.validateAll();
  }

  async submitForm() {
    if (!this.formHandler) {
      this.logger.error("Form handler not initialized");
      return;
    }
    await this.formHandler?.submit();
  }
  getFormHandler() {
    return this.formHandler;
  }
  destroy() {
    this._pluginInstances.forEach((plugin) => {
      if (plugin.destroy) plugin.destroy();
    });
    this._pluginInstances.clear();
    this._plugins = [];
    this.formHandler?.destroy();
    this.formHandler = null;

    // ── Tear down feedback service ────────────────────────────────
    this.feedbackService?.registry?.destroy();
    this.feedbackService = null;

    this._isInitialized = false;
    this.logger.debug(`${this.constructor.name} destroyed`);
  }
}
