/**
 * 本地 Mock 中间件（仅开发环境使用）
 * ------------------------------------------------------------------
 * 背景：后端测试服务器(zxcs)与正式服务器(jcxcx)均已下线，
 *       前端所有请求经 devServer 代理转发后会拿到 nginx 的
 *       "站点已暂停" 页面，导致页面空数据、登录进不去。
 *
 * 作用：在不依赖任何后端的情况下，让前端页面可以完整渲染和演示。
 *
 * 用法：已挂载在 vue.config.js 的 devServer.setupMiddlewares 中，
 *       执行 `npm run serve` 即可，无需额外操作。
 *
 * 关闭：删掉 vue.config.js 里 setupMiddlewares 那一段即可，
 *       或把下面的 ENABLE 改成 false。
 *
 * 注意：只在 devServer 生效，`npm run build` 产物完全不受影响。
 */

const ENABLE = true;

// 后端统一响应结构：{ code, msg, data }
// 列表接口的 data 固定为 { data: [...], count: 总数 }
const ok = (data = {}) => ({ code: 200, msg: 'ok', data });

// 一个假的"超级管理员"，powerlist 含 '*' 即可解锁全部菜单与按钮
const MOCK_ADMIN = {
  id: 1,
  username: 'admin',
  nickname: '演示管理员',
  powerlist: { 0: '*' },
  storeids: '',
};

const pad = (n) => String(n).padStart(2, '0');
const day = (i) => `2026-04-${pad((i % 28) + 1)} 10:${pad(i % 60)}:00`;

/**
 * 各接口的假数据生成规则
 * key = 请求路径最后一段（控制器方法名）
 */
const ENDPOINTS = {
  // ---------- 登录 / 基础 ----------
  adminLogin: () => ok(MOCK_ADMIN),
  getBackgroundImg: () => ok({ urlapi: '' }),
  getPowerList: () =>
    ok({
      data: [
        { id: 1, name: '登录后台', pid: 0 },
        { id: 14, name: '订单列表', pid: 0 },
        { id: 17, name: '门店订单列表', pid: 0 },
        { id: 48, name: '门店管理', pid: 0 },
        { id: 8, name: '产品管理', pid: 0 },
      ],
      count: 5,
    }),
  getRoleList: () => ok({ data: rows(6, (i) => ({ id: i + 1, name: '角色' + (i + 1), status: 1, is_system: i === 0 ? 1 : 0 })), count: 6 }),
  getAdminList: () =>
    ok({ data: rows(9, (i) => ({ id: i + 1, username: 'admin' + (i + 1), nickname: '管理员' + (i + 1), roleids: '2', status: 1, createtime: day(i) })), count: 9 }),

  // ---------- 订单 ----------
  getOrderList: () => ok({ data: rows(26, orderRow), count: 26 }),
  getOrderListByStoreId: () => ok({ data: rows(18, orderRow), count: 18 }),
  getOrderRefundList: () => ok({ data: rows(12, refundRow), count: 12 }),
  getOrderRefundListByStoreId: () => ok({ data: rows(8, refundRow), count: 8 }),
  getStoreListByOrder: () => ok({ data: rows(6, storeRow), count: 6 }),

  // ---------- 产品 ----------
  getProductList: () =>
    ok({
      data: rows(15, (i) => ({
        id: i + 1,
        name: ['张雪 820RR', '张雪 500RR', '张雪 820R 赛道版'][i % 3],
        price: 39800 + i * 500,
        orderprice: 5000,
        type: [1, 2, 4][i % 3],
        showprice: 1,
        status: 1,
        num: 50,
        stock: 50 - i,
        createtime: day(i),
      })),
      count: 15,
    }),
  getProductCateList: () => ok({ data: rows(5, (i) => ({ id: i + 1, name: '机车类型' + (i + 1), status: 1 })), count: 5 }),
  getAdditionCateList: () => ok({ data: rows(5, (i) => ({ id: i + 1, name: '加装件分类' + (i + 1) })), count: 5 }),

  // ---------- 门店 ----------
  getStoreList: () =>
    ok({
      data: rows(12, (i) => ({
        ...storeRow(i),
        dealer: '经销商' + (i + 1),
        principal: '负责人' + (i + 1),
        phone: '010-' + (8000000 + i),
        type: i % 4 === 0 ? 1 : 0,
        level: 'A',
      })),
      count: 12,
    }),
  getStoreTagList: () => ok({ data: rows(8, (i) => ({ id: i + 1, name: '门店标签' + (i + 1) })), count: 8 }),

  // ---------- 用户 ----------
  getUserList: () =>
    ok({
      data: rows(20, (i) => ({
        id: i + 1,
        nickname: '车友' + (i + 1),
        sex: (i % 2) + 1,
        phone: '138' + String(10000000 + i),
        idnumber: '50010119900101' + String(1000 + i).slice(-4),
        score: 100 + i * 25,
        status: 1,
        createtime: day(i),
      })),
      count: 20,
    }),

  // ---------- 试驾 / 维保 ----------
  getDriveOrderList: () => ok({ data: rows(14, (i) => ({ ...appointRow(i), carinfo: '张雪 820RR ' + (['标准版', '高配版'][i % 2]) })), count: 14 }),
  getFixOrderList: () => ok({ data: rows(11, (i) => ({ ...appointRow(i), type: (i % 2) + 1, question: ['首保', '刹车异响', '轮胎更换'][i % 3] })), count: 11 }),

  // ---------- 核销券 ----------
  getOrderList_coupon: () => ok({ data: rows(10, couponRow), count: 10 }),
  getCouponGood: () => ok({ data: rows(5, (i) => ({ id: i + 1, name: '核销券商品' + (i + 1), num: 100 })), count: 5 }),

  // ---------- 后台设置 / 下载中心 ----------
  getIndexImgList: () => ok({ data: rows(6, (i) => ({ id: i + 1, title: '首页封面' + (i + 1), headimgurl: '', jump_type: [0, 1, 2][i % 3], sort: i + 1, status: 1, createtime: day(i) })), count: 6 }),
  getSysInfo: () =>
    ok({
      data: rows(24, (i) => ({ id: i + 1, field: 'field_' + (i + 1), desc: '系统字段' + (i + 1), issystem: 1, status: 1, type: [1, 2, 3, 4][i % 4] })),
      count: 24,
    }),
  getTaskList: () =>
    ok({
      data: rows(10, (i) => ({
        id: i + 1,
        aid: 1,
        status: 3, // 3=执行完成，列表才会出现"导出"按钮
        exporttype: 1,
        desc: '订单导出任务',
        createtime: day(i),
        dealtime: day(i),
        finishtime: day(i),
        url: '',
      })),
      count: 10,
    }),
  getAdditionCateList_admin: () => ok({ data: [], count: 0 }),
};

// ------------- 假的"行"数据 -------------

function rows(n, gen) {
  return Array.from({ length: n }, (_, i) => gen(i));
}

// 订单：status 1~9 全部铺开，方便看状态列的颜色/文案映射
function orderRow(i) {
  return {
    id: 1000 + i,
    orderno: 'ZX' + (20260400000 + i),
    name: ['张雪 820RR', '张雪 500RR', '张雪 820R 赛道版'][i % 3],
    colorname: ['烈焰红', '星光黑', '赛道蓝'][i % 3],
    versionname: ['标准版', '高配版'][i % 2],
    additionnames: '护杠,尾箱',
    createtime: day(i),
    nickname: '车友' + (i + 1),
    phone: '138' + String(10000000 + i),
    idnumber: '50010119900101' + String(1000 + i).slice(-4),
    store_name: '张雪机车（北京顺义店）',
    otherinfo: '尽快安排',
    money: 39800,
    paymoney: 5000 + i * 100,
    status: (i % 9) + 1,
    sortnum: i + 1,
    lock_sort: i + 1,
    lock_time: (i % 9) >= 2 ? day(i) : '',
    expected_delivery_date_text: '2026-06-30前',
    createtype: 1,
    remote: 1,
  };
}

function refundRow(i) {
  return {
    id: 2000 + i,
    orderno: 'ZX' + (20260400000 + i),
    refundno: 'TK' + (20260400000 + i),
    nickname: '车友' + (i + 1),
    phone: '138' + String(10000000 + i),
    name: '张雪 820RR',
    money: 39800,
    refundmoney: 5000,
    score: 0,
    status: (i % 3) + 6, // 6/7/8
    refundtime: day(i),
    createtime: day(i),
  };
}

function storeRow(i) {
  return {
    id: i + 1,
    name: '张雪机车（' + ['北京顺义店', '上海浦东店', '广州天河店', '成都武侯店'][i % 4] + '）',
    province: ['北京市', '上海市', '广东省', '四川省'][i % 4],
    city: ['北京市', '上海市', '广州市', '成都市'][i % 4],
    address: '示例路 ' + (100 + i) + ' 号',
    posname: '示例商圈',
    lat: 39.867 + i * 0.01,
    lon: 116.494 + i * 0.01,
    status: 1, // 1 正常
    sort: i + 1,
  };
}

function appointRow(i) {
  return {
    id: 3000 + i,
    nickname: '车友' + (i + 1),
    phone: '138' + String(10000000 + i),
    store_name: '张雪机车（北京顺义店）',
    date: `2026-05-${pad((i % 28) + 1)}`,
    status: (i % 3) + 1, // 1 已预约 2 已完成 3 取消
    remark: '希望上午到店',
    createtime: day(i),
  };
}

function couponRow(i) {
  return {
    id: 4000 + i,
    orderCode: 'HX' + (20260400000 + i),
    userName: '车友' + (i + 1),
    phone: '138' + String(10000000 + i),
    goodName: '核销券商品' + (i + 1),
    payMoney: 199 + i * 10,
    storeName: '张雪机车旗舰店',
    status: i % 7, // 0~6
    createtime: day(i),
  };
}

/**
 * 解析请求：拿到控制器方法名
 * 例：/api/admin.order/getOrderList  -> getOrderList
 */
function resolveAction(url) {
  const path = url.split('?')[0].replace(/^\/api/, '');
  const segs = path.split('/').filter(Boolean);
  return segs[segs.length - 1] || '';
}

function mockMiddleware(req, res, next) {
  if (!req.url.startsWith('/api/')) return next();

  const action = resolveAction(req.url);
  // 控制器名，用于区分同名方法（如 admin.coupon/getOrderList）
  const controller = (req.url.split('?')[0].replace(/^\/api/, '').split('/')[0] || '').toLowerCase();

  let handler = ENDPOINTS[action];
  if (!handler && controller.includes('coupon')) handler = ENDPOINTS['getOrderList_coupon'];

  // 兜底：未知接口一律返回"成功的空列表"，保证页面不报错
  const payload = handler
    ? handler()
    : ok({ data: [], count: 0, list: [], total: 0 });

  res.setHeader('Content-Type', 'application/json; charset=utf-8');
  res.statusCode = 200;
  res.end(JSON.stringify(payload));

  console.log(`  [mock] ${req.method} ${req.url}  ->  ${action || '(fallback)'}`);
}

module.exports = function setupMock(middlewares) {
  if (!ENABLE) return middlewares;
  // unshift 保证在 proxy 中间件之前执行，请求不会被转发到已下线的远程服务器
  middlewares.unshift({
    name: 'local-mock',
    middleware: mockMiddleware,
  });
  console.log('\n  [mock] 本地 Mock 已启用：所有 /api 请求将由本地假数据响应\n');
  return middlewares;
};
 