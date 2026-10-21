// 路由配置
import MENU_LIST from "./config";
const empty = "layoutEmpty.vue";

function getMenuItemConfig(
  index,
  name,
  path,
  componentPath,
  config = {},
  children = []
) {
  const menuItemConfig = {
    name,
    path,
    component: loadComponent(componentPath || empty),
    meta: Object.assign(
      {
        index,
        fullPath: "",
        showTop: true,
        showLeft: true,
        redirect: config,
        // hasWrapperTop: true,
        // hasWrapperLeft: true,
        // hasWrapperSubNav: true,
        // isNav: true,
        // iconClass: "",
        // authority: ["管理员", "普通用户"],
      },
      config
    ),
  };
  !config.fullPath && (menuItemConfig.meta.fullPath = path);
  if (config.redirect) menuItemConfig.redirect = config.redirect;
  if (children.length) menuItemConfig.children = [];
  for (const item of children) {
    const fullPath = menuItemConfig.meta.fullPath + "/" + item[2];
    // config 参数对应数组下标4, path 参数对应下标2，设置子页面全路径
    if (item[4]) {
      item[4].fullPath = fullPath;
    } else {
      item[4] = { fullPath };
    }
    menuItemConfig.children.push(getMenuItemConfig(...item));
  }
  return menuItemConfig;
}

function getRoutes() {
  const routes = [];
  for (const item of MENU_LIST) {
    routes.push(getMenuItemConfig(...item));
  }
  return routes;
}

function loadComponent(componentPath) {
  if (componentPath === empty) {
    return () => import(`@l/${componentPath}`);
  }
  return () => import(`@v/${componentPath}`);
}

export default getRoutes();
