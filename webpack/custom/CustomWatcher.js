// custom/CustomWatcher.js
const chokidar = require("chokidar");
const logger = require("../Utils/logger");
const path = require("path");

// Detect build mode
const isBuildMode =
  process.env.npm_lifecycle_event === "build" ||
  process.env.NODE_ENV === "production" ||
  !process.argv.includes("serve");

class CustomWatcher {
  constructor(options, phpProcessorInstance, reloadManagerInstance) {
    if (!options || !Array.isArray(options.watchPaths)) {
      throw new Error("CustomAssetWatcher: Missing 'watchPaths' in options.");
    }
    if (!phpProcessorInstance) {
      throw new Error("CustomAssetWatcher: 'phpProcessorInstance' is required.");
    }
    if (!reloadManagerInstance) {
      throw new Error("CustomAssetWatcher: 'reloadManagerInstance' is required.");
    }

    this.options = {
      watchPaths: options.watchPaths,
      exclude: new Set(options.exclude || []),
      disableWatch: options.disableWatch || false,
    };

    this.log = logger.createChildLogger("CustomWatcher");
    this.watcher = null;

    this.phpProcessor = phpProcessorInstance;
    this.reloadManager = reloadManagerInstance;

    this.handleFileAdd = this.handleFileAdd.bind(this);
    this.handleFileChange = this.handleFileChange.bind(this);
    this.handleFileRemove = this.handleFileRemove.bind(this);

    this.isInitialized = false;
    this.initialSyncComplete = false;

    this.log.debug(`CustomWatcher initialized (mode: ${isBuildMode ? "build" : "dev"})`);
  }

  async initialize() {
    if (isBuildMode) {
      // In build mode, just run sync and don't start watcher
      this.log.info("Build mode: Running PHP sync without watcher...");
      await this.phpProcessor.syncAllViews();
      this.log.info("Build mode: PHP sync completed");
      this.isInitialized = true;
      return;
    }

    // Dev mode - normal behavior with watcher
    if (this.isInitialized) {
      this.log.debug("CustomAssetWatcher already initialized. Skipping.");
      return;
    }

    this.log.info("Setting up custom watchers for: " + this.options.watchPaths.join(", "));

    try {
      this.log.info("Starting initial PHP files sync...");
      await this.phpProcessor.syncAllViews();
      this.log.info("Initial PHP files sync completed.");

      this.initialSyncComplete = true;

      if (!this.options.disableWatch) {
        this.watcher = chokidar.watch(this.options.watchPaths, {
          ignored: [/(^|[\/\\])\../, ...this.options.exclude],
          persistent: true,
          ignoreInitial: true,
          ignorePermissionErrors: true,
          followSymlinks: false,
          atomic: true,
          awaitWriteFinish: {
            stabilityThreshold: 100,
            pollInterval: 100,
          },
        });

        this.watcher
          .on("add", this.handleFileAdd)
          .on("change", this.handleFileChange)
          .on("unlink", this.handleFileRemove)
          .on("error", (error) => this.log.error(`Watcher error: ${error}`));

        this.log.info("Custom asset watcher ready.");
      } else {
        this.log.info("Custom asset watcher disabled by configuration.");
      }

      this.isInitialized = true;
    } catch (error) {
      this.log.error("Error initializing CustomAssetWatcher:", error);
      throw error;
    }
  }

  // Handle 'add' event from chokidar
  async handleFileAdd(filePath) {
    if (isBuildMode) return; // Ignore in build mode

    if (!this.initialSyncComplete) {
      this.log.debug(`[Watcher] Deferring 'add' processing for ${filePath}...`);
      return;
    }
    this.log.debug(`[Watcher] File added: ${filePath}`);
    await this._processWatcherEvent(filePath, "add");
  }

  // Handle 'change' event from chokidar
  async handleFileChange(filePath) {
    if (isBuildMode) return; // Ignore in build mode

    if (!this.initialSyncComplete) {
      this.log.debug(`[Watcher] Deferring 'change' processing for ${filePath}...`);
      return;
    }
    this.log.debug(`[Watcher] File changed: ${filePath}`);
    await this._processWatcherEvent(filePath, "change");
  }

  async handleFileRemove(filePath) {
    if (isBuildMode) return; // Ignore in build mode

    if (!this.initialSyncComplete) {
      this.log.debug(`[Watcher] Deferring 'unlink' processing for ${filePath}...`);
      return;
    }
    this.log.debug(`[Watcher] File removed: ${filePath}`);

    const ext = path.extname(filePath).toLowerCase();

    if (ext === ".php") {
      await this.phpProcessor.handleFileRemove(filePath);
    } else {
      this.log.debug(`[Watcher] Static asset removed: ${filePath}. Triggering reload.`);
      this.reloadManager.triggerDebouncedReload(`Static asset removed: ${path.basename(filePath)}`);
    }
  }

  async _processWatcherEvent(filePath, eventType) {
    if (isBuildMode) return; // Ignore in build mode

    if (!this.initialSyncComplete) {
      this.log.debug(`[Watcher] Skipping event processing for ${filePath} during initial setup.`);
      return;
    }

    const ext = path.extname(filePath).toLowerCase();

    if ([".php"].includes(ext)) {
      this.log.debug(`PHP file ${eventType}: ${filePath}`);

      if (eventType === "add" || eventType === "change") {
        await this.phpProcessor.handleFileChange(filePath);
      } else if (eventType === "unlink") {
        await this.phpProcessor.handleFileRemove(filePath);
      }
    } else {
      this.log.debug(`[Watcher] Other file ${eventType}: ${filePath}`);
      const reloadMessage = `Asset file '${path.basename(filePath)}' ${
        eventType === "add" ? "added" : eventType === "change" ? "changed" : "removed"
      }.`;
      if (this.reloadManager) {
        this.reloadManager.triggerDebouncedReload(reloadMessage);
      }
    }
  }

  async close() {
    if (this.watcher) {
      await this.watcher.close();
      this.log.info("Custom asset watcher closed.");
    }
    this.isInitialized = false;
    this.initialSyncComplete = false;
  }
}

module.exports = CustomWatcher;
