import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";
import ProductComponentsManager from "js/backend/pages/products-save/Managers/ProductComponentsManager";
import VariationHandler from "js/backend/pages/products-save/Handlers/VariationHandler";
import CardActionHandler from "js/components/cardAction/CardActionHandler";

let componentsManager = null;

const config = {
  entityKey: "product",
  entityLabel: "Product",
  validationRulesMatch: "product",
  formIdSelector: "#product-form",
  validationRules: "productRules",
  flash: {
    selector: ".product__body",
    durations: { success: 3000, error: 0, warning: 5000, info: 4000 }
  },

  baseOptions: {},

  hooks: {
    afterInit: async (manager) => {
      try {
        manager.logger.debug("Initializing ProductComponentsManager...");
        componentsManager = new ProductComponentsManager();
        await componentsManager.initialize();
        manager.logger.debug("ProductComponentsManager initialized successfully");
        new CardActionHandler();
        new VariationHandler();
      } catch (error) {
        manager.logger.error("Failed to initialize ProductComponentsManager:", error);
      }
    },

    onSuccess: (result, manager) => {
      if (manager.options.resetOnSuccess && result.operation === "insert") {
        componentsManager?.reset?.();
        manager.logger.debug("ProductComponentsManager reset");
      }
    },

    onDestroy: () => {
      try {
        componentsManager?.destroy();
      } catch (error) {
        console.warn("Error destroying ProductComponentsManager:", error);
      }
      componentsManager = null;
    }
  }
};

class ProductSaveMain extends EntityFormManager {
  constructor(options = {}) {
    super(config, options);
  }

  getComponentsManager() {
    return componentsManager;
  }
}

initEntityFormManager(ProductSaveMain, {}, "productMainInstance");
export default ProductSaveMain;
