const { WebpackManifestPlugin } = require("webpack-manifest-plugin");
const path = require("path");
const logger = require("../Utils/logger");

class DynamicManifestPlugin {
  constructor(options = {}) {
    this.options = {
      fileName: "../../App/assets.json",
      shouldWritePlugin: null,
      ...options
    };

    this.log = logger.createChildLogger("DynamicManifest");

    this.manifestOptions = {
      fileName: this.options.fileName,
      filter: this.createFilter.bind(this),
      generate: this.createGenerate.bind(this),
      ...options.manifestOptions
    };
  }

  createFilter(file) {
    const shouldWritePlugin = this.options.shouldWritePlugin;

    const isIncluded = shouldWritePlugin ? shouldWritePlugin.shouldWrite(file.path) : true;
    const isInitialChunk = file.isInitial;
    const isCssFile = file.name && file.name.endsWith(".css");
    const isRuntime = file.name === "runtime.js" || (file.chunk && file.chunk.name === "runtime");

    // Match against the ACTUAL output names of cache groups (e.g. "js/commons/frontend/custom"),
    // not the object keys used in the webpack config (e.g. "frontendCustom"). These are different
    // strings whenever a cacheGroup sets its own `name:` property, which all of ours do.
    const cacheGroupOutputNames = this.getCacheGroupOutputNames();
    const chunkName = (file.chunk && file.chunk.name) || file.name || "";
    const isCacheGroup = cacheGroupOutputNames.some(
      (outputName) =>
        chunkName === outputName ||
        chunkName.startsWith(`${outputName}-`) ||
        chunkName.includes(outputName)
    );

    const isLibrairy = file.name && file.name.includes("librairy");

    const shouldInclude =
      isIncluded && (isInitialChunk || isCssFile || isRuntime || isCacheGroup || isLibrairy);

    this.log.debug(
      `[Filter] ${shouldInclude ? "✅" : "❌"} ${file.name} (chunk: ${chunkName || "n/a"})`
    );

    return shouldInclude;
  }

  createGenerate(seed, files) {
    const manifest = {};
    const mapping = this._cacheGroupMapping || {};
    // Computed fresh here, on-demand, from the live compilation reference captured in
    // apply() via compiler.hooks.compilation (see below). We deliberately do NOT precompute
    // this ahead of time on some other hook (e.g. compiler.hooks.emit) and cache it, because
    // that assumes generate() always runs after that hook fires — an assumption that doesn't
    // hold for every webpack-manifest-plugin version/internal hook choice, and was the actual
    // cause of __entrypoints coming back empty. Building it here guarantees it's derived from
    // the exact same compilation this manifest is being generated for, at the moment it's
    // actually needed.
    const entrypointFiles = this._currentCompilation
      ? this.buildEntrypointFiles(this._currentCompilation)
      : {};

    files.forEach((file) => {
      let key;

      if (file.chunk && file.chunk.name) {
        key = file.chunk.name;
      } else {
        key = file.name.replace(/\.(css|js)$/, "");
      }

      if (file.name === "runtime.js" || key === "runtime") {
        key = "runtime";
      }

      let matched = false;
      for (const [outputName, groupName] of Object.entries(mapping)) {
        if (file.path && file.path.includes(outputName)) {
          key = groupName;
          matched = true;
          break;
        }
      }

      if (!matched && file.name && file.name.includes("vendor/")) {
        const match = file.name.match(/(js|css)\/(frontend|backend)?\/?vendor\/(.+?)\.(js|css)$/);
        if (match) {
          const type = match[1];
          const vendorName = match[3].replace(/-[a-f0-9]{8,}$/, "");
          key = `${type}/vendor/${vendorName}`;
        }
      }

      if (key && key.includes("librairy")) {
        const match = key.match(/(css|js)\/librairies\/librairy/);
        if (match) {
          key = match[0];
        }
      }

      if (key && file.path) {
        let cleanPath = file.path.replace(/^\//, "");
        cleanPath = cleanPath.replace(/^public\/assets\//, "");
        manifest[key] = "/public/assets/" + cleanPath;
      }
    });

    manifest.__entrypoints = entrypointFiles;

    this.log.debug(`Generated manifest with ${Object.keys(manifest).length} entries`);
    this.log.debug(`Entrypoint file maps: ${Object.keys(entrypointFiles).join(", ")}`);

    return manifest;
  }

  toPublicAssetPath(filePath) {
    const cleanPath = filePath.replace(/^\/+/, "").replace(/^public\/assets\//, "");
    return `/public/assets/${cleanPath}`;
  }

  // entrypoint.getFiles() (webpack's built-in ChunkGroup#getFiles) returns filenames relative
  // to output.path, e.g. "js/frontend/main/main.js" — no "public/assets" prefix, since that's
  // the output dir itself. Same normalization as toPublicAssetPath, kept separate in case the
  // two ever need to diverge (e.g. output.path changes independent of the public URL prefix).
  toManifestPublicPath(relPath) {
    const cleanPath = relPath.replace(/^\/+/, "").replace(/^public\/assets\//, "");
    return "/public/assets/" + cleanPath;
  }

  // Reads compilation.entrypoints directly and uses webpack's own entrypoint.getFiles() to get
  // the full, deduplicated, dependency-ordered file list per entry: runtime chunk first, then
  // every splitChunks cache-group chunk that entry depends on, then the entry's own file(s)
  // last. This is what DynamicManifestPlugin exposes under the "__entrypoints" manifest key,
  // consumed by Assets::getEntryJs()/getEntryCss() on the PHP side.
  buildEntrypointFiles(compilation) {
    const entrypointFiles = {};

    const entrypointsMap = compilation.entrypoints;
    this.log.debug(
      `compilation.entrypoints: type=${entrypointsMap?.constructor?.name}, size=${entrypointsMap?.size ?? "n/a"}`
    );

    if (!entrypointsMap || typeof entrypointsMap[Symbol.iterator] !== "function") {
      this.log.debug("compilation.entrypoints is not iterable — skipping entrypoint file map");
      return entrypointFiles;
    }

    for (const [entryName, entrypoint] of entrypointsMap) {
      const allFiles = typeof entrypoint.getFiles === "function" ? entrypoint.getFiles() : [];
      this.log.debug(`entrypoint "${entryName}": getFiles() -> [${allFiles.join(", ")}]`);
      const jsFiles = [];
      const cssFiles = [];

      allFiles.forEach((relPath) => {
        if (relPath.match(/\.hot-update\./)) return; // skip HMR partials
        const publicPath = this.toManifestPublicPath(relPath);
        if (relPath.endsWith(".js")) {
          jsFiles.push(publicPath);
        } else if (relPath.endsWith(".css")) {
          cssFiles.push(publicPath);
        }
      });

      if (jsFiles.length || cssFiles.length) {
        entrypointFiles[entryName] = { js: jsFiles, css: cssFiles };
      }
    }

    this.log.debug(
      `Built entrypoint file map for: ${Object.keys(entrypointFiles).join(", ") || "(none)"}`
    );

    return entrypointFiles;
  }

  getCacheGroupOutputNames() {
    return this._cacheGroupOutputNames || [];
  }

  apply(compiler) {
    const cacheGroups = compiler.options.optimization?.splitChunks?.cacheGroups || {};
    this._cacheGroups = cacheGroups;

    const activeGroupEntries = Object.entries(cacheGroups).filter(
      ([key, cfg]) => !["default", "defaultVendors"].includes(key) && cfg !== false
    );

    // Output name = the group's own `name:` override if present, otherwise its config key.
    this._cacheGroupOutputNames = activeGroupEntries.map(([key, cfg]) =>
      cfg && typeof cfg.name === "string" ? cfg.name : key
    );

    this._cacheGroupMapping = {};
    for (const [groupName, groupConfig] of activeGroupEntries) {
      let outputName = groupName;
      if (groupConfig && groupConfig.name && typeof groupConfig.name === "string") {
        outputName = groupConfig.name;
      }
      this._cacheGroupMapping[outputName] = groupName;
      if (outputName.startsWith("js/")) {
        this._cacheGroupMapping[outputName.replace("js/", "")] = groupName;
      }
      if (outputName.startsWith("css/")) {
        this._cacheGroupMapping[outputName.replace("css/", "")] = groupName;
      }
    }

    this.log.debug(
      `Detected cache groups (output names): ${this._cacheGroupOutputNames.join(", ")}`
    );

    // compiler.hooks.compilation fires as soon as a new Compilation object is created —
    // before chunk graph construction, before optimization, before processAssets, before
    // emit. It's the earliest possible point to grab a live reference, so this._currentCompilation
    // is guaranteed to exist and be the CURRENT build's compilation by the time createGenerate()
    // runs later, no matter which downstream hook webpack-manifest-plugin uses internally.
    compiler.hooks.compilation.tap("DynamicManifestPlugin", (compilation) => {
      this._currentCompilation = compilation;
    });

    const manifestPlugin = new WebpackManifestPlugin({
      fileName: this.options.fileName,
      filter: this.createFilter.bind(this),
      generate: this.createGenerate.bind(this)
    });

    manifestPlugin.apply(compiler);
  }
}

module.exports = DynamicManifestPlugin;
