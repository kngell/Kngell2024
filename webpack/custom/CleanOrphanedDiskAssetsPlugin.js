const fs = require("fs");
const path = require("path");
const logger = require("../Utils/logger");

/**
 * webpack's built-in `output.clean` only cleans the filesystem the compiler is actively
 * writing to. Under webpack-dev-server/webpack-dev-middleware, that's an in-memory
 * filesystem — NOT the real output directory on disk. `devMiddleware.writeToDisk` (often
 * filtered through something like ShouldWritePlugin) is a separate side-channel that copies
 * matching in-memory files to real disk on emit, but it only ever writes; it never removes
 * files that are no longer part of the current compilation. Over a long dev session
 * (especially one involving splitChunks/cacheGroups changes, which can rename or
 * reorganize output files build to build), stale real files accumulate on disk with no
 * automatic cleanup.
 *
 * This plugin closes that gap: after every emit, it walks the real output directory and
 * deletes any file that (a) is within this plugin's managed scope (via shouldWritePlugin,
 * so it only touches files this same pipeline is responsible for), (b) isn't explicitly
 * excluded via `keep`, and (c) is not present in the current compilation's asset list.
 *
 * Not needed for a plain `webpack build` (no dev server) — there, compiler.outputFileSystem
 * IS the real disk, so the native `output.clean` already handles this correctly on its own.
 */
class CleanOrphanedDiskAssetsPlugin {
  constructor({ outputPath, shouldWritePlugin = null, keep = [] } = {}) {
    if (!outputPath) {
      throw new Error("CleanOrphanedDiskAssetsPlugin requires an `outputPath` option");
    }
    this.outputPath = outputPath;
    this.shouldWritePlugin = shouldWritePlugin;
    this.keep = keep; // array of RegExp tested against the path relative to outputPath (forward-slash normalized)
    this.log = logger.createChildLogger("CleanOrphanedDiskAssets");
  }

  apply(compiler) {
    compiler.hooks.afterEmit.tapAsync("CleanOrphanedDiskAssetsPlugin", (compilation, callback) => {
      try {
        if (!fs.existsSync(this.outputPath)) {
          return callback();
        }

        // compilation.assets is keyed by path relative to output.path, e.g. "js/frontend/main/main.js"
        const currentAssetPaths = new Set(Object.keys(compilation.assets));

        const diskFiles = this.walk(this.outputPath);
        let removedCount = 0;

        for (const fullPath of diskFiles) {
          const relPath = path.relative(this.outputPath, fullPath).split(path.sep).join("/");

          if (this.keep.some((pattern) => pattern.test(relPath))) {
            continue;
          }

          if (this.shouldWritePlugin && !this.shouldWritePlugin.shouldWrite(fullPath)) {
            continue;
          }

          if (!currentAssetPaths.has(relPath)) {
            fs.unlinkSync(fullPath);
            removedCount++;
            this.log.debug(`🗑️  Removed orphaned asset: ${relPath}`);
          }
        }

        if (removedCount > 0) {
          this.log.info(`Cleaned ${removedCount} orphaned file(s) from ${this.outputPath}`);
        }

        callback();
      } catch (err) {
        this.log.error("Failed to clean orphaned disk assets", err);
        callback();
      }
    });
  }

  walk(dir) {
    let results = [];
    const entries = fs.readdirSync(dir, { withFileTypes: true });
    for (const entry of entries) {
      const fullPath = path.join(dir, entry.name);
      if (entry.isDirectory()) {
        results = results.concat(this.walk(fullPath));
      } else {
        results.push(fullPath);
      }
    }
    return results;
  }
}

module.exports = CleanOrphanedDiskAssetsPlugin;
