module.exports = {
  multipass: true,
  plugins: [
    // First, include preset-default WITHOUT removeViewBox
    {
      name: "preset-default",
      params: {
        overrides: {
          removeMetadata: true,
          removeEditorsNSData: true,
          cleanupIds: true,
          removeUnusedNS: true,
          removeEmptyAttrs: true,
          removeEmptyContainers: true,
          removeHiddenElems: true,
          sortAttrs: true,
          removeXMLProcInst: true,
          convertColors: {
            names2hex: true,
            rgb2hex: true
          },
          mergePaths: true,
          removeUselessStrokeAndFill: true
        }
      }
    },
    // Then add removeViewBox as a SEPARATE plugin (NOT inside preset-default)
    {
      name: "removeViewBox",
      active: false // false = keep viewBox
    },
    "removeRasterImages",
    "removeDimensions"
  ]
};
