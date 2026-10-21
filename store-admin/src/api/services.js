import request from "@/api/index";

// 维修保养订单列表
export function orderList(data) {
  return request({
    url: "admin.fixorder/getFixOrderList",
    method: "post",
    data,
  });
}

// 设置维修保养订单
export function orderStatus(data) {
  return request({
    url: "admin.fixorder/cancelFixOderByFid",
    method: "post",
    data,
  });
}

// 修改订单信息
export function orderUpdate(data) {
  return request({
    url: "admin.fixorder/updateFixOderByFid",
    method: "post",
    data,
  });
}
