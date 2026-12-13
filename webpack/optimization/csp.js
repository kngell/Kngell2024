const fs = require("fs");
const path = require("path");
// Load CSP from centralized JSON
const cspFilePath = path.resolve(process.cwd(), "csp.dev.json");
const cspJson = JSON.parse(fs.readFileSync(cspFilePath, "utf-8"));
const csp = Object.entries(cspJson)
  .map(([k, v]) => `${k} ${v}`)
  .join("; ");

module.exports = { csp, cspFilePath };
