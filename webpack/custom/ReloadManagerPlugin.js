class ReloadManagerPlugin {
  constructor(reloadManagerInstance) {
    this.reloadManagerInstance = reloadManagerInstance;
  }

  apply(compiler) {}

  getReloadManager() {
    return this.reloadManagerInstance;
  }
}

module.exports = ReloadManagerPlugin;
