const { createChildLogger } = require("../Utils/logger");
const logger = createChildLogger("SvgSpritePlugin");
class WebpackWatcherDebuggerPlugin {
  apply(compiler) {
    // This hook is fired when the watcher is about to run a compilation cycle.
    compiler.hooks.watchRun.tap("WebpackWatcherDebuggerPlugin", (compilation) => {
      logger.debug("\n[WebpackWatcherDebuggerPlugin] --- Watch Run Started ---");
      // You can access compilation.fileDependencies or other properties here if needed
    });

    // This is the MOST IMPORTANT hook for your case.
    // It's fired when a file is detected as changed/invalidated,
    // which triggers a new compilation.
    compiler.hooks.invalid.tap("WebpackWatcherDebuggerPlugin", (filePath, changeTime) => {
      const formattedTime = new Date(changeTime).toLocaleTimeString();
      logger.debug(
        `[WebpackWatcherDebuggerPlugin] 🚨 File invalidated: ${filePath} at ${formattedTime}`,
      );
      logger.debug("[WebpackWatcherDebuggerPlugin] Triggering a new compilation...");
    });

    // This hook is fired when a compilation finishes.
    compiler.hooks.done.tap("WebpackWatcherDebuggerPlugin", (stats) => {
      logger.debug(`[WebpackWatcherDebuggerPlugin] --- Compilation Finished ---`);
      if (stats.hasErrors()) {
        logger.error("[WebpackWatcherDebuggerPlugin] Compilation had errors!");
      }
    });

    // Optional: Log when the watcher is closed (e.g., when you stop webpack serve)
    compiler.hooks.watchClose.tap("WebpackWatcherDebuggerPlugin", () => {
      logger.debug("[WebpackWatcherDebuggerPlugin] Watcher closed.");
    });
  }
}

module.exports = WebpackWatcherDebuggerPlugin;
