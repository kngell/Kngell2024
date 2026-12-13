const path = require("path");
const fs = require("fs");
const logger = require("../Utils/logger");

const log = logger.createChildLogger("DevServer");

const dev_server = (
  csp,
  shouldWritePlugin,
  reloadManagerInstance,
  phpProcessorInstance,
  customAssetWatcherInstance
) => {
  return {
    host: "localhost",
    port: 3003,
    // Use the custom reload manager for browser refreshes; built-in HMR causes an extra compile cycle here.
    hot: false,
    liveReload: false,
    compress: true,
    open: false,

    static: {
      directory: path.join(process.cwd(), "public"),
      publicPath: "/public/",
      watch: false // Important: Let Chokidar handle watching, not devServer's static
    },

    client: {
      logging: "warn",
      overlay: true,
      reconnect: 3,
      webSocketURL: {
        hostname: "localhost",
        port: 3003,
        protocol: "wss", // Use wss for HTTPS dev server
        pathname: "/ws"
      }
    },
    server: {
      type: "https",
      options: {
        key: fs.readFileSync("/etc/ssl/localcerts/localhost.key"),
        cert: fs.readFileSync("/etc/ssl/localcerts/localhost.crt"),
        minVersion: "TLSv1.2"
      }
    },

    webSocketServer: {
      type: "ws", // WebSockets
      options: {
        path: "/ws"
      }
    },

    proxy: [
      {
        context: (pathname, req) => {
          const isWebpackAsset =
            pathname.startsWith("/public/assets/") ||
            pathname.startsWith("/sockjs-node") ||
            pathname.startsWith("/__webpack_dev_server__") ||
            pathname.startsWith("/__dev__/") ||
            pathname.match(/\.hot-update\./);

          // Don't proxy validation API requests to backend
          const isValidationApi = pathname.startsWith("/validation-api");

          return !isWebpackAsset && !isValidationApi;
        },
        target: "https://localhost",
        secure: false,
        changeOrigin: true,
        ws: false
      },
      // Add specific proxy for validation API with new URL structure
      {
        context: ["/form-validation-api"],
        target: "https://localhost", // Your PHP backend (port 80/443)
        secure: false,
        changeOrigin: true,
        logLevel: "debug", // Enable to see proxy logs
        onProxyReq: (proxyReq, req, res) => {
          console.log("🔁 Proxying:", req.url, "→", proxyReq.path);
        }
      }
    ],
    headers: {
      "Content-Security-Policy": csp
    },
    devMiddleware: {
      writeToDisk: (filePath) => shouldWritePlugin.shouldWrite(filePath),
      stats: "errors-only"
    },

    // This is where all your custom logic gets initialized
    setupMiddlewares: (middlewares, devServer) => {
      if (!devServer) {
        log.error("webpack-dev-server is not defined");
        return middlewares;
      }

      reloadManagerInstance.initialize(devServer);

      // Serve the reload client script as a static file (for dev mode only)
      devServer.app.get("/__dev__/reload-client.js", (req, res) => {
        const reloadClientCode = fs.readFileSync(
          path.join(__dirname, "../custom/reloadClient.js"),
          "utf8"
        );
        res.setHeader("Content-Type", "application/javascript");
        res.setHeader("Cache-Control", "no-cache, no-store, must-revalidate");
        res.send(reloadClientCode);
      });

      // 2. Initialize PHP processor, then the CustomAssetWatcher
      phpProcessorInstance
        .initialize()
        .then(() => {
          log.info("PHP processor initialized successfully.");
          // No need to pass compiler to customAssetWatcherInstance.initialize() in this setup
          // as it doesn't need to tap into Webpack hooks.
          return customAssetWatcherInstance.initialize();
        })
        .then(() => {
          log.info("Custom asset watcher setup complete.");
        })
        .catch((err) => {
          log.error("Initialization failed:", err);
        });

      // Disable caching for assets in development
      devServer.app.get("/*path", (req, res, next) => {
        if (req.url.includes("/assets/")) {
          res.setHeader("Cache-Control", "no-store");
        }
        next();
      });

      return middlewares;
    }
  };
};

module.exports = dev_server;
