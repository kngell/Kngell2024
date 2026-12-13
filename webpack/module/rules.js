const MiniCssExtractPlugin = require("mini-css-extract-plugin");
const { ext, PATHS } = require("../config/config");
const path = require("path");
exports.php = {
  test: /\.php$/i,
  use: [
    "extract-loader-5",
    {
      loader: "html-loader",
      options: {
        esModule: false,
        sources: {
          list: ["..."],
        },
      },
    },
  ],
};
// It uses Webpack 5's Asset Modules
exports.img = {
  test: /\.(png|svg|jpg|gif|ico|webp|jpeg|mp4|webm)$/i,
  exclude: path.resolve(process.cwd(), "src/assets/img/icons"),
  type: "asset/resource",
  generator: {
    filename: "img/[name][ext][query]",
  },
};

exports.sass = {
  test: /\.s[ac]ss$/i,
  use: [
    {
      loader: MiniCssExtractPlugin.loader,
    },
    {
      loader: "css-loader",
      options: {
        sourceMap: true,
        url: true,
      },
    },
    {
      loader: "postcss-loader",
      options: {
        sourceMap: true,
      },
    },
    {
      loader: "resolve-url-loader",
      options: {
        sourceMap: true,
      },
    },
    {
      loader: "sass-loader",
      options: {
        sourceMap: true,
        sassOptions: {
          quietDeps: true,
        },
        implementation: require("sass"),
      },
    },
  ],
};

exports.css = {
  test: /\.css$/i,
  use: [
    {
      loader: MiniCssExtractPlugin.loader,
    },
    {
      loader: "css-loader",
      options: {
        sourceMap: true,
      },
    },
    {
      loader: "postcss-loader",
      options: {
        sourceMap: true,
      },
    },
  ],
};

// Rule for fonts
exports.font = {
  test: /.(ttf|otf|eot|woff(2)?)(\?[a-z0-9]+)?$/i,
  type: "asset/resource",
  generator: {
    filename: "fonts/[name][ext][query]",
  },
};

exports.js = {
  test: /\.js$/,
  exclude: [
    /node_modules/,
    /[\\/]vendor[\\/]adminTest[\\/].*\.js$/,
    path.resolve(process.cwd(), "src/views/**/*.js"),
  ],
  use: [
    {
      loader: "babel-loader",
      options: {
        cacheDirectory: true,
      },
    },
  ],
};

// Rule for custom scripts (using imports-loader)
exports.custom_scripts = {
  test: /[\\/]vendor[\\/]adminTest[\\/](?!_index\.js$).*\.js$/,
  use: [
    {
      loader: "imports-loader",
      options: {
        additionalCode: "var define = false;",
        wrapper: "window",
        imports: [
          { moduleName: "jquery", name: "$" },
          { moduleName: "jquery", name: "jQuery" },
        ],
      },
    },
  ],
};
