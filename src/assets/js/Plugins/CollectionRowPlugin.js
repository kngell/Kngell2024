export default class CollectionRowPlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.rowManager = null;
    this._dataProcessor = null;
  }

  async init() {
    const { default: DraftRowManager } =
      await import("js/components/StockMovement/DraftRowManager");

    const { default: StockMovementDataProcessor } =
      await import("js/core/processors/Domain/Inventory/StockMovementDataProcessor");

    this._dataProcessor = new StockMovementDataProcessor();

    this.rowManager = new DraftRowManager({
      form: this.form,
      manager: this.manager,
      config: this.config,
      formHandler: this.manager.formHandler
    }).init();

    return this;
  }

  /**
   * Domain data processor: strips the movements.add draft slot from
   * the tree before submission. Invoked by FormDataProcessor after
   * validation.
   */
  getDataProcessor() {
    return (tree) => this._dataProcessor.process(tree);
  }

  destroy() {
    this.rowManager?.destroy();
  }
}
