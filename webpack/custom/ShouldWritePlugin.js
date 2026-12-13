const path = require("path");
const logger = require("../Utils/logger");

class ShouldWritePlugin {
  constructor(options = {}) {
    this.plugin = "ShouldWritePlugin";
    this.options = {
      log: false,
      ...options,
    };
  }

  shouldWrite(filePath) {
    const isHotUpdate = /hot-update\./.test(filePath);

    // Always allow images in public/assets/img, even if they're emitted by Webpack
    const isImage = /\.(png|jpe?g|gif|svg|webp|avif)$/.test(filePath);
    const isInImgDir = filePath.includes(path.join("public", "assets", "img"));
    const isPhpImage = isImage && isInImgDir;

    // Block JS emitted into CSS or App/Views
    const isJsInCssOrViews =
      /\.js$/.test(filePath) && /\/(public\/assets\/css|App\/Views)\//.test(filePath);

    if (filePath.endsWith(".php")) {
      if (this.options.log) {
        logger.debug(this.plugin, `✅ ALLOW (PHP file) ${filePath}`);
      }
      return true;
    }

    const shouldWrite = !isHotUpdate && (!isJsInCssOrViews || isPhpImage);

    if (this.options.log) {
      const status = shouldWrite ? "✅ ALLOW" : "❌ SKIP";
      logger.debug(this.plugin, `${status} ${filePath}`);
    }

    return shouldWrite;
  }

  apply(compiler) {
    compiler.shouldWriteToDisk = this.shouldWrite.bind(this);

    if (this.options.log) {
      logger.info(this.plugin, "Initialized");
    }
  }
}

module.exports = ShouldWritePlugin;
