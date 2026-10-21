import request from "@/api/index.js";

// 用户上传图片或视频
export const uploadSource = function (data) {
  return request.request({
    url: "/index/uploadSource",
    method: "post",
    data,
  });
};

// 根据资源id获取资源
export const getSource = function (data) {
  return request.request({
    url: "/index/getSourceInfoBySid",
    method: "post",
    data,
  });
};

// 获取政策规则内容
export const privacyPolicyData = function (data) {
  return request.request({
    url: "/index/getTreatyContent",
    method: "post",
    data,
  });
};

// 获取官方电话号
export const officialTel = function (data) {
  return request.request({
    url: "/index/getSysInfo",
    method: "get",
    data,
  });
};

// 获取首页轮播图
export const indexImgList = function (data) {
  return request.request({
    url: "/index/getIndexImgList",
    method: "get",
    data,
  });
};

// 获取指定系统字段内容
export const sysContent = function (data) {
  return request.request({
    url: "/index/getSysContentByFieldid",
    method: "post",
    data,
  });
};

// 根据field名获取系统配置值
export const sysContentByField = function (data) {
  return request.request({
    url: "/index/getSysContentByField",
    method: "post",
    data,
  });
};
