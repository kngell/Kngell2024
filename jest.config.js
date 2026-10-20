const path = require("path");

const alias = (...segments) => path.resolve(process.cwd(), ...segments) + "/$1";

module.exports = {
  testEnvironment: "jsdom",
  moduleNameMapper: {
    "^corejs/(.*)$": alias("src", "assets", "js", "core"),
    "^img/(.*)$": alias("src", "assets", "img"),
    "^fonts/(.*)$": alias("src", "assets", "fonts"),
    "^views/(.*)$": alias("src", "views"),
    "^js/(.*)$": alias("src", "assets", "js"),
    "^css/(.*)$": alias("src", "assets", "css"),
    "^src/(.*)$": alias("src"),
    "^public/(.*)$": alias("public"),
    "^App/(.*)$": alias("App")
  }
};
