import request from "@/api/index";

// 查询产品
export function productList(data) {
  return request({
    url: "admin.product/getProductList",
    method: "post",
    data,
  });
}

// 新增产品
export function productAdd(data) {
  return request({
    url: "admin.product/createProduct",
    method: "post",
    data,
  });
}

// 更新产品信息
export function productUpdate(data) {
  return request({
    url: "admin.product/updateProductByPid",
    method: "post",
    data,
  });
}

// 获取产品详情
export function productDetail(data) {
  return request({
    url: "admin.product/getProductInfoByPid",
    method: "post",
    data,
  });
}

// // 导入文件
// export function productImport(data) {
//   return request({
//     url: "admin.product/createProductByFileid",
//     method: "post",
//     data,
//   });
// }

// 添加件列表
export function cateList(data) {
  return request({
    url: "admin.product/getAdditionCateList",
    method: "post",
    data,
  });
}

// 机车类型列表
export function getProductCateList(data) {
  return request({
    url: "admin.product/getProductCateList",
    method: "post",
    data,
  });
}

// 创建机车类型
export function createCate(data) {
  return request({
    url: "admin.product/createCate",
    method: "post",
    data,
  });
}

// 修改机车类型
export function upCate(data) {
  return request({
    url: "admin.product/upCate",
    method: "post",
    data,
  });
}

// 删除机车类型
export function delCate(data) {
  return request({
    url: "admin.product/delCate",
    method: "post",
    data,
  });
}

// 设置商品弹窗开关
export function upShow(data) {
  return request({
    url: "admin.product/upShow",
    method: "post",
    data,
  });
}

// 获取产品交期阶梯规则
export function getDeliveryRules(data) {
  return request({
    url: "admin.product/getDeliveryRules",
    method: "post",
    data,
  });
}

// 保存产品交期阶梯规则
export function saveDeliveryRules(data) {
  return request({
    url: "admin.product/saveDeliveryRules",
    method: "post",
    data,
  });
}