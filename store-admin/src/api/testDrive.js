import request from "@/api/index";

// 预约试驾信息列表
export function orderList(data) {
  return request({
    url: "admin.driveorder/getDriveOrderList",
    method: "post",
    data,
  });
}

// 修改状态
export function orderStatus(data) {
  return request({
    url: "admin.driveorder/dealDriveOrderByDoid",
    method: "post",
    data,
  });
}

// 修改信息
export function orderUpdate(data) {
  return request({
    url: "admin.driveorder/updateDriveOrderInfoByDoid",
    method: "post",
    data,
  });
}
