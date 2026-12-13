import TablePlugin from "js/Plugins/TablePlugin";
import TableListInitializer from "js/components/List/TableListInitializer";
import TableManager from "js/components/List/TableManager";

jest.mock("js/components/List/TableListInitializer");
jest.mock("js/components/List/TableManager");

describe("TablePlugin", () => {
  let form, manager;

  beforeEach(() => {
    document.body.innerHTML = "";
    jest.clearAllMocks();
    form = document.createElement("form");
    document.body.appendChild(form);
    manager = { feedbackService: { marker: "page-fs" }, _entityKey: "stock-event" };
    TableListInitializer._instances = new WeakMap();
    TableListInitializer.getManager.mockReturnValue(null);
  });

  test("no-op when table absent", async () => {
    const plugin = new TablePlugin(form, { tableSelector: ".missing" }, manager);
    await plugin.init();
    expect(TableListInitializer.initFromDOM).not.toHaveBeenCalled();
  });

  test("delegates to TableListInitializer with page FeedbackService", async () => {
    const table = document.createElement("table");
    table.className = "table";
    table.dataset.tableType = "stock_movement";
    form.appendChild(table);

    const plugin = new TablePlugin(
      form,
      { tableSelector: '.table[data-table-type="stock_movement"]', managedByKey: "stock-event" },
      manager
    );
    await plugin.init();

    expect(TableListInitializer.initFromDOM).toHaveBeenCalledWith({
      scope: expect.anything(),
      managerOptions: { feedbackService: manager.feedbackService }
    });
    expect(table.dataset.managedBy).toBe("stock-event");
  });

  test("skips when table already managed by another plugin", async () => {
    const table = document.createElement("table");
    table.className = "table";
    table.dataset.tableType = "stock_movement";
    table.dataset.managedBy = "other-plugin";
    form.appendChild(table);

    const plugin = new TablePlugin(
      form,
      { tableSelector: '.table[data-table-type="stock_movement"]', managedByKey: "stock-event" },
      manager
    );
    await plugin.init();

    expect(TableListInitializer.initFromDOM).not.toHaveBeenCalled();
  });

  test("skips when TableList already initialized the table", async () => {
    const table = document.createElement("table");
    table.className = "table";
    table.dataset.tableType = "stock_movement";
    form.appendChild(table);

    TableListInitializer.getManager.mockReturnValue({ id: "existing" });

    const plugin = new TablePlugin(
      form,
      { tableSelector: '.table[data-table-type="stock_movement"]' },
      manager
    );
    await plugin.init();

    expect(TableListInitializer.initFromDOM).not.toHaveBeenCalled();
  });
});
