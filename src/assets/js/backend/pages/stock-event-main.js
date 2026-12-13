import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";
import CustomSelectPlugin from "js/Plugins/CustomSelectPlugin";
import ActionPlugin from "js/Plugins/ActionPlugin";
import CollectionRowPlugin from "js/Plugins/CollectionRowPlugin";
import TablePlugin from "js/Plugins/TablePlugin";

const config = {
  entityKey: "stock-event",
  entityLabel: "Stock Event",
  validationRulesMatch: "stockEvent",
  formIdSelector: "#stock-event-receipt-form-id",
  validationRules: "stockEventRules",
  listFields: ["movements"],
  flash: { selector: ".stock-event__body" },

  processors: {
    enabled: true,
    notification: { enabled: true, config: { permanentErrors: true } },
    redirect: {
      enabled: true,
      config: {
        redirectOnInsert: true,
        redirectOnUpdate: true,
        redirectOnDelete: false,
        operationDelays: { insert: 0, update: 0, delete: 0 }
      }
    }
  },

  baseOptions: {
    enableCustomSelect: true,
    resetCustomSelectsOnSuccess: true
  },

  hooks: {
    // Inject the plugin via config so EntityFormManager stays generic.
    afterConstruct: (manager) => {
      manager.registerPlugin(ActionPlugin, {});
      manager.registerPlugin(CustomSelectPlugin, {
        getCustomSelectConfigs: () => manager.getCustomSelectConfigs(),
        resetOnSuccess: manager.options.resetCustomSelectsOnSuccess ?? true
      });

      manager.registerPlugin(CollectionRowPlugin, {
        // Selectors
        draftAreaSelector: "[data-movements-draft]",
        addSlotSelector: '[data-movement-slot="add"]',
        committedRowSelector: '[data-movement-slot="committed"]',
        committedRowTemplateSelector: "#movement-committed-row-template",
        commitButtonSelector: "[data-commit-add-slot]",
        removeButtonSelector: "[data-remove-draft-row]",

        // Index handling
        indexPlaceholder: "__INDEX__",
        indexAttribute: "data-movement-index",

        // Confirmation
        confirmRemove: "Discard this line?",

        // Field mapping
        fields: {
          product: {
            hiddenName: "product_id",
            displaySelector: "[data-product-trigger] .text",
            triggerSelector: "[data-product-trigger]",
            displayAttribute: "data-has-value",
            placeholderText: "Search by name or SKU..."
          },
          quantity: { hiddenName: "quantity" },
          condition: { hiddenName: "item_condition" },
          variant: { hiddenName: "variant_id" }
        }
      });
      manager.registerPlugin(TablePlugin, {
        tableSelector: '.table[data-table-type="stock_movement"]',
        scopeSelector: "[data-movements-region]",
        managedByKey: "stock-event"
      });
    },

    getCustomSelectConfigs: () => [
      {
        selector: ".input-field.custom-select",
        dataSource: "/admin/product-search/search",
        placeholder: "Search by name or SKU...",
        fieldName: "product_id",
        pageSize: 20,
        enableSearch: true,
        enableInfiniteScroll: true
      }
    ]
  }
};

class StockEventMain extends EntityFormManager {
  constructor(options = {}) {
    super(config, options);
  }
}

initEntityFormManager(StockEventMain, {}, "StockEventMainInstance");
export default StockEventMain;
