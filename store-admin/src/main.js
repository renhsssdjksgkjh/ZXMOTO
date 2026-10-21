import { createApp } from "vue";
import App from "@l/layout.vue";
import router from "./router";
import ElementPlus from "element-plus";
import zhCn from "element-plus/es/locale/lang/zh-cn";
import "element-plus/dist/index.css";
import "@a/css/global.css";
import lodash from "lodash";
import IdlePlugin from "./utils/idle.js";
import { logout } from "@/api/admin.js";

// 导入权限组件
import permission from "@/components/permission.vue";
// 导入表格组件
import customtable from "@/components/customTable.vue";

// 创建应用实例
const app = createApp(App);

// 插件
app.use(router);
app.use(ElementPlus, { locale: zhCn });
app.config.globalProperties.$lodash = lodash;
app.use(IdlePlugin, {
  timeout: 15 * 60 * 1000,
  callback: async () => {
    console.log("用户长时间未操作");
    if (!!sessionStorage.getItem("userInfo")) {
      let userInfo = JSON.parse(sessionStorage.getItem("userInfo"));
      let res = await logout({
        aid: userInfo.id,
      });
      if (res.code == 200) {
        router.push("/login");
        sessionStorage.removeItem("userInfo");
      }
    }
    // 可以在这里添加登出逻辑或显示提示
  },
});

// 组件
app.component("customTable", customtable);
app.component("permission", permission);

// 监听组件内错误
app.config.errorHandler = (err, instance, info) => {
  console.error("全局错误捕获:", err, instance, info);
};

const _ResizeObserver = window.ResizeObserver;
window.ResizeObserver = class ResizeObserver extends _ResizeObserver {
  constructor(callback) {
    callback = lodash.debounce(callback, 16);
    super(callback);
  }
};

// 挂载应用实例
app.mount("#app");
