import request from "@/api/index";

// 门店列表
export function storeList(data) {
  return request({
    url: "admin.store/getStoreList",
    method: "post",
    data,
  });
}

// 门店列表（包括歇业）
export function getStoreListByOrder(data) {
  return request({
    url: "admin.order/getStoreListByOrder",
    method: "post",
    data,
  });
}

// 门店详情
export function storeDetail(data) {
  return request({
    url: "admin.store/getStoreInfoBySid",
    method: "post",
    data,
  });
}

// 创建门店
export function storeAdd(data) {
  return request({
    url: "admin.store/createStore",
    method: "post",
    data,
  });
}

// 门店更新
export function storeUpdate(data) {
  return request({
    url: "admin.store/updateStoreInfoBySid",
    method: "post",
    data,
  });
}

// 门店标签列表
export function storeTagList(data) {
  return request({
    url: "admin.store/getStoreTagList",
    method: "post",
    data,
  });
}

// 门店标签新增
export function storeTagAdd(data) {
  return request({
    url: "admin.store/createStoreTag",
    method: "post",
    data,
  });
}

// 门店标签删除
export function storeTagDel(data) {
  return request({
    url: "admin.store/deleteTagByTid",
    method: "post",
    data,
  });
}
