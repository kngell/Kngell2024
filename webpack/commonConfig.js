const { alias } = require("./alias/alias");
const path = require("path");
const webpack = require("webpack");
const fs = require("fs");
const logger = require("./Utils/logger");
logger.createChildLogger("CommonConfig");

const userInfo = process.env.USER || process.env.USERNAME;
const cacheDir = path.resolve(process.cwd(), ".temp_cache");

try {
  if (!fs.existsSync(cacheDir)) {
    fs.mkdirSync(cacheDir, { recursive: true, mode: 0o777 });
  }

  // Test write permissions
  const testFile = path.join(cacheDir, `test-${Date.now()}.txt`);
  fs.writeFileSync(testFile, "test");
  fs.unlinkSync(testFile);
  logger.info(`✅ Cache directory is writable: ${cacheDir}`);
} catch (e) {
  logger.error(`❌ Cache directory not writable: ${cacheDir}`, e);
}

const isDevServer = process.env.npm_lifecycle_event === "serve";

logger.debug(`🔧 Webpack Configuration:`);
logger.debug(`📦 Mode: ${isDevServer ? "dev server" : "build"}`);
logger.debug(`📦 Cache type: filesystem`);
logger.debug(`📦 Cache directory: ${cacheDir}`);

const commonConfig = {
  mode: process.env.NODE_ENV || "development",
  devtool: "source-map", //isDevServer ? "eval-cheap-module-source-map" : "source-map",
  resolve: {
    alias: alias,
    extensions: [".js", ".json", ".scss", ".css"],
    symlinks: true
  },
  target: "web",
  stats: {
    errorDetails: true
  },
  // CACHE CONFIGURATION - at root level
  cache: {
    type: "filesystem",
    cacheDirectory: cacheDir,
    buildDependencies: {
      config: [__filename]
    },
    version: "1.0.0",
    name: `webpack-cache-${userInfo}`,
    store: "pack",
    compression: false,
    idleTimeout: 60000,
    idleTimeoutForInitialStore: 0
  },
  snapshot: {
    managedPaths: [path.resolve(process.cwd(), "node_modules")],
    immutablePaths: [],
    module: {
      timestamp: true,
      hash: process.env.NODE_ENV === "production"
    },
    resolve: {
      timestamp: true,
      hash: process.env.NODE_ENV === "production"
    },
    resolveBuildDependencies: {
      timestamp: true,
      hash: process.env.NODE_ENV === "production"
    },
    buildDependencies: {
      timestamp: true,
      hash: process.env.NODE_ENV === "production"
    }
  },

  context: path.resolve(process.cwd()),
  performance: {
    hints: false
  },
  plugins: [
    new webpack.DefinePlugin({
      "process.env.DEBUG_PLUGINS": JSON.stringify("true")
    })
  ].filter(Boolean)
};

module.exports = {
  commonConfig
};
