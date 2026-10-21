import request from "@/api/index.js";

// 新增订单
export const addOrder = function (data) {
  return request.request({
    url: "/driveorder/createDriveOrder",
    method: "post",
    data,
  });
};

// 查询某用户订单列表
export const userOrderList = function (data) {
  return request.request({
    url: "/driveorder/getDriveOrderListById",
    method: "post",
    data,
  });
};

// 取消订单
export const cancelOrder = function (data) {
  return request.request({
    url: "/driveorder/cancelDriveOderByDid",
    method: "post",
    data,
  });
};
