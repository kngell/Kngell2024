import FooterManager from "js/components/Managers/FooterManager";

const FOOTER_CONFIG = {
  flash: {
    selector: ".footer-page__content-bis",
    containerClass: "flash-container footer-flash",
    position: "prepend",
    durations: { success: 5000, error: 0, warning: 5000, info: 4000 },
    autoHide: true,
    dismissible: true,
    showIcon: true,
    showProgress: true,
    pauseOnHover: true
  },
  notification: {
    containerId: "app-notifications",
    position: "top-right"
  },
  channelStrategy: "flash", // 'flash' | 'notification' | 'auto'
  processors: {
    enabled: true,
    notification: { enabled: true, config: { permanentErrors: true } },
    redirect: {
      enabled: true,
      config: {
        redirectOnInsert: false,
        redirectOnUpdate: false,
        redirectOnDelete: false,
        operationDelays: { insert: 0, update: 0, delete: 0 }
      }
    }
  }
};

const initFooterManager = () => {
  if (!window.footerManagerInstance) {
    window.footerManagerInstance = new FooterManager({
      ...FOOTER_CONFIG
    });
    window.footerManagerInstance.init();
  }
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initFooterManager);
} else {
  initFooterManager();
}

export default FooterManager;
