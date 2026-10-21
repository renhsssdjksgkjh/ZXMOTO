import request from "@/api/index";

// 用户列表
export function userList(data) {
  return request({
    url: "admin.user/getUserList",
    method: "post",
    data,
  });
}

// 更新用户资料
export function userUpdate(data) {
  return request({
    url: "admin.user/updateUserInfoByAdmin",
    method: "post",
    data,
  });
}
