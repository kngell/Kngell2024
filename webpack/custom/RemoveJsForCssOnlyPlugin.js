const { createChildLogger } = require("../Utils/logger");

class RemoveJsForCssOnlyPlugin {
  constructor() {
    this.pluginName = "RemoveJsForCssOnlyPlugin";
    this.logger = createChildLogger(this.pluginName);
    this.stats = {
      totalAssetsProcessed: 0,
      jsFilesRemoved: 0,
      hotUpdateFilesSkipped: 0,
    };
  }

  apply(compiler) {
    compiler.hooks.thisCompilation.tap(this.pluginName, (compilation) => {
      compilation.hooks.processAssets.tapPromise(
        {
          name: this.pluginName,
          stage: compiler.webpack.Compilation.PROCESS_ASSETS_STAGE_OPTIMIZE_INLINE,
        },
        async () => {
          this.logger.trace("Starting asset processing");
          const startTime = Date.now();
          const removedAssets = [];

          try {
            const assets = compilation.getAssets();
            this.stats.totalAssetsProcessed = assets.length;
            this.logger.debug(`Processing ${assets.length} assets`);

            for (const { name: assetName } of assets) {
              const isCssJs = assetName.startsWith("css/") && assetName.endsWith(".js");
              const isHotUpdate = assetName.includes("hot-update");

              if (isCssJs) {
                if (!isHotUpdate) {
                  this.logger.trace(`Processing CSS-only JS file`, { assetName });
                  compilation.deleteAsset(assetName);
                  removedAssets.push(assetName);
                  this.stats.jsFilesRemoved++;
                } else {
                  this.logger.trace("Skipping hot-update file", { assetName });
                  this.stats.hotUpdateFilesSkipped++;
                }
              }
            }

            this.logOperationResults(removedAssets, startTime);
          } catch (error) {
            this.logger.error("Error during asset processing", error);
            throw error;
          }
        },
      );
    });
  }

  logOperationResults(removedAssets, startTime) {
    const duration = Date.now() - startTime;

    if (removedAssets.length > 0) {
      this.logger.success(`Removed ${removedAssets.length} CSS-only JS files`, {
        durationMs: duration,
        ...this.stats,
      });
      removedAssets.forEach((file) => this.logger.debug(`Removed asset`, { file }));
    } else {
      this.logger.info("No CSS-only JS files required removal", {
        durationMs: duration,
        ...this.stats,
      });
    }

    this.logger.trace("Performance metrics", {
      assetsPerSecond: this.stats.totalAssetsProcessed / (duration / 1000),
      ...this.stats,
    });
  }
}

module.exports = RemoveJsForCssOnlyPlugin;
