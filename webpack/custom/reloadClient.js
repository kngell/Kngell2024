/**
 * Browser-side client for handling custom dev server reload signals
 * This script should be injected into the HTML via devMiddleware
 */

(function initReloadClient() {
  const protocol = window.location.protocol === "https:" ? "wss:" : "ws:";
  const host = window.location.hostname;
  const port = 3003;
  const wsPath = "/ws";
  const wsUrl = `${protocol}//${host}:${port}${wsPath}`;

  let ws = null;
  let reconnectAttempts = 0;
  const maxReconnectAttempts = 30;
  const reconnectDelay = 1000; // 1 second

  function connect() {
    try {
      ws = new WebSocket(wsUrl);

      ws.onopen = function () {
        console.log("✅ [DevServer] Connected to reload server");
        reconnectAttempts = 0;
      };

      ws.onmessage = function (event) {
        try {
          const message = JSON.parse(event.data);

          if (message.type === "full-reload") {
            console.log(`🔄 [DevServer] Full reload triggered: ${message.reason}`);
            setTimeout(() => {
              window.location.reload();
            }, 100);
          } else if (message.type === "css-update") {
            console.log(`🎨 [DevServer] CSS update detected: ${message.reason}`);
            reloadCss();
          }
        } catch (error) {
          console.error("[DevServer] Failed to parse reload message:", error);
        }
      };

      ws.onerror = function (error) {
        console.error("[DevServer] WebSocket error:", error);
      };

      ws.onclose = function () {
        console.warn("[DevServer] Disconnected from reload server");
        attemptReconnect();
      };
    } catch (error) {
      console.error("[DevServer] Failed to create WebSocket:", error);
      attemptReconnect();
    }
  }

  function attemptReconnect() {
    if (reconnectAttempts < maxReconnectAttempts) {
      reconnectAttempts++;
      console.log(
        `🔗 [DevServer] Attempting to reconnect (${reconnectAttempts}/${maxReconnectAttempts})...`
      );
      setTimeout(connect, reconnectDelay);
    } else {
      console.error("[DevServer] Max reconnection attempts reached. Giving up.");
    }
  }

  function reloadCss() {
    const links = document.querySelectorAll('link[rel="stylesheet"]');
    links.forEach((link) => {
      const href = link.getAttribute("href");
      if (href) {
        // Add a cache-busting query parameter
        const separator = href.includes("?") ? "&" : "?";
        link.setAttribute("href", `${href}${separator}t=${Date.now()}`);
      }
    });
    console.log(`🎨 [DevServer] CSS reloaded (${links.length} stylesheets updated)`);
  }

  // Wait for page to be ready before connecting
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", connect);
  } else {
    connect();
  }
})();
