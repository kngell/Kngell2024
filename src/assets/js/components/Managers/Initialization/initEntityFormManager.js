export function initEntityFormManager(ManagerClass, config, globalKey) {
  const start = () => {
    if (!window[globalKey]) {
      window[globalKey] = new ManagerClass(config);
      window[globalKey]._init();
    }
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", start);
  } else {
    start();
  }
}
