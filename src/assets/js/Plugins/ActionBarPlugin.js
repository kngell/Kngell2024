export default class ActionBarPlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.instance = null;
  }

  async init() {
    try {
      const AdminActionBar = (await import("js/components/AdminHeaderTop/AdminActionBar")).default;

      // Pure UI – DeletionModal is now owned by ActionPlugin (single source)
      // ActionBarPlugin no longer calls manager.getDeletionModal() – keep for BC if caller passed it
      const deletionModal = this.config.deletionModal || this.manager.deletionModal || null;

      const baseConfig = {
        deletionModal: deletionModal,
        onBeforeDelete: (context) => {
          if (this.manager.onBeforeDelete) {
            return this.manager.onBeforeDelete(context);
          }
          return true;
        },
        onBeforeAdd: (context) => {
          if (this.manager.onBeforeAdd) {
            return this.manager.onBeforeAdd(context);
          }
          return true;
        }
      };

      const config = {
        ...baseConfig,
        ...this.config.actionBarConfig
      };

      this.instance = new AdminActionBar(config).init();

      this.manager.logger.debug("ActionBarPlugin initialized (pure UI, no modal fetch)");
      return this;
    } catch (error) {
      this.manager.logger.error("ActionBarPlugin initialization failed:", error);
      return this;
    }
  }

  getDataProcessor() {
    return (data, formEl) => {
      // Action bar doesn't typically modify data
      return data;
    };
  }

  onFormSuccess(result, context) {
    // Action bar can react to success if needed
    if (this.config.resetOnSuccess && result.operation === "insert") {
      // Any action bar reset logic
    }
  }

  getInstance() {
    return this.instance;
  }

  destroy() {
    if (this.instance) {
      if (this.instance.destroy) {
        this.instance.destroy();
      }
      this.instance = null;
    }
  }
}
