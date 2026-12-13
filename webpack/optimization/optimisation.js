function isUsedByEntryGroup(module, context, keyword) {
  const chunks = context.chunkGraph.getModuleChunks(module);
  return chunks.some((chunk) => typeof chunk.name === "string" && chunk.name.includes(keyword));
}

const optimization = {
  moduleIds: "deterministic",
  chunkIds: "deterministic",
  runtimeChunk: "single",

  splitChunks: {
    chunks: "async",
    minSize: 20000,
    maxSize: 244000,
    minRemainingSize: 0,
    maxAsyncRequests: 30,
    maxInitialRequests: 30,

    cacheGroups: {
      // ================================================================
      // CKEDITOR - ONE SINGLE FILE
      // ================================================================
      ckeditor: {
        test: (module) => {
          if (!module.resource) return false;
          return /[\\/]node_modules[\\/](@ckeditor|ckeditor5|ckeditor)/.test(module.resource);
        },
        name: "js/vendor/ckeditor",
        chunks: "all",
        priority: 200,
        reuseExistingChunk: true,
        minSize: 0,
        maxSize: Infinity,
        enforce: true
      },

      // ================================================================
      // SHARED VENDOR (node_modules used by BOTH frontend & backend)
      // ================================================================
      sharedVendor: {
        test: (module, context) => {
          if (!module.resource) return false;
          if (!/node_modules/.test(module.resource)) return false;
          if (/ckeditor/.test(module.resource)) return false;
          return (
            isUsedByEntryGroup(module, context, "frontend") &&
            isUsedByEntryGroup(module, context, "backend")
          );
        },
        name: "js/commons/shared/vendors",
        chunks: "all",
        priority: 150,
        reuseExistingChunk: true,
        minSize: 0,
        maxSize: Infinity,
        enforce: true
      },

      // ================================================================
      // FRONTEND VENDOR (node_modules)
      // ================================================================
      frontendVendor: {
        test: (module, context) => {
          if (!module.resource) return false;
          if (!/node_modules/.test(module.resource)) return false;
          if (/ckeditor/.test(module.resource)) return false;
          return isUsedByEntryGroup(module, context, "frontend");
        },
        name: "js/commons/frontend/vendors",
        chunks: "all",
        priority: 90,
        reuseExistingChunk: true,
        minSize: 0,
        maxSize: Infinity,
        enforce: true
      },

      // ================================================================
      // BACKEND VENDOR (node_modules)
      // ================================================================
      backendVendor: {
        test: (module, context) => {
          if (!module.resource) return false;
          if (!/node_modules/.test(module.resource)) return false;
          if (/ckeditor/.test(module.resource)) return false;
          return isUsedByEntryGroup(module, context, "backend");
        },
        name: "js/commons/backend/vendors",
        chunks: "all",
        priority: 90,
        reuseExistingChunk: true,
        minSize: 0,
        maxSize: Infinity,
        enforce: true
      },
      // ================================================================
      // SHARED CUSTOM (your own code, used by BOTH frontend & backend, shared 2+ places)
      // ================================================================
      sharedCustom: {
        test: (module, context) => {
          if (!module.resource) return false;
          if (/node_modules/.test(module.resource)) return false;
          return (
            isUsedByEntryGroup(module, context, "frontend") &&
            isUsedByEntryGroup(module, context, "backend")
          );
        },
        name: "js/commons/shared/custom",
        chunks: "all",
        priority: 130, // above frontendCustom/backendCustom (80), below sharedVendor (150)
        reuseExistingChunk: true,
        minChunks: 2,
        minSize: 0,
        maxSize: Infinity,
        enforce: true
      },

      // ================================================================
      // FRONTEND CUSTOM (your own code, shared across 2+ frontend entries)
      // ================================================================
      frontendCustom: {
        test: (module, context) => {
          if (!module.resource) return false;
          if (/node_modules/.test(module.resource)) return false;
          return isUsedByEntryGroup(module, context, "frontend");
        },
        name: "js/commons/frontend/custom",
        chunks: "all",
        priority: 80,
        reuseExistingChunk: true,
        minChunks: 2,
        minSize: 0,
        maxSize: Infinity,
        enforce: true
      },

      // ================================================================
      // BACKEND CUSTOM (your own code, shared across 2+ backend entries)
      // ================================================================
      backendCustom: {
        test: (module, context) => {
          if (!module.resource) return false;
          if (/node_modules/.test(module.resource)) return false;
          return isUsedByEntryGroup(module, context, "backend");
        },
        name: "js/commons/backend/custom",
        chunks: "all",
        priority: 80,
        reuseExistingChunk: true,
        minChunks: 2,
        minSize: 0,
        maxSize: Infinity,
        enforce: true
      },
      // ================================================================
      // DISABLE DEFAULT VENDOR CHUNKS
      // ================================================================
      defaultVendors: false,
      default: false
    }
  }
};

module.exports = optimization;
