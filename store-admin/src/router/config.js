// 导航配置
const empty = "layoutEmpty.vue";

// 独立的页面基本配置
const pageIndividual = {
  showTop: false,
  showLeft: false,
};

const MENU_LIST = [
  // [层级,名称,路径,页面,元信息,子级],
  [1, "/", "/", empty, { redirect: "/login", hidden: true }],
  [1, "登录", "/login", "login/index.vue", { ...pageIndividual, hidden: true }],
  [
    1,
    "订单管理",
    "/order",
    empty,
    { redirect: "/order/admin/list" },
    [
      [2, "订单列表", "admin/list", "order/admin/list.vue", { powerId: "14" }],
      [
        2,
        "退款申请管理",
        "admin/refund",
        "order/admin/refund.vue",
        { powerId: "15" },
      ],
      [
        2,
        "门店订单列表",
        "store/list",
        "order/store/list.vue",
        { powerId: "17" },
      ],
      [
        2,
        "上传凭证",
        "store/proof",
        "order/store/voucher.vue",
        { powerId: "69" ,hideForSuperAdmin:true},
      ],
[
        2,
        "凭证审核",
        "adminVoucherAudit/list",
        "order/adminVoucherAudit/list.vue",
        { powerId: "74" },
      ],
      [
        2,
        "核销券列表",
        "writeoff/list",
        "order/writeoff/list.vue",
        { powerId: "82" },
      ],
    ],
  ],
  [1, "小程序用户管理", "/user", "user/list.vue", { powerId: "6" }],

  [
    1,
    "管理员账户管理",
    "/admin",
    empty,
    { redirect: "/admin/updatePwd" },
    [
      [1, "更新自身密码", "updatePwd", "updatePwd/index.vue", { powerId: "2" }],
      [1, "角色管理", "roles", "roles/list.vue", { powerId: "64" }],
      [1, "管理员管理", "admins", "admins/list.vue", { powerId: "*" }],
    ],
  ],
  // [
  //   1,
  //   "凭证审核管理",
  //   "/voucherAudit",
  //   empty,
  //   { redirect: "/voucherAudit/updatePwd" },
  //   [
  //     [
  //       1,
  //       "待审核管理",
  //       "awaitingReview",
  //       "voucherAudit/awaitingReview/list.vue",
  //       { powerId: "66" },
  //     ],
  //     [
  //       1,
  //       "历史审核管理",
  //       "historicalReview",
  //       "voucherAudit/historicalReview/list.vue",
  //       { powerId: "67" },
  //     ],
  //     [
  //       1,
  //       "已驳回管理",
  //       "rejected",
  //       "voucherAudit/rejected/list.vue",
  //       { powerId: "70" },
  //     ],
  //     [
  //       1,
  //       "历史提交管理",
  //       "historicalSubmit",
  //       "voucherAudit/historicalSubmit/list.vue",
  //       { powerId: "71" },
  //     ],
  //   ],
  // ],
  [1, "产品管理", "/products", "products/list.vue", { powerId: "8" }],
  [1, "机车类型管理", "/cartType", "cartType/list.vue", { powerId: "80" }],
  [1, "门店管理", "/store", "store/list.vue", { powerId: "48" }],
  [1, "预约试驾管理", "/testDrive", "testDrive/list.vue", { powerId: "32" }],
  [1, "维修保养管理", "/services", "services/list.vue", { powerId: "38" }],
  [
    1,
    "后台设置管理",
    "/backstage",
    empty,
    { redirect: "/backstage/" },
    [
      [
        2,
        "首页封面图管理",
        "surfacePlot",
        "surfacePlot/list.vue",
        { powerId: "57" },
      ],
      [2, "系统默认信息管理", "sysInfo", "sysInfo/list.vue", { powerId: "60" }],
      // [2, "门店标签管理", "storeTag", "storeTag/list.vue", { powerId: "54" }],
    ],
  ],
  [1, "下载中心", "/downloadCenter", "downloadCenter/list.vue", {}],
];

export default MENU_LIST;
