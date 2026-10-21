import request from "@/api/index";
// 1.获取待审核或者查询待审核的数据列表
export function getAuditOrderverify(data) {
  return request({
    url: "admin.orderverify/getAuditOrderverify",
    method: "post",
    data,
  });
}
//2.上传订单图片
export function upOrderverifyInvoice(data) {
  return request({
    url: "admin.orderverify/upOrderverifyInvoice",
    data: FormData,
    method: "post",
    data,
    headers: {
      "Content-Type": "multipart/form-data", // 必须设置
    },
  });
}

// 3.获取订单详情
export function getOrderverifyDetails(data) {
  return request({
    url: "admin.orderverify/getOrderverifyDetails",
    method: "post",
    data,
  });
}
// 4.获取被驳回
export function getReturnOrderverify(data) {
  return request({
    url: "admin.orderverify/getReturnOrderverify",
    method: "post",
    data,
  });
}
//5获取已通过
export function getOkOrderverify(data) {
  return request({
    url: "admin.orderverify/getOkOrderverify",
    method: "post",
    data,
  });
}

// 全部审核记录列表
export function getAllOrderverify(data) {
  return request({
    url: "admin.orderverify/getAllOrderverify",
    method: "post",
    data,
  });
}
// 驳回审核
export function rejectOrderverify(data) {
  return request({
    url: "admin.orderverify/rejectOrderverify",
    method: "post",
    data,
  });
}
// 通过审核
export function traverseOrderverify(data) {
  return request({
    url: "admin.orderverify/traverseOrderverify",
    method: "post",
    data,
  });
}
