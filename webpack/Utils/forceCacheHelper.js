require("dotenv").config();
const fs = require("fs");
const path = require("path");

/**
 * Loads cache data from a JSON file.
 * @param {string} cacheFile - The path to the cache file.
 * @returns {Object} The parsed cache data, or an empty object if file not found or parsing fails.
 */
function loadCache(cacheFile) {
  try {
    if (fs.existsSync(cacheFile)) {
      const json = fs.readFileSync(cacheFile, "utf8");
      // Ensure the parsed data is an object, default to empty if null/undefined/non-object
      const data = JSON.parse(json);
      return typeof data === "object" && data !== null ? data : {};
    }
  } catch (error) {
    // Log the error for debugging, but still return empty cache to avoid crash
    console.warn(`[CacheHelper] Failed to load cache from ${cacheFile}: ${error.message}`);
  }
  return {};
}

/**
 * Saves cache data to a JSON file.
 * @param {string} cacheFile - The path to the cache file.
 * @param {Object} data - The data object to save.
 */
function saveCache(cacheFile, data) {
  try {
    const dir = path.dirname(cacheFile);
    if (!fs.existsSync(dir)) {
      fs.mkdirSync(dir, { recursive: true, mode: 0o775 });
    }
    fs.writeFileSync(cacheFile, JSON.stringify(data, null, 2), "utf8");
  } catch (error) {
    console.error(`[CacheHelper] Failed to save cache to ${cacheFile}: ${error.message}`);
    console.error(`[CacheHelper] Error code: ${error.code}, Error errno: ${error.errno}`);
  }
}

// Reads force flag from CLI args or env
function isForceEnabled() {
  return process.argv.includes("--force") || process.env.FORCE === "1";
}

module.exports = {
  loadCache,
  saveCache,
  isForceEnabled,
};
