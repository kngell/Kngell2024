const WebSocket = require("ws");
const logger = require("../Utils/logger");
const debounce = require("lodash.debounce");

const isBuildMode =
  process.env.npm_lifecycle_event === "build" ||
  process.env.NODE_ENV === "production" ||
  !process.argv.includes("serve");
class ReloadManager {
  constructor() {
    this.devServer = null;
    this.log = logger.createChildLogger("ReloadManager");
    this.isInitialized = false;
    this.initialReloadAlreadyTriggered = false; // New flag for the *very first* reload

    this._debouncedSendFullReload = debounce(
      (reason) => this._sendFullReload(reason),
      100 // Debounce for 100ms
    );
    this._debouncedSendCSSReload = debounce((reason) => this._sendCSSReload(reason), 100);
  }

  initialize(devServer) {
    if (this.isInitialized) {
      this.log.debug("ReloadManager already initialized. Skipping.");
      return;
    }
    this.devServer = devServer;
    this.isInitialized = true;
    this.log.info("ReloadManager: devServer instance configured.");
  }

  _sendFullReload(reason) {
    this._sendMessage({ type: "full-reload", reason: reason });
  }

  _sendCSSReload(reason) {
    this._sendMessage({ type: "css-update", reason: reason });
  }

  _sendMessage(message) {
    if (
      !this.isInitialized ||
      !this.devServer ||
      !this.devServer.webSocketServer ||
      !this.devServer.webSocketServer.clients
    ) {
      this.log.warn(
        `Cannot send reload command: ReloadManager not fully initialized or no clients connected. Reason: ${message.reason}`
      );
      return;
    }

    const clients = this.devServer.webSocketServer.clients;
    const clientCount = clients.size ?? clients.length ?? 0;
    this.log.info(
      `Triggering ${message.type} due to: ${message.reason} | clients: ${clientCount}`
    );

    if (clientCount === 0) {
      this.log.warn(`No WebSocket clients connected — browser will not reload. Check that https://localhost:3003/__dev__/reload-client.js is loaded and WS to wss://localhost:3003/ws is connected (see Browser Console). Reason: ${message.reason}`);
      return;
    }

    let sent = 0;
    clients.forEach((client) => {
      if (client.readyState === WebSocket.OPEN) {
        client.send(JSON.stringify(message));
        sent++;
      }
    });
    this.log.debug(`Sent '${message.type}' message to ${sent}/${clientCount} clients.`);
  }

  // Public method to trigger a full reload, potentially debounced
  // This will now always attempt to send if called.
  triggerDebouncedReload(reason = "Unknown change") {
    this._debouncedSendFullReload(reason);
  }

  triggerCSSReload(reason = "CSS updated") {
    this._debouncedSendCSSReload(reason);
  }

  // Use this only for specific, non-debounced reloads if absolutely necessary
  triggerImmediateReload(reason = "Unknown change") {
    this._sendFullReload(reason); // Send immediately
  }

  // Kept for compatibility, but disabled for the initial boot path to prevent extra compile cycles.
  triggerInitialReload(reason = "Initial setup complete") {
    this.log.debug(`[ReloadManager] Initial reload request ignored for reason: ${reason}`);
  }

  cleanup() {
    this._debouncedSendFullReload.cancel();
    this.devServer = null;
    this.isInitialized = false;
    this.initialReloadAlreadyTriggered = false;
    this.log.info("ReloadManager cleaned up.");
  }

  logClientCount() {
    if (
      this.devServer &&
      this.devServer.webSocketServer &&
      this.devServer.webSocketServer.clients
    ) {
      this.log.debug(`Current WebSocket clients: ${this.devServer.webSocketServer.clients.size}`);
    } else {
      this.log.warn(
        "Attempted to log client count, but devServer.webSocketServer or clients property is not ready."
      );
    }
  }
}

module.exports = ReloadManager;
