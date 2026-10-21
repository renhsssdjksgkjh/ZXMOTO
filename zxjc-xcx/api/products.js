import request from "@/api/index.js";

// 获取机车产品分类列表
export const cateList = function (data) {
  return request.request({
    url: "/product/getProductCateList",
    method: "get",
    data,
  });
};

// 获取机车产品列表
export const productsList = function (data) {
  return request.request({
    url: "/product/getProductList",
    method: "post",
    data,
  });
};

// 获取单个产品的详细信息
export const productsDetail = function (data) {
  return request.request({
    url: "/product/getProductInfoByPid",
    method: "post",
    data,
  });
};

//查询用户是否有资格购买某限量机车商品
export const getCanBuyProductNumByPid = function (data) {
  return request.request({
    url: "/product/getCanBuyProductNumByPid",
    method: "post",
    data,
  });
};

//查询用户是否有资格购买某限量机车商品
export const getCanBuyProductNumByIdnumber = function (data) {
  return request.request({
    url: "/product/getCanBuyProductNumByIdnumber",
    method: "post",
    data,
  });
};

// 秒杀抢单接口
export const panicBuy = function (data) {
  return request.request({
    url: "/coupon/panicBuy",
    method: "post",
    data,
  });
};

//获取所有产品列表
export const getAllProductLsit = function (data) {
  return request.request({
    url: "/driveorder/getGoodList",
    method: "post",
    data,
  });
};