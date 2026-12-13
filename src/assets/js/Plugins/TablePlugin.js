import BrowserLogger from "js/core/utils/BrowserLogger";
import TableListInitializer from "js/components/List/TableListInitializer";

/**
 * TablePlugin — wires tables that live inside an entity manager's DOM
 * (e.g. the stock_movement table inside the stock-event form) so they
 * share the page's FeedbackService and lifecycle.
 *
 * Delegates to TableListInitializer — no duplicated buildConfig, no
 * competing TableManager instantiation path.
 */
export default class TablePlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config || {};
    this.manager = manager;
    this.logger = new BrowserLogger("TablePlugin");
    this._initialized = false;
  }

  async init() {
    if (this._initialized) return this;

    const selector = this.config.tableSelector;
    if (!selector) {
      this.logger.error("TablePlugin requires config.tableSelector");
      return this;
    }
    let scope = null;
    if (this.config.scopeSelector) {
      scope = this.form?.querySelector(this.config.scopeSelector) ?? null;
      if (!scope) {
        this.logger.warn(
          `scopeSelector "${this.config.scopeSelector}" not found in form — falling back to form`
        );
      }
    }
    scope ??= this.form ?? document;

    const table = scope.querySelector(selector);
    if (!table) {
      this.logger.debug(
        `No table "${selector}" found in scope "${this.config.scopeSelector ?? "(form)"}" — TablePlugin is a no-op`
      );
      return this;
    }

    const managedBy = this.config.managedByKey ?? "table-plugin";
    if (table.dataset.managedBy && table.dataset.managedBy !== managedBy) {
      this.logger.warn(
        `Table "${selector}" already managed by "${table.dataset.managedBy}" — skipping`
      );
      return this;
    }
    table.dataset.managedBy = managedBy;

    if (TableListInitializer.getManager(table)) {
      this.logger.warn(`Table "${selector}" already initialized — page FeedbackService not shared`);
      this._initialized = true;
      return this;
    }

    TableListInitializer.initFromDOM({
      scope,
      managerOptions: { feedbackService: this.manager?.feedbackService }
    });

    this.logger.success(
      `Table "${selector}" wired via TablePlugin (managed-by: ${managedBy}, scope: ${this.config.scopeSelector ?? "form"})`
    );
    this._initialized = true;
    return this;
  }

  getTableManager() {
    let scope = null;
    if (this.config.scopeSelector) {
      scope = this.form?.querySelector(this.config.scopeSelector) ?? null;
    }
    scope ??= this.form ?? document;
    const table = scope.querySelector(this.config.tableSelector);
    return table ? TableListInitializer.getManager(table) : null;
  }

  destroy() {
    this._initialized = false;
  }
}
