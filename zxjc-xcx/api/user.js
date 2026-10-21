import request from "@/api/index.js";

// 获取token
export const getAccessToken = function (data) {
  return request.request({
    url: "/user/getAccessToken",
    method: "get",
    data,
  });
};

// 用手机号绑定openid完成注册
export const bindPhone = function (data) {
  return request.request({
    url: "/user/bindPhoneByOpenid",
    method: "post",
    data,
  });
};

// 用code换取openid
export const getOpenId = function (data) {
  return request.request({
    url: "/user/getOpenidByCode",
    method: "get",
    data,
  });
};

// 更新用户基本信息
export const updateInfo = function (data) {
  return request.request({
    url: "/user/updateUserInfoById",
    method: "post",
    data,
  });
};

// 获取用户的基本信息
export const getInfo = function (data) {
  return request.request({
    url: "/user/getUserInfoById",
    method: "post",
    data,
  });
};
// // 验证签名
// export const valid = function (data) {
//   return request.request({
//     url: "/user/valid?echostr=1222",
//     method: "get",
//     data,
//   });
// };

// // 用户授权接口
// export const accessToken = function (data) {
//   return request.request({
//     url: "/user/accesstoken?code=1&state=1",
//     method: "get",
//     data,
//   });
// };

// // 更新用户资料
// export const updateInfo = function (data) {
//   return request.request({
//     url: "/user/updateUserInfoById",
//     method: "post",
//     data,
//   });
// };

// // 手机号密码登录绑定
// export const phonePwd = function (data) {
//   return request.request({
//     url: "/user/bindByPhonePwd",
//     method: "post",
//     data,
//   });
// };

// 发送登录验证码
export const msgVerify = function (data) {
  return request.request({
    url: "/user/sendMsgVerify",
    method: "post",
    data,
  });
};

//判断验证码是否匹配
export const checkCode = function (data) {
  return request.request({
    url: "/user/checkCode",
    method: "post",
    data,
  });
};

//手机号密码登录
export const loginByPwd = function (data) {
  return request.request({
    url: "/user/loginByPwd",
    method: "post",
    data,
  });
};

// // 手机号验证码登录绑定
// export const phoneVerify = function (data) {
//   return request.request({
//     url: "/user/bindByPhoneVerify",
//     method: "post",
//     data,
//   });
// };

// // 小程序用户绑定手机号
// export const bindPhone = function (data) {
//   return request.request({
//     url: "/user/bindPhone",
//     method: "post",
//     data,
//   });
// };

// // 更换绑定手机号
// export const updatePhone = function (data) {
//   return request.request({
//     url: "/user/updatePhone",
//     method: "post",
//     data,
//   });
// };

//一键登录换取手机号
export const getPhoneByCode = function (data) {
  return request.request({
    url: "/user/getPhoneByCode",
    method: "post",
    data,
  });
};
