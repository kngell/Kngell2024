//Flash Config
flash: {
selector: `.${entityKey}-form`,
containerClass: `flash-container ${entityKey}-flash`,
durations: { success: 3000, error: 0, warning: 5000, info: 4000 },
...flash
}
//New Page
import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";

const config = {
entityKey: "your-entity",
entityLabel: "Your Entity",
validationRulesMatch: "yourEntity",
formIdSelector: "#your-entity-form",
validationRules: "yourEntityRules",
flash: { selector: ".your-entity\_\_body" }
};

class YourEntityMain extends EntityFormManager {
constructor(options = {}) {
super(config, options);
}
}

initEntityFormManager(YourEntityMain, {}, "yourEntityMainInstance");
export default YourEntityMain;

import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";
import ProductComponentsManager from "js/backend/pages/products-save/Managers/ProductComponentsManager";
import VariationHandler from "js/backend/pages/products-save/Handlers/VariationHandler";
import CardActionHandler from "js/components/cardAction/CardActionHandler";
import ActionPlugin from "js/Plugins/ActionPlugin";
import CustomSelectPlugin from "js/Plugins/CustomSelectPlugin";
import DropzonePlugin from "js/Plugins/DropzonePlugin";
import RadioOptionsPlugin from "js/Plugins/RadioOptionsPlugin";
import ToggleSwitchPlugin from "js/Plugins/ToggleSwitchPlugin";

let componentsManager = null;

const config = {
entityKey: "product",
entityLabel: "Product",
validationRulesMatch: "product",
formIdSelector: "#product-form",
validationRules: "productRules",
flash: {
selector: ".product\_\_body",
durations: { success: 3000, error: 0, warning: 5000, info: 4000 }
},
baseOptions: {
resetOnSuccess: true, // ← replace the dead enable* flags
resetCustomSelectsOnSuccess: true
},
hooks: {
afterConstruct: (manager) => {
manager.registerPlugin(ActionPlugin, {});
manager.registerPlugin(CustomSelectPlugin, {
getCustomSelectConfigs: () => manager.getCustomSelectConfigs()
});
manager.registerPlugin(DropzonePlugin, {});
manager.registerPlugin(RadioOptionsPlugin, {});
manager.registerPlugin(ToggleSwitchPlugin, {});
},
getCustomSelectConfigs: () => [
// populate as needed for the product form
],
afterInit: async (manager) => { /* unchanged _/ },
onSuccess: (result, manager) => { /_ unchanged _/ },
onDestroy: () => { /_ unchanged \*/ }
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
