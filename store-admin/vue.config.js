const { defineConfig } = require("@vue/cli-service");

const path = require("path");

module.exports = defineConfig({
  transpileDependencies: true,
  publicPath: "", // 设置根目录路径
  devServer: {
    // 本地 Mock：后端服务器下线时，用本地假数据让页面可正常渲染。
    // 不需要时删除下面这一行即可（或把 mock/index.js 里的 ENABLE 改成 false）。
    setupMiddlewares: require("./mock"),
    proxy:
      process.env.NODE_ENV === "development"
        ? {
            "/api": {
              target: process.env.VUE_APP_BASE_URL,
              changeOrigin: true,
              pathRewrite: {
                "^/api": "",
              },
            },
            "/richtext": {
              target: process.env.VUE_APP_BASE_URL,
              changeOrigin: true,
              pathRewrite: {
                "^/richtext": "",
              },
            },
          }
        : {},
  },
  configureWebpack: {
    // 别名配置
    resolve: {
      extensions: [".js", ".json", ".vue"],
      alias: {
        "@": path.resolve(__dirname, "./src"),
        "@a": path.resolve(__dirname, "./src/assets"),
        "@v": path.resolve(__dirname, "./src/views"),
        "@c": path.resolve(__dirname, "./src/components"),
        "@l": path.resolve(__dirname, "./src/layouts"),
      },
    },
    plugins: [
      new (require("webpack").DefinePlugin)({
        __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: false,
      }),
    ],
  },
});
