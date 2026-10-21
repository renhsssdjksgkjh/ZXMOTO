import request from "@/api/index";

// 14.超管查询订单列表
export function orderList(data) {
  return request({
    url: "admin.order/getOrderList",
    method: "post",
    data,
  });
}

// 15.超管查询退款申请列表
export function refundList(data) {
  return request({
    url: "admin.order/getOrderRefundList",
    method: "post",
    data,
  });
}

// 16.超管更新订单信息
export function orderUpdate(data) {
  return request({
    url: "admin.order/updateOrderByOid",
    method: "post",
    data,
  });
}


// 门店更新订单信息
export function updateOrderByOidStoreid(data) {
  return request({
    url: "admin.order/updateOrderByOidStoreid",
    method: "post",
    data,
  });
}

// 17.门店查询订单列表
export function orderListStore(data) {
  return request({
    url: "admin.order/getOrderListByStoreId",
    method: "post",
    data,
  });
}
// 18.门店查询退款申请列表
export function refundListStore(data) {
  return request({
    url: "admin.order/getOrderRefundListByStoreId",
    method: "post",
    data,
  });
}
// 19.门店更新订单信息
export function orderUpdateStore(data) {
  return request({
    url: "admin.order/updateOrderByOidStoreid",
    method: "post",
    data,
  });
}

// 核销券订单列表
export function couponOrderList(data) {
  return request({
    url: "admin.coupon/getOrderList",
    method: "post",
    data,
  });
}

// 核销券商品列表
export function couponGoodList(data) {
  return request({
    url: "admin.coupon/getCouponGood",
    method: "post",
    data,
  });
}

// 新增：更新核销券订单信息
export function couponOrderUpdate(data) {
  return request({
    url: "admin.coupon/upOrderById",
    method: "post",
    data,
  });
}

// 单个维护订单排序和预计发货时间
export function updateDeliveryInfo(data) {
  return request({
    url: "admin.order/updateDeliveryInfo",
    method: "post",
    data,
  });
}

// 批量导入订单排序（生产序号）
export function importDeliveryInfo(data) {
  return request({
    url: "admin.order/importDeliveryInfo",
    method: "post",
    data,
    headers: { "Content-Type": "multipart/form-data" },
  });
}

// 批量导入订单
export function importOrderByFile(data) {
  return request({
    url: "admin.order/importOrderByFile",
    method: "post",
    data,
    headers: { "Content-Type": "multipart/form-data" },
  });
}

// 修改凭证
export function updateTreatyByOid(data) {
  return request({
    url: "admin.order/updateTreatyByOid",
    method: "post",
    data,
  });
}

//回退状态
export function backTreatyByOid(data) {
  return request({
    url: "admin.order/backTreatyByOid",
    method: "post",
    data,
  });
}