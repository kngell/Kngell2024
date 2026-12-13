const { RawSource } = require("webpack-sources");
const path = require("path");
const fs = require("fs").promises;
const crypto = require("crypto");
const fg = require("fast-glob");
const cheerio = require("cheerio");
const { optimize } = require("svgo");
const { createChildLogger } = require("../Utils/logger");
const { loadCache, saveCache, isForceEnabled } = require("../Utils/forceCacheHelper");

class SvgSpritePlugin {
  constructor(options = {}) {
    this.log = createChildLogger("SvgSpritePlugin");
    this.inputDir = options.inputDir || path.resolve(process.cwd(), "src/assets/img/icons");
    const relativeInputDir = path.relative(process.cwd(), this.inputDir);

    this.spriteFilename = options.filename || "icons-sprite.svg";
    this.outputSubDir = options.outputFile || "";
    this.prefix = options.prefix || "icon-";
    this.watchGlob = path.join(relativeInputDir, "**/*.svg");
    this.cacheFile = options.cacheFile || path.join(process.cwd(), ".cache/svg-sprite-cache.json");

    this.svgoConfig = options.svgoConfig || svgoConfig;

    // console.log("=== SVGO CONFIG BEING USED ===");
    // console.log(JSON.stringify(this.svgoConfig, null, 2));
    // console.log("================================");

    // Load cache
    this.cacheData = loadCache(this.cacheFile) || {};
    this.cacheData.combinedSvgHash = this.cacheData.combinedSvgHash || null;
    this.cacheData.individualFileHashes = this.cacheData.individualFileHashes || {};
    this.cacheData.fileTimestamps = this.cacheData.fileTimestamps || {};

    this.log.debug(`Loaded cache. Combined hash: ${this.cacheData.combinedSvgHash || "N/A"}`);
    this.stats = { svgFilesProcessed: 0, errors: 0, cleaned: 0 };
    this.initialized = false;
  }

  // Add this method to clean SVG content
  async cleanSVGContent(svgContent, filePath) {
    try {
      const result = optimize(svgContent, {
        path: filePath,
        ...this.svgoConfig // Use the fixed config
      });

      if (result.error) {
        this.log.warn(`SVGO error in ${path.basename(filePath)}: ${result.error}`);
        return svgContent;
      }

      this.stats.cleaned++;
      return result.data;
    } catch (error) {
      this.log.warn(`Failed to clean ${path.basename(filePath)}: ${error.message}`);
      return svgContent;
    }
  }

  _initialize(compiler) {
    if (this.initialized) return;

    const webpackOutputPath = compiler.options.output.path;

    if (this.outputSubDir.endsWith(".svg")) {
      this.outputFile = path.resolve(process.cwd(), this.outputSubDir);
      this.relativeOutputPath = path.relative(webpackOutputPath, this.outputFile);
    } else {
      this.relativeOutputPath = path.join(this.outputSubDir, this.spriteFilename);
      this.outputFile = path.resolve(webpackOutputPath, this.relativeOutputPath);
    }

    this.log.debug(
      `Initialized: outputFile=${this.outputFile}, relativeOutputPath=${this.relativeOutputPath}`
    );
    this.initialized = true;
  }

  _hashContent(content) {
    const normalizedContent = (typeof content === "string" ? content : content.toString())
      .replace(/\r\n/g, "\n")
      .trim();
    return crypto.createHash("md5").update(normalizedContent).digest("hex");
  }

  async haveFilesChanged(currentSvgFiles) {
    try {
      await fs.access(this.inputDir);
    } catch {
      return true;
    }

    if (!currentSvgFiles || currentSvgFiles.length === 0) {
      return true;
    }

    if (Object.keys(this.cacheData.fileTimestamps || {}).length === 0) {
      this.log.debug("No cached timestamps found, needs regeneration");
      return true;
    }

    try {
      await fs.access(this.outputFile);
    } catch {
      this.log.debug(`Output file missing: ${this.outputFile}`);
      return true;
    }

    const currentFilePaths = new Set(currentSvgFiles.map((f) => path.relative(this.inputDir, f)));
    const cachedFilePaths = new Set(Object.keys(this.cacheData.fileTimestamps));

    if (currentFilePaths.size !== cachedFilePaths.size) {
      this.log.debug(`File count changed: ${currentFilePaths.size} vs ${cachedFilePaths.size}`);
      return true;
    }

    for (const file of currentSvgFiles) {
      const relativePath = path.relative(this.inputDir, file);
      const cachedTimestamp = this.cacheData.fileTimestamps[relativePath];

      if (!cachedTimestamp) {
        this.log.debug(`New file detected: ${relativePath}`);
        return true;
      }

      try {
        const stats = await fs.stat(file);
        if (Math.abs(stats.mtimeMs - cachedTimestamp) > 1000) {
          this.log.debug(`File changed: ${relativePath}`);
          return true;
        }
      } catch (error) {
        this.log.debug(`Error stating file ${relativePath}: ${error.message}`);
        return true;
      }
    }

    for (const cachedFile of cachedFilePaths) {
      if (!currentFilePaths.has(cachedFile)) {
        this.log.debug(`File deleted: ${cachedFile}`);
        return true;
      }
    }

    this.log.debug("No changes detected, using cached sprite");
    return false;
  }

  async buildSprite() {
    this.log.info(`Processing SVG files...`);
    this.stats = { svgFilesProcessed: 0, errors: 0, cleaned: 0 };

    let svgFiles = [];
    try {
      await fs.access(this.inputDir);
      svgFiles = await fg("**/*.svg", { cwd: this.inputDir, absolute: true });
    } catch (error) {
      this.log.warn(`Input directory not found: ${this.inputDir}. Emitting empty sprite.`);
      const emptySpriteContent = `<svg xmlns="http://www.w3.org/2000/svg" style="display: none;"></svg>`;
      return { content: emptySpriteContent, hash: this._hashContent(emptySpriteContent) };
    }

    if (svgFiles.length === 0) {
      this.log.warn(`No SVG files found in ${this.inputDir}. Emitting empty sprite.`);
      const emptySpriteContent = `<svg xmlns="http://www.w3.org/2000/svg" style="display: none;"></svg>`;
      return { content: emptySpriteContent, hash: this._hashContent(emptySpriteContent) };
    }

    this.log.info(`Building sprite from ${svgFiles.length} SVG files`);
    const currentIndividualFileHashes = {};
    const currentFileTimestamps = {};
    let spriteContent = `<svg xmlns="http://www.w3.org/2000/svg" style="display: none;">\n`;

    const PRESERVED_ATTRS = [
      "fill",
      "stroke",
      "stroke-width",
      "stroke-linecap",
      "stroke-linejoin",
      "fill-rule",
      "clip-rule"
    ];

    for (const file of svgFiles) {
      try {
        const relativePath = path.relative(this.inputDir, file);
        const parsedPath = path.parse(relativePath);

        // Clean folder path (subfolders)
        let folderPart = "";
        if (parsedPath.dir && parsedPath.dir !== ".") {
          folderPart = parsedPath.dir
            .replace(/[\\/]/g, "-") // Slashes → hyphens
            .replace(/\s+/g, "-") // Spaces → hyphens
            .replace(/[^a-zA-Z0-9-]/g, "") // Remove other special chars
            .replace(/-+/g, "-") // Remove duplicate hyphens
            .replace(/^-|-$/g, "") // Remove leading/trailing hyphens
            .toLowerCase();

          if (folderPart) {
            folderPart = folderPart + "-";
          }
        }

        // IMPORTANT: Keep filename as-is (preserve underscores)
        const fileName = parsedPath.name; // Don't modify!

        // Create the final ID
        const symbolId = this.prefix + folderPart + fileName;

        // Log for debugging
        this.log.debug(`File: ${relativePath} → ID: ${symbolId}`);

        // Read SVG content
        let svgContent = await fs.readFile(file, "utf8");

        // Clean SVG with SVGO (if enabled)
        if (this.svgoConfig) {
          svgContent = await this.cleanSVGContent(svgContent, file);
        }

        const stats = await fs.stat(file);
        currentFileTimestamps[relativePath] = stats.mtimeMs;

        const fileHash = this._hashContent(svgContent);
        currentIndividualFileHashes[relativePath] = fileHash;

        const $ = cheerio.load(svgContent, { xmlMode: true });
        const $svg = $("svg");
        const viewBox = $svg.attr("viewBox") || "0 0 24 24";

        const svgAttrs = {};
        PRESERVED_ATTRS.forEach((attr) => {
          const value = $svg.attr(attr);
          if (value) {
            svgAttrs[attr] = value;
          }
        });

        const children = $svg.children().toArray();

        const processedChildren = children.map((el) => {
          const $el = $(el);
          const tagName = el.name;

          let attrs = [];
          const elAttrs = el.attribs || {};
          Object.entries(elAttrs).forEach(([key, value]) => {
            attrs.push(`${key}="${value}"`);
          });

          Object.entries(svgAttrs).forEach(([attr, value]) => {
            if (!elAttrs[attr]) {
              attrs.push(`${attr}="${value}"`);
            }
          });

          const attrString = attrs.length > 0 ? " " + attrs.join(" ") : "";
          return `<${tagName}${attrString} />`;
        });

        const innerContent = processedChildren.join("\n");

        spriteContent += `  <!-- ${relativePath} -->\n`;
        spriteContent += `  <symbol id="${symbolId}" viewBox="${viewBox}">\n`;
        spriteContent += `    ${innerContent}\n`;
        spriteContent += `  </symbol>\n`;

        this.stats.svgFilesProcessed++;
      } catch (error) {
        this.stats.errors++;
        this.log.error(`Error processing ${path.basename(file)}: ${error.message}`);
      }
    }

    spriteContent += `</svg>`;
    const finalSpriteContentHash = this._hashContent(spriteContent);

    this.cacheData.individualFileHashes = currentIndividualFileHashes;
    this.cacheData.fileTimestamps = currentFileTimestamps;
    this.cacheData.combinedSvgHash = finalSpriteContentHash;

    if (this.stats.cleaned > 0) {
      this.log.info(`🧹 Cleaned ${this.stats.cleaned} SVGs with SVGO`);
    }

    return { content: spriteContent, hash: finalSpriteContentHash };
  }

  apply(compiler) {
    this._initialize(compiler);

    compiler.hooks.thisCompilation.tap(this.constructor.name, (compilation) => {
      const relativeInputDir = path.relative(process.cwd(), this.inputDir);
      compilation.contextDependencies.add(relativeInputDir);

      compilation.hooks.processAssets.tapPromise(
        {
          name: this.constructor.name,
          stage: compiler.webpack.Compilation.PROCESS_ASSETS_STAGE_ADDITIONS
        },
        async (assets) => {
          const startTime = Date.now();
          const isForced = isForceEnabled();

          let currentSvgFiles = [];
          try {
            currentSvgFiles = await fg("**/*.svg", { cwd: this.inputDir, absolute: true });
            currentSvgFiles.forEach((file) => {
              compilation.fileDependencies.add(file);
            });
          } catch (err) {
            this.log.error(`Error reading SVG files: ${err.message}`);
          }

          let needsRegeneration = isForced;

          if (!needsRegeneration) {
            needsRegeneration = await this.haveFilesChanged(currentSvgFiles);
          }

          let spriteContent;
          let spriteHash;

          if (needsRegeneration) {
            this.log.info("Changes detected, regenerating sprite...");
            const result = await this.buildSprite();
            spriteContent = result.content;
            spriteHash = result.hash;

            await saveCache(this.cacheFile, this.cacheData);

            this.log.info(`✅ Generated sprite with ${this.stats.svgFilesProcessed} symbols`);
          } else {
            this.log.info("📦 No changes detected, using cached sprite");
            try {
              spriteContent = await fs.readFile(this.outputFile, "utf8");
              spriteHash = this.cacheData.combinedSvgHash;
            } catch {
              this.log.info("Failed to read cached sprite, regenerating...");
              const result = await this.buildSprite();
              spriteContent = result.content;
              spriteHash = result.hash;
              await saveCache(this.cacheFile, this.cacheData);
            }
          }

          compilation.emitAsset(this.relativeOutputPath, new RawSource(spriteContent));

          this.log.info(`SVG sprite processing completed in ${Date.now() - startTime}ms`);
        }
      );
    });
  }
}

module.exports = SvgSpritePlugin;
