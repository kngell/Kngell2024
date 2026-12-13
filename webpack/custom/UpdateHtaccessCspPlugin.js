const fs = require("fs").promises;
const path = require("path");
const { shouldEmit } = require("../Utils/emitHelpers");
const { createChildLogger } = require("../Utils/logger");

class UpdateHtaccessCspPlugin {
  constructor(options) {
    this.csp = options.csp;
    this.cspFilePath = options.cspFilePath;
    this.alreadyRun = false;
    this.htaccessPath = path.resolve(process.cwd(), ".htaccess");
    this.logger = createChildLogger("UpdateHtaccessCspPlugin");
    this.stats = {
      readOperations: 0,
      writeOperations: 0,
      updateAttempts: 0,
    };
  }

  apply(compiler) {
    compiler.hooks.thisCompilation.tap(this.constructor.name, (compilation) => {
      const relativePath = path.relative(process.cwd(), this.htaccessPath);
      compilation.fileDependencies.add(relativePath);
    });

    compiler.hooks.afterCompile.tapPromise(this.constructor.name, async (compilation) => {
      if (this.alreadyRun) {
        this.logger.trace("Plugin already executed in this compilation");
        return;
      }

      const changedFiles = compilation.__changedFiles || new Set();
      const watchedFiles = this.cspFilePath ? [this.cspFilePath] : [];
      const forceEmit = false;

      if (!shouldEmit(changedFiles, watchedFiles, forceEmit)) {
        this.logger.info("No changes detected in CSP configuration - skipping .htaccess update");
        return;
      }

      try {
        const result = await this.updateHtaccessFile();

        if (result.updated) {
          this.logger.success("Successfully updated CSP in .htaccess file", {
            newCsp: this.csp,
            ...this.stats,
          });
        } else {
          this.logger.info("CSP in .htaccess was already up to date", this.stats);
        }
      } catch (err) {
        this.logger.error("Failed to update .htaccess CSP", {
          error: err.message,
          stack: err.stack,
          ...this.stats,
        });
        throw err;
      } finally {
        this.alreadyRun = true;
      }
    });
  }

  async updateHtaccessFile() {
    try {
      this.stats.readOperations++;
      this.logger.trace("Reading .htaccess file", { path: this.htaccessPath });
      let data = await fs.readFile(this.htaccessPath, "utf-8");

      // const cspRegex = /Header set Content-Security-Policy \".*\"/;
      // const newCspLine = `Header set Content-Security-Policy \"${this.csp}\"`;
      const cspRegex = /Header set Content-Security-Policy ".*"/;
      const newCspLine = `Header set Content-Security-Policy "${this.csp}"`;

      let newData;
      let wasUpdated = false;
      let updateMethod = "none";

      if (cspRegex.test(data)) {
        this.logger.debug("Existing CSP directive found - attempting update");
        newData = data.replace(cspRegex, newCspLine);
        wasUpdated = newData !== data;
        updateMethod = wasUpdated ? "replaced" : "unchanged";
      } else {
        this.logger.debug("No existing CSP directive found - adding new one");
        const referrerPolicyRegex = /(Header always set Referrer-Policy.*\n)/;

        if (referrerPolicyRegex.test(data)) {
          this.logger.debug("Found Referrer-Policy directive - inserting CSP after it");
          newData = data.replace(referrerPolicyRegex, `$1    ${newCspLine}\n`);
          wasUpdated = true;
          updateMethod = "inserted-after-referrer";
        } else {
          this.logger.debug("No suitable anchor found - appending CSP to end of file");
          newData = `${data}\n${newCspLine}\n`;
          wasUpdated = true;
          updateMethod = "appended";
        }
      }

      this.stats.updateAttempts++;
      this.stats.updateMethod = updateMethod;

      if (wasUpdated) {
        this.stats.writeOperations++;
        this.logger.trace("Writing updated .htaccess file");
        await fs.writeFile(this.htaccessPath, newData, "utf-8");
        return { updated: true };
      }

      return { updated: false };
    } catch (err) {
      if (err.code === "ENOENT") {
        this.logger.error(".htaccess file not found", {
          path: this.htaccessPath,
          ...this.stats,
        });
        throw new Error(`.htaccess file not found at ${this.htaccessPath}`);
      }
      this.logger.error("File system operation failed", {
        error: err.message,
        ...this.stats,
      });
      throw err;
    }
  }
}

module.exports = UpdateHtaccessCspPlugin;
