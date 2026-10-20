import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";
import ActionPlugin from "js/Plugins/ActionPlugin";
import CustomSelectPlugin from "js/Plugins/CustomSelectPlugin";

let priceRangeBrackets = null;

const config = {
  entityKey: "category",
  entityLabel: "Category",
  validationRulesMatch: "categoryRules",
  formIdSelector: "#category-frm",
  validationRules: "categoryRules",
  flash: { selector: ".category-frm" },

  baseOptions: {
    enableCustomSelect: true,
    resetCustomSelectsOnSuccess: true
  },

  hooks: {
    afterConstruct: (manager) => {
      // Single ActionPlugin – owns DeletionModal + ModalFeedbackOrchestrator for all surfaces
      manager.registerPlugin(ActionPlugin, {});
      manager.registerPlugin(CustomSelectPlugin, {
        getCustomSelectConfigs: () => manager.getCustomSelectConfigs(),
        resetOnSuccess: manager.options.resetCustomSelectsOnSuccess ?? true
      });
    },

    getCustomSelectConfigs: (manager) => [
      {
        selector: ".input-field.custom-select",
        placeholder: "Select parent category...",
        fieldName: "parent_id",
        onSelect: (value, text) => {
          manager.logger.debug("Parent category selected:", { value, text });
          manager.formHandler?.validateField("parent_id", value);
        }
      }
    ],

    afterInit: async (manager) => {
      try {
        const { default: PriceRangeBrackets } = await import(
          /* webpackChunkName: "price-range" */ "js/components/PriceRange/priceRangeBrackets"
        );
        priceRangeBrackets = new PriceRangeBrackets();
        manager.logger.debug("PriceRangeBrackets initialized successfully");
      } catch (error) {
        manager.logger.warn("Failed to initialize PriceRangeBrackets:", error);
      }
    },

    onDestroy: () => {
      priceRangeBrackets?.destroy();
      priceRangeBrackets = null;
    }
  }
};

class CategoryMain extends EntityFormManager {
  constructor(options = {}) {
    super(config, options);
  }
}

initEntityFormManager(CategoryMain, {}, "categoryMainInstance");
export default CategoryMain;
