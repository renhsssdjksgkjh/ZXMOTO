import request from "@/api/index.js";

// 新增订单
export const addOrder = function (data) {
  return request.request({
    url: "/fixorder/createFixOrder",
    method: "post",
    data,
  });
};

// 查询订单
export const userOrderList = function (data) {
  return request.request({
    url: "/fixorder/getFixOrderListById",
    method: "post",
    data,
  });
};

// 取消订单
export const cancelOrder = function (data) {
  return request.request({
    url: "/fixorder/cancelFixOderByFid",
    method: "post",
    data,
  });
};
