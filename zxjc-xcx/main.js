import { createSSRApp } from "vue";
import App from "./App.vue";

export function createApp() {
  const app = createSSRApp(App);

  // 设置全局变量
  if (process.env.NODE_ENV == "development") {
    uni.$api = "https://zxcs.cqzxmoto.com";
    // uni.$api = "https://jcxcx.cqzxmoto.com";
  }
  if (process.env.NODE_ENV == "production") {
    uni.$api = "https://jcxcx.cqzxmoto.com";
  }



  return {
    app,
  };
}
