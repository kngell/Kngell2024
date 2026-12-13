export default class CollectionRowPlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.rowManager = null;
    this._dataProcessor = null;
  }

  /**
   * Phase 1 — plugin wiring that does NOT need FormHandler.
   * Safe to run before FormHandler exists.
   */
  async init() {
    const { default: StockMovementDataProcessor } =
      await import("js/core/processors/Domain/Inventory/StockMovementDataProcessor");

    this._dataProcessor = new StockMovementDataProcessor();
    return this;
  }

  async onFormHandlerReady(manager) {
    if (this.rowManager) {
      this.rowManager.destroy();
      this.rowManager = null;
    }
    const { default: DraftRowManager } =
      await import("js/components/StockMovement/DraftRowManager");

    this.rowManager = new DraftRowManager({
      form: this.form,
      manager: manager,
      config: this.config,
      formHandler: manager.getFormHandler()
    }).init();

    return this;
  }

  getDataProcessor() {
    return (tree) => this._dataProcessor.process(tree);
  }

  destroy() {
    this.rowManager?.destroy();
    this.rowManager = null;
  }
}
