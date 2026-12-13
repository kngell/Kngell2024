class SuppressWatchpackErrorsPlugin {
  apply(compiler) {
    compiler.hooks.afterDone.tap(this.constructor.name, () => {
      const originalError = console.error;
      const originalStderrWrite = process.stderr.write;

      const isWatchpackError = (data) => {
        const str = data.toString ? data.toString() : String(data);
        return str.includes("Watchpack Error") && str.includes("/home");
      };

      console.error = function (...args) {
        const message = args[0];
        if (typeof message === "string" && isWatchpackError(message)) {
          return;
        }
        return originalError.apply(console, args);
      };

      process.stderr.write = function (data, ...args) {
        if (isWatchpackError(data)) {
          return true;
        }
        return originalStderrWrite.apply(process.stderr, [data, ...args]);
      };
    });
  }
}

module.exports = SuppressWatchpackErrorsPlugin;
