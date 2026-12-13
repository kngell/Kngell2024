import TableManager from "js/components/List/TableManager";
import BrowserLogger from "js/core/utils/BrowserLogger";

/**
 * TableListInitializer — pure initialization logic. No auto-init.
 *
 * Consumers:
 *   - TableList (page bootstrap): calls initFromDOM() on DOMContentLoaded.
 *   - TablePlugin (entity-manager plugin): calls initFromDOM({ scope,
 *     managerOptions }) after the page's manager is ready, to wire tables
 *     with the shared FeedbackService.
 */
export default class TableListInitializer {
  static _instances = new WeakMap();

  /**
   * @param {object} [options]
   * @param {Document|HTMLElement} [options.scope]         — search root (default: document)
   * @param {object}               [options.managerOptions] — forwarded to TableManager
   */
  static initFromDOM(options = {}) {
    const scope = options.scope ?? document;
    const managerOptions = options.managerOptions ?? {};

    const tables = scope.querySelectorAll(".table[data-table-type]");

    tables.forEach((table) => {
      if (TableListInitializer._instances.has(table)) return;
      if (table.dataset.tableInitialized === "true") return;

      const config = TableListInitializer.buildConfig(table);
      const logger = new BrowserLogger(`${config.entityDisplayName}TableMain`);

      logger.debug(`Initializing ${config.entityDisplayName} table`);

      const manager = new TableManager(config, {
        tableElement: table,
        ...managerOptions
      });
      TableListInitializer._instances.set(table, manager);
      table.dataset.tableInitialized = "true";
    });
  }

  static buildConfig(table) {
    const tableType = table.dataset.tableType;
    const entityName = table.dataset.entityName || tableType;
    const entityDisplayName =
      table.dataset.entityDisplayName || entityName.charAt(0).toUpperCase() + entityName.slice(1);
    const entityNamePlural = table.dataset.entityNamePlural || `${entityName}s`;

    return {
      tableType,
      entityName,
      entityDisplayName,
      entityNamePlural,
      idAttribute: `data-${entityName}-id`,
      checkboxName: `${entityNamePlural}[]`,
      emptyStateConfig: {
        title: table.dataset.emptyTitle || `No ${entityNamePlural} found`,
        message: table.dataset.emptyMessage || `Get started by adding your first ${entityName}`,
        actionUrl: table.dataset.emptyActionUrl || "#",
        actionText: table.dataset.emptyActionText || `Add ${entityDisplayName}`
      }
    };
  }

  static getManager(tableElement) {
    return TableListInitializer._instances.get(tableElement) || null;
  }

  static destroyTable(tableElement) {
    const manager = TableListInitializer._instances.get(tableElement);
    if (!manager) return;
    manager.destroy?.();
    TableListInitializer._instances.delete(tableElement);
    delete tableElement.dataset.tableInitialized;
  }
}
