import TableListInitializer from "js/components/List/TableListInitializer";

/**
 * TableList — page-level bootstrap for tables that are NOT owned by an
 * entity-manager plugin (TablePlugin).
 */
class TableListMain {
  static initFromDOM() {
    TableListInitializer.initFromDOM();
  }

  static buildConfig(table) {
    return TableListInitializer.buildConfig(table);
  }

  static getManager(tableElement) {
    return TableListInitializer.getManager(tableElement);
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", () => TableListMain.initFromDOM());
} else {
  TableListMain.initFromDOM();
}

export default TableListMain;
