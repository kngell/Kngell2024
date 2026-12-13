// config/config.js
const path = require("path");

function ext(fileName) {
  let regex = new RegExp("[^.]+$");
  let extension = fileName.match(regex);
  return extension ? extension[0] : ""; // Add a check for null match
}

const HOST = "";
const PATHS = {
  PUBLIC: path.resolve(process.cwd(), "public"),
  // ASSET_PATH should be a consistent web-friendly URL path, relative to the root of your dev server
  // This is the public URL path where your compiled/copied assets will be accessed from
  ASSET_PATH: "/public/assets/", // Corrected: Use forward slashes
  APP: path.resolve(process.cwd(), "App"),
  SRC: path.resolve(process.cwd(), "src"),
  // URL_ASSET: "https://localhost/public/assets/img/", // This might not be needed if ASSET_PATH is used consistently
};

module.exports = {
  ext,
  PATHS,
};
