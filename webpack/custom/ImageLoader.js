// imageLoader.js
const fs = require("fs-extra");
const path = require("path");
const crypto = require("crypto");
const logger = require("../Utils/logger");

class ImageLoader {
  constructor(config = {}) {
    this.log = logger.createChildLogger("ImageLoader");

    this.config = {
      srcBase: path.resolve(process.cwd(), "src/assets/img/"),
      publicBase: path.resolve(process.cwd(), "public/assets/img/"),
      images: [],
      overwrite: true,
      force: false,
      cacheFile: path.join(process.cwd(), ".cache/image-loader-cache.json"),
      ...config
    };

    this.results = {
      copied: [],
      skipped: []
    };

    this.compiler = null;

    // Cache
    this.fileCache = new Map();
    this.loadCache();

    // Log the actual paths for debugging
    this.log.info(`📂 Source base directory: ${this.config.srcBase}`);
    this.log.info(`📂 Destination base directory: ${this.config.publicBase}`);
  }

  /**
   * Get list of files to process from the configuration
   */
  async getFilesToProcess() {
    const files = [];
    const seen = new Set();

    for (const item of this.config.images) {
      // Skip patterns
      if (typeof item === "object" && item.pattern) {
        this.log.warn(
          `Patterns are not supported. Please list files explicitly: ${JSON.stringify(item)}`
        );
        continue;
      }

      try {
        // Handle string items (explicit file paths)
        if (typeof item === "string") {
          const srcPath = path.join(this.config.srcBase, item);

          // DEBUG: Log the full path being checked
          this.log.debug(`🔍 Checking: ${srcPath}`);

          const exists = await fs.pathExists(srcPath);

          if (exists) {
            const destPath = path.join(this.config.publicBase, item);
            const key = `${srcPath}:${destPath}`;
            if (!seen.has(key)) {
              seen.add(key);
              files.push({
                src: srcPath,
                dest: destPath,
                relativePath: item
              });
              this.log.debug(`✅ Found: ${item}`);
            }
          } else {
            this.log.warn(`❌ Source file not found: ${srcPath}`);

            // Try to list directory contents to debug
            try {
              const dirPath = path.dirname(srcPath);
              if (await fs.pathExists(dirPath)) {
                const files = await fs.readdir(dirPath);
                this.log.debug(`📁 Files in ${dirPath}: ${files.join(", ")}`);
              } else {
                this.log.debug(`📁 Directory does not exist: ${dirPath}`);
              }
            } catch (dirError) {
              this.log.debug(`Could not list directory: ${dirError.message}`);
            }
          }
        } else if (item.category && Array.isArray(item.files)) {
          // Category-based files
          for (const file of item.files) {
            const relativePath = path.join(item.category, file);
            const srcPath = path.join(this.config.srcBase, item.category, file);

            this.log.debug(`🔍 Checking category file: ${srcPath}`);

            const exists = await fs.pathExists(srcPath);

            if (exists) {
              const destPath = path.join(this.config.publicBase, item.category, file);
              const key = `${srcPath}:${destPath}`;
              if (!seen.has(key)) {
                seen.add(key);
                files.push({
                  src: srcPath,
                  dest: destPath,
                  relativePath
                });
                this.log.debug(`✅ Found category file: ${relativePath}`);
              }
            } else {
              this.log.warn(`❌ Category file not found: ${srcPath}`);
            }
          }
        }
      } catch (error) {
        this.log.error(`Error processing item: ${JSON.stringify(item)}`, error);
      }
    }

    this.log.info(`📋 Found ${files.length} files to process`);
    return files;
  }

  /**
   * Check if file needs to be copied
   */
  async needsCopy(srcPath, destPath) {
    if (this.config.force) {
      return true;
    }

    const cacheKey = `${srcPath}:${destPath}`;
    const cached = this.fileCache.get(cacheKey);

    try {
      // Check if destination exists
      if (!(await fs.pathExists(destPath))) {
        this.log.debug(`📦 Destination missing, will copy: ${path.basename(srcPath)}`);
        return true;
      }

      const srcStats = await fs.stat(srcPath);

      // If we have cache, check if file changed
      if (cached) {
        const changed =
          srcStats.size !== cached.size || Math.abs(srcStats.mtimeMs - cached.mtime) > 1000;
        if (changed) {
          this.log.debug(`📦 File changed, will copy: ${path.basename(srcPath)}`);
        }
        return changed;
      }

      // No cache entry, always copy
      this.log.debug(`📦 No cache entry, will copy: ${path.basename(srcPath)}`);
      return true;
    } catch (error) {
      this.log.debug(`Error checking file, will copy: ${error.message}`);
      return true;
    }
  }
  apply(compiler) {
    this.compiler = compiler;
    this.log.info("🔄 Registering ImageLoader as webpack plugin");

    const targetCompiler = compiler.compilers ? compiler.compilers[0] : compiler;

    // Helper function to safely register hooks
    const registerHook = (hookName, handler) => {
      const hook = targetCompiler.hooks[hookName];
      if (!hook) return;

      try {
        // Check the hook's constructor name or tapAsync/tapPromise availability
        if (hook.constructor.name === "AsyncSeriesHook") {
          // Async hook - can use tapPromise
          hook.tapPromise("ImageLoader", handler);
          this.log.debug(`✅ Registered async hook: ${hookName}`);
        } else if (typeof hook.tapPromise === "function") {
          // Has tapPromise method
          hook.tapPromise("ImageLoader", handler);
          this.log.debug(`✅ Registered promise hook: ${hookName}`);
        } else {
          // Sync hook - don't register async handlers
          this.log.debug(`⏭️ Skipping sync hook: ${hookName}`);
          // Optionally register a sync handler that calls the async function
          // hook.tap("ImageLoader", (...args) => {
          //   handler(...args).catch(err => this.log.error(`Error in ${hookName}:`, err));
          // });
        }
      } catch (error) {
        // Silently skip or use debug level
        this.log.debug(`Could not register hook ${hookName}: ${error.message}`);
      }
    };

    // Register only async-compatible hooks
    registerHook("beforeRun", async () => {
      await this.load();
    });

    registerHook("run", async () => {
      await this.load();
    });

    registerHook("watchRun", async () => {
      await this.load();
    });

    // Handle thisCompilation separately (it's always sync)
    if (targetCompiler.hooks.thisCompilation) {
      targetCompiler.hooks.thisCompilation.tap("ImageLoader", (compilation) => {
        this.compilation = compilation;
      });
    }

    // Load immediately as fallback
    this.load().catch((err) => this.log.error("Initial load failed:", err));
  }

  /**
   * Main load method
   */
  async load() {
    const startTime = Date.now();
    this.log.info("🚀 Starting image load process...");

    try {
      const filesToProcess = await this.getFilesToProcess();

      if (filesToProcess.length === 0) {
        this.log.warn("⚠️ No files to process");
        return;
      }

      this.log.info(`📋 Processing ${filesToProcess.length} files`);

      let copied = 0;
      let skipped = 0;

      for (const file of filesToProcess) {
        const needsCopy = await this.needsCopy(file.src, file.dest);

        if (needsCopy) {
          await this.copyFile(file);
          copied++;
          this.results.copied.push(file.relativePath);
        } else {
          skipped++;
          this.results.skipped.push(file.relativePath);
        }
      }

      this.saveCache();

      const totalTime = ((Date.now() - startTime) / 1000).toFixed(1);

      this.log.info(`✨ Image processing completed in ${totalTime}s`);

      if (copied > 0) {
        this.log.success(`✅ Copied ${copied} files to public/assets/img/`);
      }

      if (skipped > 0) {
        this.log.info(`⏭️  Skipped ${skipped} files (already up to date)`);
      }
    } catch (error) {
      this.log.error("❌ Error during image load:", error);
    }
  }

  /**
   * Copy a single file
   */
  async copyFile(file) {
    try {
      await fs.ensureDir(path.dirname(file.dest));
      await fs.copy(file.src, file.dest, {
        overwrite: true,
        preserveTimestamps: true
      });

      const stats = await fs.stat(file.src);
      const cacheKey = `${file.src}:${file.dest}`;
      this.fileCache.set(cacheKey, {
        size: stats.size,
        mtime: stats.mtimeMs
      });

      if (this.compilation) {
        const publicPath = path.relative(this.config.publicBase, file.dest);
        const content = await fs.readFile(file.src);
        const { RawSource } = this.compiler.webpack.sources;
        this.compilation.emitAsset(publicPath, new RawSource(content));
      }

      this.log.success(`✅ Copied: ${file.relativePath}`);
    } catch (error) {
      this.log.error(`❌ Failed to copy ${file.relativePath}:`, error);
    }
  }

  /**
   * Load cache from disk
   */
  loadCache() {
    try {
      if (fs.existsSync(this.config.cacheFile)) {
        const cacheData = JSON.parse(fs.readFileSync(this.config.cacheFile, "utf8"));
        this.fileCache = new Map(Object.entries(cacheData));
        this.log.debug(`📦 Loaded cache with ${this.fileCache.size} entries`);
      }
    } catch (error) {
      this.log.debug("No existing cache found");
    }
  }

  /**
   * Save cache to disk
   */
  saveCache() {
    try {
      const cacheDir = path.dirname(this.config.cacheFile);
      fs.ensureDirSync(cacheDir);

      const cacheObject = {};
      for (const [key, value] of this.fileCache) {
        cacheObject[key] = value;
      }

      fs.writeFileSync(this.config.cacheFile, JSON.stringify(cacheObject, null, 2));
      this.log.debug(`💾 Saved cache with ${this.fileCache.size} entries`);
    } catch (error) {
      this.log.error("Failed to save cache", error);
    }
  }
}

module.exports = ImageLoader;
