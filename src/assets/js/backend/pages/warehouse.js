import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";
import ActionPlugin from "js/Plugins/ActionPlugin";

const config = {
  entityKey: "warehouse",
  entityLabel: "Warehouse",
  validationRulesMatch: "warehouseRules",
  formIdSelector: "#warehouse-form-id",
  validationRules: "warehouseRules",
  flash: { selector: "#warehouse-form-id", containerClass: "flash-container warehouse-flash" },
  hooks: {
    afterConstruct: (manager) => {
      manager.registerPlugin(ActionPlugin, {});
    }
  }
};

class Warehouse extends EntityFormManager {
  constructor(options = {}) {
    super(config, options);
  }
}

initEntityFormManager(Warehouse, {}, "warehouseMainInstance");
export default Warehouse;
