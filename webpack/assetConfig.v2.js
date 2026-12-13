require("dotenv").config();
const path = require("path");
const webpack = require("webpack");
const { merge } = require("webpack-merge");
const logger = require("./Utils/logger");
const { PATHS } = require("./config/config");
const svgoConfig = require("./config/svgo.config");
const log = logger.createChildLogger("WebpackConfig");
const { isForceEnabled } = require("./Utils/forceCacheHelper");
const { csp, cspFilePath } = require("./optimization/csp");
log.debug(`Is force enabled globally? ${isForceEnabled()}`);

// Webpack Plugins
const SvgSpritePlugin = require("./custom/SvgSpritePlugin");
const ReloadManagerPlugin = require("./custom/ReloadManagerPlugin");
const MiniCssExtractPlugin = require("mini-css-extract-plugin");
const RemoveEmptyScriptsPlugin = require("webpack-remove-empty-scripts");
const CopyPlugin = require("copy-webpack-plugin");
const ShouldWritePlugin = require("./custom/ShouldWritePlugin");
const PhpProcessor = require("./processors/PhpProcessor");
const CustomWatcher = require("./custom/CustomWatcher");
const UpdateHtaccessCspPlugin = require("./custom/UpdateHtaccessCspPlugin");
const RemoveJsForCssOnlyPlugin = require("./custom/RemoveJsForCssOnlyPlugin");
const WebpackReloadHook = require("./custom/WebpackReloadHook");
const WebpackWatcherDebuggerPlugin = require("./custom/webpack-watcher-debugger");
const SuppressWatchpackErrorsPlugin = require("./custom/SuppressWatchpackErrorsPlugin");
const DynamicManifestPlugin = require("./custom/DynamicManifestPlugin");
const CleanOrphanedDiskAssetsPlugin = require("./custom/CleanOrphanedDiskAssetsPlugin");

const ReloadManager = require("./custom/ReloadManager");
const reloadManagerInstance = new ReloadManager(null);

const ImageLoader = require("./custom/ImageLoader");
const imageLoader = new ImageLoader({
  srcBase: path.resolve(process.cwd(), "src/assets/img/"),
  publicBase: path.resolve(process.cwd(), "public/assets/img/"),
  verbose: process.env.NODE_ENV === "development",
  images: [
    "ecommerce/default.png"
    // { pattern: "ecommerce/*.jpg" },
    // { pattern: "products/**/*.{jpg,png,gif,svg}" },
    // {
    //   category: "icons",
    //   files: ["logo.svg", "cart.svg", "user.svg"],
    // },
  ],
  compareContent: true,
  watch: true,
  verbose: process.env.NODE_ENV === "development"
});

const phpProcessorInstance = new PhpProcessor(
  {
    srcDir: path.resolve(process.cwd(), "src/views"),
    outDir: path.resolve(process.cwd(), "App/Views"),
    publicImgDir: path.resolve(process.cwd(), "public/assets/img"),
    publicPathPrefix: "/public/assets/img/",
    srcImgDir: path.resolve(process.cwd(), "src/assets/img"),
    tagAttrKeysToScan: ["src", "href", "xlink:href", "data-src"],
    excludeFiles: [
      "pageTemplate.php",
      "test.php",
      "**/*.js",
      "**/*.html",
      "**/*.htm",
      "backup",
      "backup/**/*",
      "Common/**/*"
    ],
    shouldHashImages: process.env.NODE_ENV === "production"
  },
  reloadManagerInstance
);
const customWatcherInstance = new CustomWatcher(
  {
    watchPaths: [
      path.join(PATHS.SRC, "views", "**", "*.php")
      // path.join(PATHS.SRC, "assets", "css", "**", "*.{css,scss,sass}"),
      // path.join(PATHS.SRC, "assets", "img", "icons", "*.svg"),
    ],
    exclude: ["src/views/pageTemplate.php", "src/views/test.php", "src/views/**/*.js", "backup"],
    disableWatch: false
  },
  phpProcessorInstance,
  reloadManagerInstance
);
const optimization = require("./optimization/optimisation");
const assetsEntries = require("./entries/assetsEntries");
const { assetsRules } = require("./module/modules");

const svgSpritePluginInstance = new SvgSpritePlugin({
  inputDir: path.resolve(process.cwd(), "src/assets/img/iconSprite"),
  outputFile: "img",
  filename: "icons-sprite.svg",
  svgoConfig: svgoConfig
});
const reloadManagerPluginInstance = new ReloadManagerPlugin(reloadManagerInstance);

const shouldWritePlugin = new ShouldWritePlugin({ log: false });

const entries = {
  "css/librairies/librairy": path.resolve(process.cwd(), "src/assets/css/librairies/librairy.sass"),
  "js/librairies/librairy": path.resolve(process.cwd(), "src/assets/js/librairies/librairy")
};

const finalEntries = merge(assetsEntries, { entry: entries });
const devServer = require("./devServer/devServer.v2")(
  csp,
  shouldWritePlugin,
  reloadManagerInstance,
  phpProcessorInstance,
  customWatcherInstance
);
// --- Cleanup Handler ---
const handleExit = () => {
  log.info("Initiating graceful shutdown...");
  customWatcherInstance.close();
  reloadManagerInstance.cleanup();
  process.exit(0);
};
const isProduction = process.env.NODE_ENV === "production";
process.on("SIGINT", handleExit);
process.on("SIGTERM", handleExit);

const assetParams = {
  output: {
    path: PATHS.PUBLIC + `${path.sep}assets`,
    chunkFilename: "js/lazy/[name].js",
    filename: "[name].js",
    assetModuleFilename: "img/[name][ext][query]",
    publicPath: PATHS.ASSET_PATH,
    clean: true
  },

  devServer: devServer,
  optimization: optimization,

  plugins: [
    new SuppressWatchpackErrorsPlugin(),
    new WebpackWatcherDebuggerPlugin(),
    new MiniCssExtractPlugin({
      filename: "[name].css",
      chunkFilename: "css/lazy/[name].css"
    }),
    new RemoveEmptyScriptsPlugin(),
    reloadManagerPluginInstance,
    imageLoader,
    new WebpackReloadHook(reloadManagerInstance, devServer, {
      svgSpriteAssetPathInWebpack: "img/icons-sprite.svg",
      cssOutputDirRelativeToWebpackOutput: "css",
      webpackOutputPath: PATHS.PUBLIC + `${path.sep}assets`
    }),
    svgSpritePluginInstance,
    new UpdateHtaccessCspPlugin({ csp: csp, cspFilePath: cspFilePath }),
    new RemoveJsForCssOnlyPlugin(),
    new CopyPlugin({
      patterns: [
        {
          from: "src/.htaccess",
          to: PATHS.PUBLIC,
          noErrorOnMissing: true,
          globOptions: { ignore: ["*.DS_Store"] }
        },
        {
          from: "src/index.php",
          to: PATHS.PUBLIC,
          noErrorOnMissing: true,
          globOptions: { ignore: ["*.DS_Store"] }
        },
        {
          from: "src/.well-known",
          to: path.join(PATHS.PUBLIC, ".well-known"),
          noErrorOnMissing: true,
          globOptions: { ignore: ["*.DS_Store"] }
        }
      ]
    }),
    shouldWritePlugin,
    new CleanOrphanedDiskAssetsPlugin({
      outputPath: PATHS.PUBLIC + `${path.sep}assets`,
      shouldWritePlugin: shouldWritePlugin,
      keep: [
        /(^|\/)img\/icons-sprite\.svg$/, // conditionally emitted by SvgSpritePlugin, not every build
        /^img\//, // preserve images copied by PhpProcessor (e.g. img/ecommerce/*) — not emitted via webpack, so would be deleted as orphaned otherwise
        /^\.htaccess$/,
        /^index\.php$/,
        /^\.well-known\//
      ]
    }),
    new DynamicManifestPlugin({
      fileName: "../../App/assets.json",
      shouldWritePlugin: shouldWritePlugin
    }),

    new webpack.ProvidePlugin({
      $: "jquery",
      jQuery: "jquery"
    })
  ].filter(Boolean)
};

exports.assetsConfig = merge({ entry: finalEntries.entry }, assetParams, assetsRules);
