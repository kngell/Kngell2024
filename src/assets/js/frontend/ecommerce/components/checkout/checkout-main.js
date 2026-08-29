console.log("🔥🔥🔥 CHECKOUT-MAIN.JS IS EXECUTING 🔥🔥🔥");
import CheckoutMain from "./CheckoutMain";

const initCheckout = () => {
  console.log("🚀 initCheckout called");
  if (!window._checkoutMainInitialized) {
    window._checkoutMainInitialized = true;
    const instance = new CheckoutMain({
      autoSave: true,
      saveDelay: 500,
      resetOnSuccess: false
    });
    instance._init();

    window.CheckoutMain = instance;
    console.log("✅ CheckoutMain initialized");
  }
};

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initCheckout);
} else {
  initCheckout();
}
