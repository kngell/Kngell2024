const path = require("path");
const { ASSET_PATH, ext } = require("../config/config");
const { php, img, js, sass, font, css, custom_scripts } = require("./rules");

// const path = require("path");
// const { ASSET_PATH, ext } = require("../config/config");
// const { php, phpImg, img, js, sass, font, css, custom_scripts } = require("./rules");

exports.viewRules = {
  module: {
    generator: {
      asset: {
        filename: "[name][ext]",
        publicPath: ASSET_PATH,
        outputPath: (url) => {
          const filepath = path.dirname(url.filename).split("/").slice(2).join("/");
          if (ext(url.filename) === "php") {
            return `${filepath}/`;
          }
          return "../.." + path.resolve(__dirname, ASSET_PATH + filepath);
        },
      },
    },
    rules: [php],
  },
  // For Webpack 5+ (optional)
  experiments: {
    topLevelAwait: true,
  },
};

exports.assetsRules = Object.assign({
  module: {
    rules: [
      img, // Use the correct rule object directly
      js,
      sass,
      font,
      css,
      custom_scripts,
      // ...
    ],
  },
});
