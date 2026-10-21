import { createRouter, createWebHashHistory } from "vue-router";
import routes from "./routes";

const router = createRouter({
  history: createWebHashHistory(),
  routes,
});

// 路由守卫
router.beforeEach((to, from, next) => {
  try {
    // 获取本地存储中 用户的信息
    const userInfo = sessionStorage.getItem("userInfo");
    // 如果前往路由不是登录界面,且用户未登录
    if (to.path !== "/login" && !!!userInfo) {
      next("/login");
    } else {
      next();
    }
  } catch (error) {
    next("/login");
  }
});

export default router;
