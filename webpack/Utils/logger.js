require("dotenv").config();
const supportsColor = process.stdout.isTTY;
const LOG_LEVEL = process.env.LOG_LEVEL || (process.env.DEBUG === "1" ? "debug" : "info");

// Log level hierarchy
const LOG_LEVELS = {
  error: 0,
  warn: 1,
  info: 2,
  success: 2,
  debug: 3,
  trace: 4,
};

const COLORS = {
  reset: "\x1b[0m",
  bold: "\x1b[1m",
  dim: "\x1b[2m",
  gray: "\x1b[90m",
  cyan: "\x1b[36m",
  green: "\x1b[32m",
  yellow: "\x1b[33m",
  red: "\x1b[31m",
  magenta: "\x1b[35m",
};

const emojiPrefix = {
  info: "ℹ️",
  success: "✅",
  warn: "⚠️",
  error: "❌",
  debug: "🐞",
  trace: "🔍",
};

const colorMap = {
  info: COLORS.cyan,
  success: COLORS.green,
  warn: COLORS.yellow,
  error: COLORS.red,
  debug: COLORS.gray,
  trace: COLORS.magenta,
};

function colorize(color, text) {
  return supportsColor ? `${color}${text}${COLORS.reset}` : text;
}

function padPlugin(name) {
  const maxLen = 18;
  const trimmed = name.length > maxLen ? name.slice(0, maxLen - 1) + "…" : name;
  return `${COLORS.bold}[${trimmed}]`.padEnd(maxLen + 3);
}

function shouldLog(type) {
  return LOG_LEVELS[type] <= LOG_LEVELS[LOG_LEVEL];
}

function log(type, pluginName, message, data = null) {
  if (!shouldLog(type)) return;

  const emoji = emojiPrefix[type] || "";
  const color = colorMap[type] || "";
  const paddedName = padPlugin(pluginName);

  let output = `${paddedName} ${emoji} ${color}${message}${COLORS.reset}`;

  if (data && (type === "debug" || type === "trace")) {
    output += `\n${colorize(COLORS.dim, JSON.stringify(data, null, 2))}`;
  }

  console.log(output);
}

function createChildLogger(pluginName) {
  return {
    trace: (msg, data) => log("trace", pluginName, msg, data),
    debug: (msg, data) => log("debug", pluginName, msg, data),
    info: (msg) => log("info", pluginName, msg),
    success: (msg) => log("success", pluginName, msg),
    warn: (msg) => log("warn", pluginName, msg),
    error: (msg, error) => {
      log("error", pluginName, msg);
      if (error) {
        console.error(colorize(COLORS.red, error.stack || error.message));
      }
    },
    child: (subName) => createChildLogger(`${pluginName}:${subName}`),
  };
}

module.exports = {
  ...createChildLogger("System"),
  createChildLogger,
};
