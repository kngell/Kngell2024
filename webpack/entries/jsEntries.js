const path = require("path");
const root = process.cwd();

module.exports = {
  entry: {
    //Home
    "js/frontend/main/main": {
      import: [path.resolve(root, "src/assets/js/frontend/main/main")]
    },
    //checkout
    "js/frontend/ecommerce/pages/checkout": {
      import: [path.resolve(root, "src/assets/js/frontend/ecommerce/pages/CheckoutMain")]
    },

    // Backend
    "js/backend/main/main": {
      import: [path.resolve(root, "src/assets/js/backend/main/main")]
    },
    "js/backend/pages/products-save-main": {
      import: [path.resolve(root, "src/assets/js/backend/pages/products-save/products-save-main")]
    },
    "js/backend/pages/warehouse-main": {
      import: [path.resolve(root, "src/assets/js/backend/pages/warehouse")]
    },
    "js/backend/pages/stock-event-main": {
      import: [path.resolve(root, "src/assets/js/backend/pages/stock-event-main")]
    },
    "js/backend/pages/table-list-main": {
      import: [path.resolve(root, "src/assets/js/backend/pages/table-list-main")]
    },
    "js/backend/pages/hero-main": {
      import: [path.resolve(root, "src/assets/js/backend/pages/hero-main")]
    },
    "js/backend/pages/footer-main": {
      import: [path.resolve(root, "src/assets/js/backend/pages/FooterPage/footer-page-main")],
      dependOn: "js/librairies/librairy"
    },
    "js/backend/pages/content-block-main": {
      import: [path.resolve(root, "src/assets/js/backend/pages/content-block-main")]
    },
    "js/backend/pages/category-main": {
      import: [path.resolve(root, "src/assets/js/backend/pages/category-main")]
    },
    "js/backend/pages/input": {
      import: [path.resolve(root, "src/assets/js/backend/pages/input")]
      // dependOn: "js/librairies/librairy"
    }
  }
};
