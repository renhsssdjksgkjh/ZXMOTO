import request from "@/api/index";

// 登录
export function adminLogin(data) {
  return request({
    url: "admin.admin/adminLogin",
    method: "post",
    data,
  });
}

// 更新密码
export function adminUpdatePwd(data) {
  return request({
    url: "admin.admin/updateAdminPwd",
    method: "post",
    data,
  });
}

// 获取所有已创建角色列表
export function rolesList(data) {
  return request({
    url: "admin.admin/getRoleList",
    method: "post",
    data,
  });
}

// 获取权限列表
export function powersList(data) {
  return request({
    url: "admin.admin/getPowerList",
    method: "post",
    data,
  });
}

// 创建角色
export function addRole(data) {
  return request({
    url: "admin.admin/createRole",
    method: "post",
    data,
  });
}

// 修改角色信息
export function updateRole(data) {
  return request({
    url: "admin.admin/updateRole",
    method: "post",
    data,
  });
}

// 获取所有管理员
export function adminsList(data) {
  return request({
    url: "admin.admin/getAdminList",
    method: "post",
    data,
  });
}

// 重置管理员密码
export function resetAdminPwd(data) {
  return request({
    url: "admin.admin/updatePwdByAdminId",
    method: "post",
    data,
  });
}

// 设置角色
export function setRole(data) {
  return request({
    url: "admin.admin/setRoleByAid",
    method: "post",
    data,
  });
}

// 创建管理员
export function addAdmin(data) {
  return request({
    url: "admin.admin/createAdmin",
    method: "post",
    data,
  });
}

// 退出登录
export function logout(data) {
  return request({
    url: "admin.admin/logout",
    method: "post",
    data,
  });
}
