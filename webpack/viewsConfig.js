require("dotenv").config();
const { CleanWebpackPlugin } = require("clean-webpack-plugin");

/**
 * Views config
 * =========================================================
 */
exports.viewsConfig = {
  plugins: [
    new CleanWebpackPlugin({
      dry: false,
      // PhpProcessor.syncAllViews() owns generated views and stale-view removal.
      cleanOnceBeforeBuildPatterns: [],
      // Also clean after each build to remove any leftover files
      cleanAfterEveryBuildPatterns: [
        "**/*.js.map", // Clean stale source maps
        "**/lazy/**/*.js" // Clean stale lazy chunks
      ],
      verbose: true
    })
  ]
};
