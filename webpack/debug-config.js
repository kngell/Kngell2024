// webpack/debug-config.js
const { commonConfig } = require("./commonConfig");

console.log("\n🔍 DEBUG: Webpack Final Configuration");
console.log("=====================================");
console.log("Cache config:", JSON.stringify(commonConfig.cache, null, 2));

// Check if any plugins might be modifying cache
if (commonConfig.plugins) {
  console.log("\nPlugins count:", commonConfig.plugins.length);
  commonConfig.plugins.forEach((plugin, index) => {
    if (plugin && plugin.constructor) {
      console.log(`Plugin ${index}: ${plugin.constructor.name}`);
    }
  });
}

module.exports = commonConfig;
