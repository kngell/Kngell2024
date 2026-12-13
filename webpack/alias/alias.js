const path = require("path");

/**
 * Alias
 * ================================================
 */
exports.alias = {
  corejs: path.resolve(process.cwd(), "src", "assets", "js", "core"),
  // corecss: path.resolve(process.cwd(), "src", "assets", "css", "core"), // Removed as directory does not exist
  img: path.resolve(process.cwd(), "src", "assets", "img"),
  fonts: path.resolve(process.cwd(), "src", "assets", "fonts"),
  views: path.resolve(process.cwd(), "src", "views"),
  entries: path.resolve(process.cwd(), "webpack", "entries"),
  js: path.resolve(process.cwd(), "src", "assets", "js"),
  css: path.resolve(process.cwd(), "src", "assets", "css"),
  src: path.resolve(process.cwd(), "src"),
  public: path.resolve(process.cwd(), "public"),
  App: path.resolve(process.cwd(), "App"),
  "./locale": "moment/locale",
  jquery: "jquery",
};
