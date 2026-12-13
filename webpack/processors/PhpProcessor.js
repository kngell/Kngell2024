const path = require("path");
const fs = require("fs-extra");
const crypto = require("crypto");
const logger = require("../Utils/logger");
const { loadCache, saveCache, isForceEnabled } = require("../Utils/forceCacheHelper");

const isBuildMode =
  process.env.npm_lifecycle_event === "build" ||
  process.env.NODE_ENV === "production" ||
  !process.argv.includes("serve");
class PhpProcessor {
  constructor(options, reloadManagerInstance) {
    if (!options.srcDir || !options.outDir || !options.publicImgDir || !options.publicPathPrefix) {
      throw new Error(
        "PhpProcessor: Missing required options (srcDir, outDir, publicImgDir, publicPathPrefix).",
      );
    }

    try {
      const minimatchModule = require("minimatch");
      this.minimatch = minimatchModule.minimatch; // Get the function
    } catch (error) {
      this.minimatch = null;
      this.log.warn("minimatch not available, using simple string matching for exclusions");
    }

    this.options = {
      srcDir: path.resolve(options.srcDir),
      outDir: path.resolve(options.outDir),
      publicImgDir: path.resolve(options.publicImgDir),
      publicPathPrefix: options.publicPathPrefix.endsWith("/")
        ? options.publicPathPrefix
        : options.publicPathPrefix + "/",
      srcImgDir: options.srcImgDir ? path.resolve(options.srcImgDir) : path.resolve(process.cwd(), "src/assets/img"),
      tagAttrKeysToScan: options.tagAttrKeysToScan || [
        "src",
        "href",
        "srcset",
        "data-src",
        "data-srcset",
      ],
      excludeFiles: options.excludeFiles || [],
      shouldHashImages:
        typeof options.shouldHashImages === "boolean" ? options.shouldHashImages : true,
    };

    this.log = logger;
    if (typeof this.log.createChildLogger === "function") {
      this.log = this.log.createChildLogger("PhpProcessor");
    } else if (!this.log.info || !this.log.debug || !this.log.warn || !this.log.error) {
      this.log = {
        info: console.info,
        debug: console.debug,
        warn: console.warn,
        error: console.error,
      };
    }

    // Cache Maps for current run state
    this.processedFileCache = new Map(); // Maps relativePath -> { hash: '...', outputPath: '...' }
    this.processedImageCache = new Map(); // Maps newFileName -> hash

    this.cacheDir = path.resolve(process.cwd(), ".cache");
    this.phpCacheFile = path.join(this.cacheDir, "php-view-cache.json");
    this.imgCacheFile = path.join(this.cacheDir, "php-image-cache.json");

    // Load initial caches using the helper
    const loadedPhpCache = loadCache(this.phpCacheFile);
    for (const key in loadedPhpCache) {
      this.processedFileCache.set(key, loadedPhpCache[key]);
    }
    this.log.debug(`Loaded PHP view cache: ${this.processedFileCache.size} entries.`);

    const loadedImgCache = loadCache(this.imgCacheFile);
    for (const key in loadedImgCache) {
      this.processedImageCache.set(key, loadedImgCache[key]);
    }
    this.log.debug(`Loaded PHP image cache: ${this.processedImageCache.size} entries.`);

    this.reloadManagerInstance = reloadManagerInstance; // Keep this, as it will be used for handleFileChange/Remove

    this.processView = this.processView.bind(this);
    this.syncAllViews = this.syncAllViews.bind(this);
    this.handleFileChange = this.handleFileChange.bind(this);
    this.handleFileRemove = this.handleFileRemove.bind(this);

    this.log.info(`[PhpProcessor] Initialized with:`);
    this.log.info(`  Source Directory: ${this.options.srcDir}`);
    this.log.info(`  Output Directory: ${this.options.outDir}`);
    this.log.info(`  Public Image Directory: ${this.options.publicImgDir}`);
    this.log.info(`  Public Path Prefix: ${this.options.publicPathPrefix}`);
    this.log.info(`  Source Image Directory: ${this.options.srcImgDir}`);
    this.log.info(`  Attributes to Scan: ${this.options.tagAttrKeysToScan.join(", ")}`);
    this.log.info(
      `  Should Hash Images: ${
        this.options.shouldHashImages ? "Yes (Hashed)" : "No (Original Names)"
      }`,
    );
  }

  async initialize() {
    try {
      if (!(await fs.pathExists(this.options.srcDir))) {
        throw new Error(`Source directory not found: ${this.options.srcDir}`);
      }
      await fs.ensureDir(this.options.outDir);
      await fs.ensureDir(this.options.publicImgDir);
      await this._saveCache(); // Save initial (possibly empty) cache to ensure dirs exist
      this.log.info("[PhpProcessor] Initialized.");
      return true;
    } catch (error) {
      this.log.error(`[PhpProcessor] Initialization failed: ${error.message}`);
      return false;
    }
  }

  /**
   * Saves the current cache Maps to JSON files using the cache helper.
   * @private
   */
  async _saveCache() {
    try {
      // Convert Maps to plain objects for JSON serialization
      saveCache(this.phpCacheFile, Object.fromEntries(this.processedFileCache));
      saveCache(this.imgCacheFile, Object.fromEntries(this.processedImageCache));
      this.log.debug("[PhpProcessor] Caches saved.");
    } catch (error) {
      // Errors are already logged by cacheHelper.saveCache
      this.log.error(`[PhpProcessor] Failed to save cache (PhpProcessor level): ${error.message}`);
    }
  }

  /**
   * Hashes content for caching.
   * @param {Buffer | string} content - The content to hash.
   * @returns {string} The SHA256 hash.
   */
  _hashContent(content) {
    return crypto.createHash("sha256").update(content).digest("hex");
  }

  /**
   * Gets all PHP files from the source directory using fast-glob.
   * @returns {Promise<string[]>} An array of absolute file paths.
   * @private
   */
  async _getPhpFiles() {
    try {
      const globPattern = path.join(this.options.srcDir, "**", "*.php");
      const files = await require("fast-glob")(globPattern, {
        dot: true,
        absolute: true,
        onlyFiles: true,
        ignore: this.options.excludeFiles.map((f) => path.join(this.options.srcDir, f)),
      });
      return files;
    } catch (error) {
      this.log.error(`[PhpProcessor] Failed to scan PHP files: ${error.message}`);
      return [];
    }
  }

  /**
   * Performs an initial synchronous scan and processing of all PHP view files.
   * This is typically called once on server start.
   * This method **DOES NOT** trigger browser reloads itself.
   * It only ensures the output directory is up-to-date and caches are consistent.
   * @param {boolean} force - Whether to force processing regardless of cache.
   * @returns {Promise<number>} The number of files processed.
   */
  async syncAllViews(force = false) {
    this.log.info("Starting initial PHP files sync...");
    const startTime = process.hrtime.bigint();
    let processedCount = 0;
    const isForced = isForceEnabled() || force; // Check global force flag

    try {
      const allSourceFiles = await this._getPhpFiles();
      this.log.info(`Found ${allSourceFiles.length} PHP files to consider for initial sync.`);

      const filesToProcess = new Set(); // Use a Set to avoid duplicates
      const cachedFilePaths = new Set(this.processedFileCache.keys()); // All files known to cache

      for (const sourceFilePath of allSourceFiles) {
        const relativePath = path.relative(this.options.srcDir, sourceFilePath).replace(/\\/g, "/");
        const outFilePath = path.join(this.options.outDir, relativePath);

        cachedFilePaths.delete(relativePath); // If found, it's not a deleted file

        if (isForced) {
          this.log.debug(`[SYNC] Force enabled, scheduling process for ${relativePath}.`);
          filesToProcess.add(sourceFilePath);
          continue;
        }

        try {
          const fileContent = await fs.readFile(sourceFilePath, "utf8");
          const currentContentHash = this._hashContent(fileContent);
          const cachedEntry = this.processedFileCache.get(relativePath);
          const outputExists = await fs.pathExists(outFilePath);

          // Check if assets need processing (separate from PHP content)
          const { assetsCopiedCount } = await this._checkAssetsNeedProcessing(
            fileContent,
            path.dirname(sourceFilePath),
            isForced,
          );

          // ONLY add to filesToProcess if something actually changed
          if (
            !outputExists ||
            !cachedEntry ||
            cachedEntry.hash !== currentContentHash ||
            assetsCopiedCount > 0
          ) {
            this.log.debug(`[SYNC] Scheduling ${relativePath} because changes detected.`);
            filesToProcess.add(sourceFilePath);
          } else {
            this.log.debug(`[SYNC] Skipping ${relativePath} - no changes detected.`);
            // Don't add to filesToProcess!
          }
        } catch (readError) {
          if (readError.code === "ENOENT") {
            this.log.warn(`Source file ${sourceFilePath} vanished during scan. Skipping.`);
          } else {
            this.log.error(
              `Error reading source file ${sourceFilePath}: ${readError.message}. Scheduling process out of caution.`,
            );
            filesToProcess.add(sourceFilePath);
          }
        }
      }

      // Process files that need it
      const processResults = await Promise.allSettled(
        Array.from(filesToProcess).map((file) =>
          this.processView(file, isForced, { skipReload: true }),
        ), // Added { skipReload: true }
      );

      processResults.forEach((result) => {
        if (result.status === "fulfilled" && result.value) {
          processedCount++;
        } else if (result.status === "rejected") {
          this.log.error(`Failed to process a file: ${result.reason || "Unknown error"}`);
        }
      });

      // Handle deleted files (files in cache but not found in source)
      for (const deletedRelativePath of cachedFilePaths) {
        const cachedEntry = this.processedFileCache.get(deletedRelativePath);
        if (cachedEntry && cachedEntry.outputPath) {
          try {
            await fs.remove(cachedEntry.outputPath); // Use fs-extra's remove which handles non-existent gracefully
            this.log.info(`Removed deleted PHP view file: ${cachedEntry.outputPath}`);
          } catch (error) {
            if (error.code === "ENOENT") {
              this.log.warn(
                `File '${cachedEntry.outputPath}' was already gone when attempting to remove. Ignoring ENOENT error.`,
              );
            } else {
              this.log.error(
                `Error removing deleted PHP view file ${cachedEntry.outputPath}: ${error.message}`,
              );
            }
          }
        }
        this.processedFileCache.delete(deletedRelativePath); // Remove from cache regardless
      }

      await this._saveCache(); // Save all cache changes

      const endTime = process.hrtime.bigint();
      const durationMs = Number(endTime - startTime) / 1_000_000;
      this.log.info(
        `Initial PHP files sync completed. Processed: ${processedCount} in ${durationMs.toFixed(
          2,
        )} ms.`,
      );
      return processedCount;
    } catch (error) {
      this.log.error(`Error during initial PHP files sync: ${error.message}`);
      throw error;
    }
  }
  async _checkAssetsNeedProcessing(content, currentFileDir, force) {
    let assetsNeedProcessing = false;
    let assetsCopiedCount = 0;

    const attrNames = this.options.tagAttrKeysToScan.join("|");
    const attributeRegex = new RegExp(
      `(?<attrName>${attrNames})=(?<quote>["'])(?<attrValue>[^"']*)\\k<quote>`,
      "gi",
    );

    let match;
    while ((match = attributeRegex.exec(content)) !== null) {
      const { attrName, attrValue: originalValue } = match.groups;

      if (
        !originalValue ||
        originalValue.startsWith("http://") ||
        originalValue.startsWith("https://") ||
        originalValue.startsWith("//") ||
        originalValue.startsWith("data:") ||
        originalValue.startsWith("/")
      ) {
        continue;
      }

      if (attrName === "srcset") {
        const srcsetEntries = originalValue.split(",").map((entry) => entry.trim());
        for (const entry of srcsetEntries) {
          const parts = entry.split(/\s+/);
          const assetPath = parts[0];
          const fullAssetPath = path.resolve(currentFileDir, assetPath);

          if (fs.existsSync(fullAssetPath) && this.isAssetEligibleForCopy(fullAssetPath)) {
            const newFileName = this._generateUniqueFileName(fullAssetPath);
            const destinationPath = path.join(this.options.publicImgDir, newFileName);
            const outputImageExists = await fs.pathExists(destinationPath);

            if (!outputImageExists) {
              assetsNeedProcessing = true;
              assetsCopiedCount++;
            }
          }
        }
      } else {
        const fullAssetPath = path.resolve(currentFileDir, originalValue);
        if (fs.existsSync(fullAssetPath) && this.isAssetEligibleForCopy(fullAssetPath)) {
          const newFileName = this._generateUniqueFileName(fullAssetPath);
          const destinationPath = path.join(this.options.publicImgDir, newFileName);
          const outputImageExists = await fs.pathExists(destinationPath);

          if (!outputImageExists) {
            assetsNeedProcessing = true;
            assetsCopiedCount++;
          }
        }
      }
    }

    return { assetsNeedProcessing, assetsCopiedCount };
  }
  /**
   * Processes a single PHP view file: reads, rewrites assets, and writes to output.
   * Handles caching and change detection.
   * @param {string} srcFilePath - The full path to the source PHP file.
   * @param {boolean} force - Whether to force processing regardless of cache.
   * @param {object} [options={}] - Additional options for processing.
   * @param {boolean} [options.skipReload=false] - If true, this method will not trigger a browser reload.
   * @returns {Promise<boolean>} True if the file was processed/written or assets copied, false otherwise (e.g., unchanged).
   */
  async processView(srcFilePath, force = false, { skipReload = false } = {}) {
    const relativePath = path.relative(this.options.srcDir, srcFilePath).replace(/\\/g, "/");
    if (this._shouldExcludeFile(relativePath)) {
      this.log.debug(`Skipping excluded file: ${relativePath}`);
      return false;
    }
    const outFilePath = path.join(this.options.outDir, relativePath);
    const isForced = force || isForceEnabled();

    if (this.options.excludeFiles.includes(relativePath)) {
      this.log.debug(`Skipping excluded file: ${relativePath}`);
      return false;
    }

    try {
      const fileContent = await fs.readFile(srcFilePath, "utf8");
      const currentContentHash = this._hashContent(fileContent);
      const cachedEntry = this.processedFileCache.get(relativePath);
      const outputExists = await fs.pathExists(outFilePath);

      // _processContent MUST always run here to check assets and get processed content
      const { processedContent, assetsCopiedCount } = await this._processContent(
        fileContent,
        path.dirname(srcFilePath),
        isForced, // Pass the combined force flag to asset processing
      );

      let phpFileNeedsWrite = false;
      if (isForced) {
        phpFileNeedsWrite = true;
        this.log.debug(`PHP file ${relativePath}: Forced write.`);
      } else if (!cachedEntry || cachedEntry.hash !== currentContentHash) {
        phpFileNeedsWrite = true;
        this.log.debug(`PHP file ${relativePath}: Content hash changed, writing.`);
      } else if (!outputExists) {
        phpFileNeedsWrite = true;
        this.log.debug(`PHP file ${relativePath}: Output file missing, writing.`);
      }

      // If PHP file needs writing OR assets were copied/updated (implying processedContent might have changed URLs)
      if (phpFileNeedsWrite || assetsCopiedCount > 0) {
        if (phpFileNeedsWrite) {
          await fs.ensureDir(path.dirname(outFilePath));
          await fs.writeFile(outFilePath, processedContent);

          // Update PHP view file cache ONLY if the PHP file was written
          this.processedFileCache.set(relativePath, {
            hash: currentContentHash,
            outputPath: outFilePath,
          });
          this.log.info(`Processed and wrote PHP file: ${relativePath}`);
        } else {
          // If PHP content didn't need rewrite, but assets were copied, still log it.
          this.log.info(
            `Processed assets for ${relativePath} (Copied ${assetsCopiedCount} assets).`,
          );
        }
        await this._saveCache(); // Save all caches (PHP and image caches)

        // *** IMPORTANT CHANGE: Removed reload here. Reload is handled by CustomWatcher.handleFileChange ***
        return true; // Indicate that something was processed/written
      } else {
        this.log.debug(
          `PHP file ${relativePath} and its assets are all up-to-date. Skipping write.`,
        );
        return false; // Nothing needed to be written
      }
    } catch (error) {
      if (error.code === "ENOENT") {
        this.log.warn(
          `File '${relativePath}' (source or output) was already gone or could not be read/written. Ignoring ENOENT error.`,
        );
      } else {
        this.log.error(
          `Error processing PHP file '${relativePath}'. Error: ${error.message}`,
          error,
        );
        throw error;
      }
      return false;
    }
  }

  async _processContent(content, currentFileDir, force) {
    let processedContent = content;
    let assetsCopiedCount = 0;

    const attrNames = this.options.tagAttrKeysToScan.join("|");
    const attributeRegex = new RegExp(
      `(?<attrName>${attrNames})=(?<quote>["'])(?<attrValue>[^"']*)\\k<quote>`,
      "gi",
    );

    const replacements = [];
    let match;

    while ((match = attributeRegex.exec(content)) !== null) {
      const originalAttributeMatch = match[0];
      const { attrName, quote, attrValue: originalValue } = match.groups;

      if (typeof originalValue !== "string") {
        this.log.warn(
          `[PhpProcessor] Skipping attribute with non-string/undefined value for '${attrName}': '${originalAttributeMatch}' in file content.`,
        );
        continue;
      }

      if (
        originalValue.startsWith("http://") ||
        originalValue.startsWith("https://") ||
        originalValue.startsWith("//") ||
        originalValue.startsWith("data:") ||
        originalValue.startsWith("/")
      ) {
        continue;
      }

      let newAttrValue = originalValue; // Default to originalValue

      // Logic for srcset
      if (attrName === "srcset") {
        const srcsetEntries = originalValue.split(",").map((entry) => entry.trim());
        const newSrcsetEntries = [];

        for (const entry of srcsetEntries) {
          const parts = entry.split(/\s+/);
          let assetPath = parts[0]; // This is the relative path from the PHP file
          const descriptor = parts.slice(1).join(" ");

          const fullAssetPath = path.resolve(currentFileDir, assetPath);

          if (fs.existsSync(fullAssetPath) && this.isAssetEligibleForCopy(fullAssetPath)) {
            const newFileName = this._generateUniqueFileName(fullAssetPath); // This needs to read the file
            const destinationPath = path.join(this.options.publicImgDir, newFileName);
            const publicUrl = path
              .join(this.options.publicPathPrefix, newFileName)
              .replace(/\\/g, "/");

            let shouldCopyAsset = false;
            let fileContentForHash;
            try {
              fileContentForHash = await fs.readFile(fullAssetPath);
            } catch (readErr) {
              this.log.error(
                `[PhpProcessor] Failed to read srcset asset for hashing: ${fullAssetPath}. Error: ${readErr.message}`,
              );
              newSrcsetEntries.push(`${assetPath} ${descriptor}`.trim()); // Keep original if source can't be read
              continue; // Skip to next srcset entry
            }

            const assetHash = this._hashContent(fileContentForHash);
            const cachedAssetHash = this.processedImageCache.get(newFileName);
            const outputImageExists = await fs.pathExists(destinationPath);

            if (force) {
              this.log.debug(
                `[PhpProcessor] (srcset) Force enabled. Copying asset: ${newFileName}`,
              );
              shouldCopyAsset = true;
            } else if (!outputImageExists) {
              this.log.debug(
                `[PhpProcessor] (srcset) Output asset file does not exist: ${destinationPath}. Copying.`,
              );
              shouldCopyAsset = true;
            } else if (cachedAssetHash !== assetHash) {
              this.log.debug(
                `[PhpProcessor] (srcset) Asset content hash changed for ${newFileName}. Copying.`,
              );
              shouldCopyAsset = true;
            } else {
              this.log.debug(
                `[PhpProcessor] (srcset) Asset ${newFileName} is cached and unchanged, and output exists. No copy needed.`,
              );
            }

            if (shouldCopyAsset) {
              await fs.copy(fullAssetPath, destinationPath);
              this.processedImageCache.set(newFileName, assetHash);
              assetsCopiedCount++;
              this.log.debug(
                `[PhpProcessor] Copied srcset asset: ${path.basename(
                  fullAssetPath,
                )} to ${publicUrl}`,
              );
            }
            assetPath = publicUrl; // Always update to public URL if it was an eligible asset
          } else {
            const isFragmentOrDynamic =
              assetPath.startsWith("#") ||
              assetPath.startsWith("$") ||
              assetPath.startsWith("<") ||
              assetPath.includes("<?") ||
              assetPath.includes("{{") ||
              assetPath.trim() === "";
            if (!isFragmentOrDynamic && !fs.existsSync(fullAssetPath)) {
              this.log.warn(
                `[PhpProcessor] Referenced local srcset asset not found, leaving path as-is: '${assetPath}' (resolved: ${fullAssetPath}). Image may not render.`,
              );
            }
          }
          newSrcsetEntries.push(`${assetPath} ${descriptor}`.trim());
        }
        newAttrValue = newSrcsetEntries.join(", ");
      } else {
        // Logic for single attributes (src, href, etc.)
        const fullAssetPath = path.resolve(currentFileDir, originalValue);

        const isFragmentOrDynamic =
          originalValue.startsWith("#") ||
          originalValue.startsWith("$") ||
          originalValue.startsWith("<") ||
          originalValue.includes("<?") ||
          originalValue.includes("{{") ||
          originalValue.trim() === "";

        if (!isFragmentOrDynamic && !fs.existsSync(fullAssetPath)) {
          this.log.warn(
            `[PhpProcessor] Referenced local asset not found, leaving path as-is: '${originalValue}' (resolved: ${fullAssetPath}). Image may not render.`,
          );
        }

        if (fs.existsSync(fullAssetPath) && this.isAssetEligibleForCopy(fullAssetPath)) {
          const newFileName = this._generateUniqueFileName(fullAssetPath);
          const destinationPath = path.join(this.options.publicImgDir, newFileName);
          const publicUrl = path
            .join(this.options.publicPathPrefix, newFileName)
            .replace(/\\/g, "/");

          let shouldCopyAsset = false;
          let fileContentForHash;
          try {
            fileContentForHash = await fs.readFile(fullAssetPath);
          } catch (readErr) {
            this.log.error(
              `[PhpProcessor] Failed to read single asset for hashing: ${fullAssetPath}. Error: ${readErr.message}`,
            );
            continue; // Skip this asset
          }

          const assetHash = this._hashContent(fileContentForHash);
          const cachedAssetHash = this.processedImageCache.get(newFileName);
          const outputImageExists = await fs.pathExists(destinationPath);

          if (force) {
            this.log.debug(`[PhpProcessor] (single) Force enabled. Copying asset: ${newFileName}`);
            shouldCopyAsset = true;
          } else if (!outputImageExists) {
            this.log.debug(
              `[PhpProcessor] (single) Output asset file does not exist: ${destinationPath}. Copying.`,
            );
            shouldCopyAsset = true;
          } else if (cachedAssetHash !== assetHash) {
            this.log.debug(
              `[PhpProcessor] (single) Asset content hash changed for ${newFileName}. Copying.`,
            );
            shouldCopyAsset = true;
          } else {
            this.log.debug(
              `[PhpProcessor] (single) Asset ${newFileName} is cached and unchanged, and output exists. No copy needed.`,
            );
          }

          if (shouldCopyAsset) {
            await fs.copy(fullAssetPath, destinationPath);
            this.processedImageCache.set(newFileName, assetHash);
            assetsCopiedCount++;
            this.log.debug(
              `[PhpProcessor] Copied asset: ${path.basename(fullAssetPath)} to ${publicUrl}`,
            );
          }
          newAttrValue = publicUrl; // Always update to public URL if it was an eligible asset
        }
      }

      if (newAttrValue !== originalValue) {
        replacements.push({
          original: originalAttributeMatch,
          replacement: `${attrName}=${quote}${newAttrValue}${quote}`,
        });
      }
    }

    // Apply replacements
    for (const rep of replacements) {
      processedContent = processedContent.split(rep.original).join(rep.replacement);
    }

    return { processedContent, assetsCopiedCount };
  }

  isAssetEligibleForCopy(filePath) {
    const ext = path.extname(filePath).toLowerCase();
    const imageExtensions = [".jpg", ".jpeg", ".png", ".gif", ".svg", ".webp"];
    return imageExtensions.includes(ext);
  }

  _generateUniqueFileName(originalPath) {
    // Preserve subdirectory structure relative to srcImgDir (e.g. ecommerce/logo_globe.png)
    // Fixes flattening bug where ecommerce/logo_globe.png was copied to /public/assets/img/logo_globe.png
    const relative = path.relative(this.options.srcImgDir, originalPath);
    const isOutside = relative.startsWith("..") || path.isAbsolute(relative);
    const effectiveRelative = isOutside ? path.basename(originalPath) : relative;
    const parsed = path.parse(effectiveRelative);
    const dir = parsed.dir;

    if (this.options.shouldHashImages) {
      try {
        const fileContent = fs.readFileSync(originalPath);
        const hash = crypto.createHash("md5").update(fileContent).digest("hex").substring(0, 8);
        const fileName = `${parsed.name}-${hash}${parsed.ext}`;
        return dir ? path.join(dir, fileName) : fileName;
      } catch (error) {
        this.log.error(
          `[PhpProcessor] Failed to read file for hashing in _generateUniqueFileName: ${originalPath}. Falling back to original name. Error: ${error.message}`,
        );
        return effectiveRelative;
      }
    } else {
      return effectiveRelative;
    }
  }

  /**
   * Handles a single PHP file change detected by the watcher.
   * This method processes the file and then triggers a browser reload.
   */
  async handleFileChange(filePath, force = false) {
    if (isBuildMode) {
      // In build mode, just process without reloads
      await this.processView(filePath, force, { skipReload: true });
      return;
    }
    const relativePath = path.relative(this.options.srcDir, filePath).replace(/\\/g, "/");

    // Use the new helper method
    if (this._shouldExcludeFile(relativePath)) {
      this.log.debug(`Skipping excluded file change: ${relativePath}`);
      return;
    }
    const wasProcessed = await this.processView(filePath, force);
    if (wasProcessed) {
      this.log.info(`File change processed: ${path.relative(this.options.srcDir, filePath)}`);
      if (this.reloadManagerInstance) {
        this.reloadManagerInstance.triggerDebouncedReload(
          `PHP file changed: ${path.basename(filePath)}`,
        );
      } else {
        this.log.warn("ReloadManager instance is not available for debounced reload.");
      }
    }
  }

  /**
   * Handles a single PHP file removal detected by the watcher.
   * This method removes the processed file and then triggers a browser reload.
   */
  async handleFileRemove(filePath) {
    try {
      const relativePath = path.relative(this.options.srcDir, filePath).replace(/\\/g, "/");

      if (this._shouldExcludeFile(relativePath)) {
        this.log.debug(`Skipping excluded file removal: ${relativePath}`);
        return;
      }
      const cachedEntry = this.processedFileCache.get(relativePath);
      const outFilePath = cachedEntry
        ? cachedEntry.outputPath
        : path.join(this.options.outDir, relativePath);

      if (await fs.pathExists(outFilePath)) {
        await fs.remove(outFilePath);
        this.log.info(`Removed processed view: ${relativePath}`);
      } else {
        this.log.warn(`Tried to remove non-existent file: ${filePath}`);
      }

      this.processedFileCache.delete(relativePath); // Remove from cache
      await this._saveCache(); // Save updated cache

      if (this.reloadManagerInstance) {
        this.reloadManagerInstance.triggerDebouncedReload(`PHP file '${relativePath}' removed.`);
      } else {
        this.log.warn("ReloadManager instance is not available for debounced reload.");
      }
    } catch (error) {
      if (error.code === "ENOENT") {
        this.log.warn(
          `File '${filePath}' was already gone when attempting to remove. Ignoring ENOENT error.`,
        );
      } else {
        this.log.error(`Failed to remove file '${filePath}'. Error: ${error.message}`, error);
        throw error;
      }
    }
  }

  _escapeRegExp(string) {
    return string.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
  }

  /**
   * Check if a file should be excluded based on excludeFiles patterns
   * @param {string} relativePath - Path relative to srcDir
   * @returns {boolean} True if file should be excluded
   */
  /**
   * Check if a file should be excluded based on excludeFiles patterns
   * @param {string} relativePath - Path relative to srcDir
   * @returns {boolean} True if file should be excluded
   */
  _shouldExcludeFile(relativePath) {
    return this.options.excludeFiles.some((excludePattern) => {
      if (excludePattern === relativePath) {
        return true;
      }

      // Handle glob patterns if minimatch is available
      if (this.minimatch) {
        return this.minimatch(relativePath, excludePattern);
      }

      // Fallback to simple string matching
      if (excludePattern.includes("**") || excludePattern.includes("*")) {
        // Can't handle globs without minimatch
        return false;
      }
      return relativePath.startsWith(excludePattern);
    });
  }

  close() {
    this.log.info("Processor closing.");
    return Promise.resolve();
  }
}

module.exports = PhpProcessor;
