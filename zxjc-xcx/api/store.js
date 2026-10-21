import request from "@/api/index.js";

// 门店列表
export const storeList = function (data) {
  return request.request({
    url: "/store/getStoreListByCity",
    method: "post",
    data,
  });
};

// 门店详情
export const storeDetail = function (data) {
  return request.request({
    url: "/store/getStoreInfoBySid",
    method: "post",
    data,
  });
};

//根据用户经纬度获得最近的门店信息
export const nearStore = function(data) {
  return request.request({
    url: "/store/getNearStoreByPos",
    method: "post",
    data,
  });
};