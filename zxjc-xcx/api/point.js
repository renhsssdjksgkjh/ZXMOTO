import request from "@/api/index.js";

// 查询积分变更记录列表
export const scoreList = function (data) {
  return request.request({
    url: "/scoreproduct/getScoreListById",
    method: "post",
    data,
  });
};

// 查询积分商品列表
export const productsList = function (data) {
  return request.request({
    url: "/scoreproduct/getScoreProductList",
    method: "post",
    data,
  });
};

// 兑换积分商品
export const exchangeProduct = function (data) {
  return request.request({
    url: "/scoreproduct/createScoreProductOrder",
    method: "post",
    data,
  });
};

// 查询用户的积分商品订单列表
export const orderList = function (data) {
  return request.request({
    url: "/scoreproduct/getUserScoreProductOrderList",
    method: "post",
    data,
  });
};

// 查询积分商品分类
export const cateList = function (data) {
  return request.request({
    url: "/scoreproduct/getScoreProductCateList",
    method: "post",
    data,
  });
};
