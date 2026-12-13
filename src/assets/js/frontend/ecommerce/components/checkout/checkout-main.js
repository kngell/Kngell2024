import CheckoutMain from "./CheckoutMain";

const initCheckout = () => {
  if (!window._checkoutMainInitialized) {
    window._checkoutMainInitialized = true;
    const instance = new CheckoutMain({
      autoSave: true,
      saveDelay: 500,
      resetOnSuccess: false
    });
    instance._init();

    window.CheckoutMain = instance;
  }
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initCheckout);
} else {
  initCheckout();
}
