import EntityFormManager from "js/components/Managers/EntityFormManager";
import { initEntityFormManager } from "js/components/Managers/Initialization/initEntityFormManager";

const config = {
  entityKey: "hero",
  entityLabel: "Hero",
  validationRulesMatch: "hero",
  formIdSelector: "#hero-form",
  validationRules: "heroRules",
  flash: { selector: ".hero-form", containerClass: "flash-container hero-flash" }
};

class HeroMain extends EntityFormManager {
  constructor(options = {}) {
    super(config, options);
  }
}

initEntityFormManager(HeroMain, {}, "heroMainInstance");
export default HeroMain;
