import request from "@/api/index";

// 查询积分商品列表
export function productList(data) {
  return request({
    url: "admin.scoreproduct/getScoreProductList",
    method: "post",
    data,
  });
}

// 新增积分商品
export function productAdd(data) {
  return request({
    url: "admin.scoreproduct/createScoreProduct",
    method: "post",
    data,
  });
}

// 更新积分商品
export function productUpdate(data) {
  return request({
    url: "admin.scoreproduct/updateScoreProductBySpid",
    method: "post",
    data,
  });
}

// 获取积分商品分类信息
export function cateList(data) {
  return request({
    url: "admin.scoreproduct/getScoreProductCateList",
    method: "post",
    data,
  });
}

// 创建默认积分商品分类
export function cateAdd(data) {
  return request({
    url: "admin.scoreproduct/createScoreProductCate",
    method: "post",
    data,
  });
}

// 删除默认积分商品分类
export function cateDel(data) {
  return request({
    url: "admin.scoreproduct/deleteScoreProductCateByCateid",
    method: "post",
    data,
  });
}

// 查询积分商品兑换订单列表
export function orderList(data) {
  return request({
    url: "admin.scoreproduct/getScoreProductOrderList",
    method: "post",
    data,
  });
}

// 操作积分商品订单兑换状态
export function orderUpdate(data) {
  return request({
    url: "admin.scoreproduct/setScoreProductStatus",
    method: "post",
    data,
  });
}

// 查询积分商品订单详情
export function orderDetail(data) {
  return request({
    url: "admin.scoreproduct/getScoreProductOrderInfoBySpoid",
    method: "post",
    data,
  });
}
