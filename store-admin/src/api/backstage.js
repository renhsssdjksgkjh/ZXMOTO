import request from "@/api/index";

// 获得首页轮播图封面图列表
export function sufacePlotData(data) {
  return request({
    url: "admin.index/getIndexImgList",
    method: "post",
    data,
  });
}

// 新增小程序首页轮播图
export function sufacePlotAdd(data) {
  return request({
    url: "admin.index/createIndexImg",
    method: "post",
    data,
  });
}

// 更改小程序首页轮播图
export function sufacePlotUpadte(data) {
  return request({
    url: "admin.index/updateIndexImgByLid",
    method: "post",
    data,
  });
}

// 获得全部系统默认信息列表
export function sysInfoList(data) {
  return request({
    url: "admin.index/getSysInfo",
    method: "post",
    data,
  });
}

// 新增或重设系统信息
export function updateSysInfo(data) {
  return request({
    url: "admin.index/setTreatyContent",
    method: "post",
    data,
  });
}

// 用户上传图片或视频
export const uploadSource = function (data) {
  return request.request({
    url: "/index/uploadUserSource",
    method: "post",
    data,
  });
};

// // 根据资源id获取资源
// export const getSource = function (data) {
//   return request.request({
//     url: "/index/getSourceInfoBySid",
//     method: "post",
//     data,
//   });
// };

//  下载任务
export const taskList = function (data) {
  return request.request({
    url: "admin.index/getTaskList",
    method: "post",
    data,
  });
};
