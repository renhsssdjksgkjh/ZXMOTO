import request from "@/api/index.js";

// 获取购车订单列表
export const orderList = function (data) {
  return request.request({
    url: "/order/getOrderList",
    method: "post",
    data,
  });
};

// 获取某购车订单详细信息
export const orderDetail = function (data) {
  return request.request({
    url: "/order/getOrderInfoByOid",
    method: "post",
    data,
  });
};

// 购买产品前提交订单信息（返回订单号唤起支付）
export const createOrder = function (data) {
  return request.request({
    url: "/order/createOrder",
    method: "post",
    data,
  });
};

// 支付待支付状态的订单（返回预支付ID唤起支付）
export const payOrderByOid = function (data) {
  return request.request({
    url: "/order/payOrderByOid",
    method: "post",
    data,
  });
};

// 发起退款
export const refundMoney = function (data) {
  return request.request({
    url: "/order/refundApplyByOid",
    method: "post",
    data,
  });
};

//锁单
export const lockOrderByOid = function (data) {
  return request.request({
    url: "/order/lockOrder",
    method: "post",
    data,
  });
};

//关闭订单
export const cancelOrderByOid = function (data) {
  return request.request({
    url: "/order/cancelOrderByOid",
    method: "post",
    data,
  });
};

// 修改订单
export const updateOrder = function (data) {
  return request.request({
    url: "/order/updateOrderInfo",
    method: "post",
    data,
  });
};

// 核销券下单（优惠券）
export const createCouponOrder = function (data) {
  return request.request({
    url: "/coupon/createCouponOrder",
    method: "post",
    data,
  });
};

// 秒杀订单支付（待支付状态的订单支付）
export const payCouponOrderByOid = function (data) {
  return request.request({
    url: "/coupon/payOrderByOid",
    method: "post",
    data,
  });
};

// 获取秒杀订单详情
export const getCouponListById = function (data) {
  return request.request({
    url: "/coupon/getCouponListById",
    method: "post",
    data,
  });
};

// 取消秒杀订单
export const getCouponcancelOrder = function (data) {
  return request.request({
    url: "/coupon/cancelOrder",
    method: "post",
    data,
  });
};

// 获取交期弹窗信息
export const getDeliveryPopupInfo = function (data) {
  return request.request({
    url: "/order/getDeliveryPopupInfo",
    method: "post",
    data,
  });
};

// 获取下单确认弹窗信息
export const getOrderConfirmPopup = function (data) {
  return request.request({
    url: "/order/getOrderConfirmPopup",
    method: "post",
    data,
  });
};

// 检查IP下单限制
export const checkIpLimit = function (data) {
  return request.request({
    url: "/order/checkIpLimit",
    method: "post",
    data,
  });
};

// 获取下单确认弹窗信息
export const confirmOrder = function (data) {
  return request.request({
    url: "/order/confirmOrder",
    method: "post",
    data,
  });
};

// 判断库存
export const judgeStoreStatus = function (data) {
  return request.request({
    url: "/order/judgeStock",
    method: "post",
    data,
  });
};

//校验参数
export const checkParameter = function (data) {
  return request.request({
    url: "/order/checkParameter",
    method: "post",
    data,
  });
};