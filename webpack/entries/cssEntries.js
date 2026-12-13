const path = require("path");
const root = process.cwd();

module.exports = {
  entry: {
    "css/frontend/main/main": {
      import: [path.resolve(root, "src/assets/css/frontend/main/main.sass")]
      // dependOn: "css/librairies/librairy"
    },
    "css/frontend/ecommerce/pages/shopping-cart": {
      import: [
        path.resolve(root, "src/assets/css/frontend/ecommerce/pages/shopping-cart-page/_index.scss")
      ]
      // dependOn: "css/librairies/librairy"
    },
    "css/frontend/ecommerce/pages/checkout": {
      import: [
        path.resolve(root, "src/assets/css/frontend/ecommerce/pages/checkout-page/_index.scss")
      ]
      // dependOn: "css/librairies/librairy"
    },
    "css/frontend/ecommerce/pages/markup": {
      import: [
        path.resolve(root, "src/assets/css/frontend/ecommerce/pages/checkout-page/example.scss")
      ]
      // dependOn: "css/librairies/librairy"
    },
    //BACKEND **********
    "css/backend/admin/admin": {
      import: [path.resolve(root, "src/assets/css/backend/admin/admin.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/contact": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_contact.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/table-list": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_table_list.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/product": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_product.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/warehouse": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_warehouse.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/stock-event": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_stock-event.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/confirm-deletion": {
      import: [path.resolve(root, "src/assets/css/backend/admin/modals/_confirm-deletion.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/hero-section": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_hero-section.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/small-banner-section": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_small-banner-section.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/category": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_category.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/content-block": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_content_block.scss")]
      // dependOn: "css/librairies/librairy"
    },
    "css/backend/admin/pages/footer-page": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_footer.scss")]
      // dependOn: "css/librairies/librairy"
    },

    "css/backend/admin/pages/input": {
      import: [path.resolve(root, "src/assets/css/backend/admin/pages/_input.scss")]
      // dependOn: "css/librairies/librairy"
    }
  }
};
