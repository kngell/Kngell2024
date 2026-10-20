import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";
import ProductCard from "js/components/custom-select/product-card";
import CustomSelectPlugin from "js/Plugins/CustomSelectPlugin";

let productCard = null;

const config = {
  entityKey: "content-block",
  entityLabel: "Content Block",
  validationRulesMatch: "contentBlock",
  formIdSelector: "#content-block-frm",
  validationRules: "contentBlockRules",
  flash: { selector: ".content-block__body" },

  baseOptions: {
    enableCustomSelect: true,
    resetCustomSelectsOnSuccess: true
  },

  hooks: {
    afterConstruct: (manager) => {
      manager.registerPlugin(CustomSelectPlugin, {
        getCustomSelectConfigs: () => manager.getCustomSelectConfigs(),
        resetOnSuccess: manager.options.resetCustomSelectsOnSuccess ?? true
      });
    },

    getCustomSelectConfigs: () => [
      {
        selector: ".input-field.custom-select",
        dataSource: "/admin/product-search/search",
        placeholder: "Search by name or SKU...",
        fieldName: "movements[0][product_id]",
        pageSize: 20,
        enableSearch: true,
        enableInfiniteScroll: true
      }
    ],

    // Wire ProductCard after form + plugins are ready. The two communicate
    // purely through document-level custom events (`select:change`,
    // `select:reset`, `select:request-reset`), so either can be used
    // standalone without the other.
    afterInit: () => {
      productCard = new ProductCard(".form-section.product-relationship .form-section__body", {
        customSelectSelector: ".input-field.custom-select",
        fieldName: "product_id",
        emptyTitle: "No product selected",
        emptyMessage: "Select a product to view details"
      });
    },

    onSuccess: (result) => {
      if (result?.operation === "insert") {
        productCard?.clear();
      }
    },

    onDestroy: () => {
      productCard?.destroy();
      productCard = null;
    }
  }
};

class ContentBlockMain extends EntityFormManager {
  constructor(options = {}) {
    super(config, options);
  }
}

initEntityFormManager(ContentBlockMain, {}, "contentBlockMainInstance");
export default ContentBlockMain;
