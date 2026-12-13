// emitHelpers.js
const micromatch = require("micromatch");

/**
 * Check if emission should happen based on changed files and watched globs.
 * @param {Set<string>} changedFiles - Set of changed file paths.
 * @param {string|string[]} watchedGlobs - Glob or array of globs to match against.
 * @param {boolean} [forceEmit=false] - Force emit regardless of changes.
 * @returns {boolean}
 */
function shouldEmit(changedFiles, watchedGlobs, forceEmit = false) {
  if (forceEmit) return true;
  if (!changedFiles || changedFiles.size === 0) return true; // fallback, emit to be safe

  for (const file of changedFiles) {
    if (micromatch.isMatch(file, watchedGlobs)) {
      return true;
    }
  }
  return false;
}

/**
 * Check if output asset content is already equal to avoid unnecessary emit.
 * @param {object} compilation - Webpack compilation instance.
 * @param {string} outputPath - Output file path.
 * @param {Buffer} newContentBuffer - Buffer of new content to emit.
 * @returns {boolean}
 */
function outputAlreadyEqual(compilation, outputPath, newContentBuffer) {
  try {
    const existingSource = compilation.getAsset(outputPath)?.source;
    if (!existingSource) return false;

    const existingBuffer = Buffer.from(existingSource.source());
    return existingBuffer.equals(newContentBuffer);
  } catch {
    return false;
  }
}

module.exports = { shouldEmit, outputAlreadyEqual };
