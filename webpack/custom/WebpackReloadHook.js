const logger = require("../Utils/logger");
const path = require("path");
const fs = require("fs");
const crypto = require("crypto");

// Detect build mode
const isBuildMode =
  process.env.npm_lifecycle_event === "build" ||
  process.env.NODE_ENV === "production" ||
  !process.argv.includes("serve");

class WebpackReloadHook {
  constructor(reloadManagerInstance, devServerInstance = null, options = {}) {
    this.reloadManager = reloadManagerInstance;
    this.devServer = devServerInstance;
    this.initialCompilationDone = false;
    this.log = logger.createChildLogger("WebpackReloadHook");

    this.lastSvgSpriteHash = null;
    this.lastCssHashes = {};
    this.lastJsHashes = {};

    this.svgSpriteAssetPathInWebpack =
      options.svgSpriteAssetPathInWebpack || "img/icons-sprite.svg";
    this.webpackOutputPath =
      options.webpackOutputPath || path.resolve(process.cwd(), "public", "assets");

    this.actualSvgSpriteFilePath = path.join(
      this.webpackOutputPath,
      this.svgSpriteAssetPathInWebpack
    );

    this.cssOutputDirRelativeToWebpackOutput =
      options.cssOutputDirRelativeToWebpackOutput || "assets/css";

    // Cache file for storing hashes between builds
    this.hashCacheFile = path.join(process.cwd(), ".cache/webpack-reload-hash-cache.json");
    this.loadHashCache();

    this.log.debug(`WebpackReloadHook initialized (mode: ${isBuildMode ? "build" : "dev"})`);
  }

  /**
   * Load cached hashes from disk
   */
  loadHashCache() {
    try {
      if (fs.existsSync(this.hashCacheFile)) {
        const cache = JSON.parse(fs.readFileSync(this.hashCacheFile, "utf8"));
        this.lastSvgSpriteHash = cache.svgHash || null;
        this.lastCssHashes = cache.cssHashes || {};
        this.lastJsHashes = cache.jsHashes || {};
        this.log.debug(
          `📦 Loaded hash cache: SVG: ${this.lastSvgSpriteHash ? "✓" : "✗"}, CSS: ${Object.keys(this.lastCssHashes).length} files, JS: ${Object.keys(this.lastJsHashes).length} files`
        );
      }
    } catch (error) {
      this.log.debug("No existing hash cache found");
    }
  }

  /**
   * Save hashes to disk
   */
  saveHashCache() {
    if (isBuildMode) {
      // In build mode, save cache for next build
      try {
        const cacheDir = path.dirname(this.hashCacheFile);
        if (!fs.existsSync(cacheDir)) {
          fs.mkdirSync(cacheDir, { recursive: true });
        }
        fs.writeFileSync(
          this.hashCacheFile,
          JSON.stringify(
            {
              svgHash: this.lastSvgSpriteHash,
              cssHashes: this.lastCssHashes,
              jsHashes: this.lastJsHashes,
              timestamp: Date.now()
            },
            null,
            2
          )
        );
      } catch (error) {
        this.log.debug("Failed to save hash cache:", error.message);
      }
    }
  }

  _hashContent(content) {
    const normalizedContent = (typeof content === "string" ? content : content.toString())
      .replace(/\r\n/g, "\n")
      .trim();
    return crypto.createHash("md5").update(normalizedContent).digest("hex");
  }

  apply(compiler) {
    compiler.hooks.done.tap("WebpackReloadHook", (stats) => {
      if (stats.hasErrors()) {
        this.log.error("Webpack compilation failed. Not triggering reload.");
        return;
      }

      // In build mode, just update cache and skip reload logic
      if (isBuildMode) {
        this.updateCacheInBuildMode(stats);
        return;
      }

      // Dev mode - normal reload logic
      this.handleDevModeReload(stats);
    });
  }

  /**
   * In build mode, just update the cache without triggering reloads
   */
  updateCacheInBuildMode(stats) {
    const compilationAssets = stats.toJson({ assets: true }).assets;
    let hasChanges = false;

    // Update SVG hash
    try {
      if (fs.existsSync(this.actualSvgSpriteFilePath)) {
        const svgContent = fs.readFileSync(this.actualSvgSpriteFilePath);
        const currentHash = this._hashContent(svgContent);

        if (this.lastSvgSpriteHash !== currentHash) {
          hasChanges = true;
          this.lastSvgSpriteHash = currentHash;
        }
      }
    } catch (error) {
      this.log.debug(`Error reading SVG for cache: ${error.message}`);
    }

    // Update CSS hashes
    const cssFilesToMonitor = (compilationAssets || []).filter((asset) => {
      return asset.name.endsWith(".css") && !asset.name.endsWith(".hot-update.css");
    });

    for (const asset of cssFilesToMonitor) {
      const cssFilePathAbsolute = path.join(this.webpackOutputPath, asset.name);

      try {
        if (fs.existsSync(cssFilePathAbsolute)) {
          const cssContent = fs.readFileSync(cssFilePathAbsolute);
          const currentHash = this._hashContent(cssContent);

          if (this.lastCssHashes[asset.name] !== currentHash) {
            hasChanges = true;
            this.lastCssHashes[asset.name] = currentHash;
          }
        }
      } catch (error) {
        this.log.debug(`Error reading CSS for cache: ${error.message}`);
      }
    }

    // Clean up deleted CSS files from cache
    const currentCssFiles = new Set(cssFilesToMonitor.map((a) => a.name));
    for (const cachedFile in this.lastCssHashes) {
      if (!currentCssFiles.has(cachedFile)) {
        delete this.lastCssHashes[cachedFile];
        hasChanges = true;
      }
    }

    // Update JS hashes
    const jsFilesToMonitor = (compilationAssets || []).filter((asset) => {
      return (
        asset.name.endsWith(".js") &&
        !asset.name.endsWith(".hot-update.js") &&
        !asset.name.includes("node_modules") &&
        asset.name !== "runtime.js" &&
        !asset.name.startsWith("runtime.")
      );
    });

    for (const asset of jsFilesToMonitor) {
      const jsFilePathAbsolute = path.join(this.webpackOutputPath, asset.name);

      try {
        if (fs.existsSync(jsFilePathAbsolute)) {
          const jsContent = fs.readFileSync(jsFilePathAbsolute);
          const currentHash = this._hashContent(jsContent);

          if (this.lastJsHashes[asset.name] !== currentHash) {
            hasChanges = true;
            this.lastJsHashes[asset.name] = currentHash;
          }
        }
      } catch (error) {
        this.log.debug(`Error reading JS for cache: ${error.message}`);
      }
    }

    // Clean up deleted JS files from cache
    const currentJsFiles = new Set(jsFilesToMonitor.map((a) => a.name));
    for (const cachedFile in this.lastJsHashes) {
      if (!currentJsFiles.has(cachedFile)) {
        delete this.lastJsHashes[cachedFile];
        hasChanges = true;
      }
    }

    // Save cache if anything changed
    if (hasChanges || !this.initialCompilationDone) {
      this.saveHashCache();
    }

    this.initialCompilationDone = true;
  }

  /**
   * Dev mode - handle reloads with debouncing
   */
  handleDevModeReload(stats) {
    const compilationAssets = stats.toJson({ assets: true }).assets;
    let reloadNeeded = false;
    let reloadReasons = [];

    // Initial compilation
    if (!this.initialCompilationDone) {
      this.initialCompilationDone = true;
      this.log.info("Initial Webpack compilation successful. Initial asset cache prepared.");
      this.updateCacheInBuildMode(stats);
      return;
    }

    // Check SVG changes
    try {
      if (fs.existsSync(this.actualSvgSpriteFilePath)) {
        const svgContent = fs.readFileSync(this.actualSvgSpriteFilePath);
        const currentHash = this._hashContent(svgContent);

        if (this.lastSvgSpriteHash !== currentHash) {
          this.log.info(`ℹ️ SVG sprite content changed. Reloading.`);
          reloadNeeded = true;
          reloadReasons.push("SVG sprite recompiled");
          this.lastSvgSpriteHash = currentHash;
        }
      }
    } catch (error) {
      this.log.error(`Error checking SVG: ${error.message}`);
    }

    // Check CSS changes
    const cssFilesToMonitor = (compilationAssets || []).filter((asset) => {
      return asset.name.endsWith(".css") && !asset.name.endsWith(".hot-update.css");
    });

    let cssChanged = false;
    for (const asset of cssFilesToMonitor) {
      const cssFilePathAbsolute = path.join(this.webpackOutputPath, asset.name);

      try {
        if (fs.existsSync(cssFilePathAbsolute)) {
          const cssContent = fs.readFileSync(cssFilePathAbsolute);
          const currentHash = this._hashContent(cssContent);

          if (this.lastCssHashes[asset.name] !== currentHash) {
            this.log.info(`ℹ️ CSS file (${asset.name}) content changed.`);
            reloadNeeded = true;
            cssChanged = true;
            this.lastCssHashes[asset.name] = currentHash;
          }
        }
      } catch (error) {
        this.log.error(`Error checking CSS: ${error.message}`);
      }
    }
    if (cssChanged) reloadReasons.push("CSS bundle updated");

    // Check for deleted CSS files
    const currentCssFiles = new Set(cssFilesToMonitor.map((a) => a.name));
    for (const cachedFile in this.lastCssHashes) {
      if (!currentCssFiles.has(cachedFile)) {
        this.log.info(`ℹ️ CSS file (${cachedFile}) was deleted.`);
        reloadNeeded = true;
        reloadReasons.push("CSS bundle deleted");
        delete this.lastCssHashes[cachedFile];
        break;
      }
    }

    // Check JS changes
    const jsFilesToMonitor = (compilationAssets || []).filter((asset) => {
      return (
        asset.name.endsWith(".js") &&
        !asset.name.endsWith(".hot-update.js") &&
        !asset.name.includes("node_modules") &&
        asset.name !== "runtime.js" &&
        !asset.name.startsWith("runtime.")
      );
    });

    let jsChanged = false;
    for (const asset of jsFilesToMonitor) {
      const jsFilePathAbsolute = path.join(this.webpackOutputPath, asset.name);

      try {
        if (fs.existsSync(jsFilePathAbsolute)) {
          const jsContent = fs.readFileSync(jsFilePathAbsolute);
          const currentHash = this._hashContent(jsContent);

          if (this.lastJsHashes[asset.name] !== currentHash) {
            this.log.info(`ℹ️ JS file (${asset.name}) content changed.`);
            reloadNeeded = true;
            jsChanged = true;
            this.lastJsHashes[asset.name] = currentHash;
          }
        }
      } catch (error) {
        this.log.error(`Error checking JS: ${error.message}`);
      }
    }
    if (jsChanged) reloadReasons.push("JS bundle updated");

    // Check for deleted JS files
    const currentJsFiles = new Set(jsFilesToMonitor.map((a) => a.name));
    for (const cachedFile in this.lastJsHashes) {
      if (!currentJsFiles.has(cachedFile)) {
        this.log.info(`ℹ️ JS file (${cachedFile}) was deleted.`);
        reloadNeeded = true;
        reloadReasons.push("JS bundle deleted");
        delete this.lastJsHashes[cachedFile];
        break;
      }
    }

    if (reloadNeeded) {
      const finalReason = reloadReasons.join(", ");
      const needsFullReload = reloadReasons.some(
        (r) => r.includes("SVG") || r.includes("JS") || !r.includes("CSS")
      );

      if (needsFullReload) {
        this.reloadManager.triggerDebouncedReload(finalReason);
      } else {
        this.reloadManager.triggerCSSReload(finalReason);
      }
      this.saveHashCache(); // Save updated hashes
    } else {
      this.log.debug(`No asset changes detected. No reload needed.`);
    }
  }
}

module.exports = WebpackReloadHook;
