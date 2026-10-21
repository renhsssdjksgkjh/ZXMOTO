/**
 * 张雪机车小程序 —— 本地 Mock 服务
 * ------------------------------------------------------------------
 * 背景：后端两台服务器（测试服 zxcs / 正式服 jcxcx）均已下线，
 *       小程序在微信开发者工具里可以正常渲染，但所有接口都拿不到数据，
 *       所以每个页面都是空的，看不到真实的样子。
 *
 * 作用：零依赖地起一个本地 HTTP 服务，按后端真实的响应格式返回假数据，
 *       让小程序在「不依赖任何后端」的前提下完整跑起来。
 *
 * 用法：node server.js
 *       然后把小程序产物里的接口域名改成 http://127.0.0.1:3399
 *       （详见同目录 README.md）
 *
 * 说明：只用 Node 内置模块（http / zlib），不需要 npm install。
 *       所有图片都是运行时用 zlib 现生成的渐变 PNG，不依赖任何图片文件。
 *       假数据的字段名严格对齐《张雪机车接口文档.md》，前端不用改一行。
 * ------------------------------------------------------------------
 */
'use strict';

const http = require('http');
const zlib = require('zlib');

const PORT = 3399;
const HOST = '127.0.0.1';
const ORIGIN = `http://${HOST}:${PORT}`;

// ======================================================================
// 一、极简 PNG 生成器（纯 Node 内置模块，用于生成占位图）
// ======================================================================

const CRC_TABLE = (() => {
  const t = new Int32Array(256);
  for (let n = 0; n < 256; n++) {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    t[n] = c;
  }
  return t;
})();

function crc32(buf) {
  let c = -1;
  for (let i = 0; i < buf.length; i++) c = CRC_TABLE[(c ^ buf[i]) & 0xff] ^ (c >>> 8);
  return (c ^ -1) >>> 0;
}

function pngChunk(type, data) {
  const len = Buffer.alloc(4);
  len.writeUInt32BE(data.length, 0);
  const typeBuf = Buffer.from(type, 'ascii');
  const crc = Buffer.alloc(4);
  crc.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);
  return Buffer.concat([len, typeBuf, data, crc]);
}

/** 生成一张 size×size 的竖向渐变 PNG */
function makePng(size, top, bottom) {
  const rowBytes = size * 3 + 1; // 每行开头 1 字节 filter
  const raw = Buffer.alloc(size * rowBytes);
  let p = 0;
  for (let y = 0; y < size; y++) {
    raw[p++] = 0; // filter type: none
    const t = size > 1 ? y / (size - 1) : 0;
    const r = Math.round(top[0] + (bottom[0] - top[0]) * t);
    const g = Math.round(top[1] + (bottom[1] - top[1]) * t);
    const b = Math.round(top[2] + (bottom[2] - top[2]) * t);
    for (let x = 0; x < size; x++) {
      raw[p++] = r;
      raw[p++] = g;
      raw[p++] = b;
    }
  }
  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(size, 0);
  ihdr.writeUInt32BE(size, 4);
  ihdr[8] = 8; // bit depth
  ihdr[9] = 2; // color type: truecolor
  return Buffer.concat([
    Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
    pngChunk('IHDR', ihdr),
    pngChunk('IDAT', zlib.deflateSync(raw, { level: 9 })),
    pngChunk('IEND', Buffer.alloc(0)),
  ]);
}

/**
 * 每张图对应一组配色（顶色 → 底色），让不同商品/门店/券看起来有区分度。
 * 名字就是 URL 里的文件名，例如 banner-1 → /uploads/banner-1.png
 */
const IMG_COLORS = {
  // —— 机车 ——
  'bike-1': [[58, 62, 74], [128, 136, 156]],    // 曜石黑
  'bike-2': [[176, 44, 44], [226, 118, 100]],   // 竞速红
  'bike-3': [[38, 74, 128], [110, 156, 208]],   // 深海蓝
  'bike-4': [[88, 96, 60], [168, 178, 128]],    // 军用绿
  'bike-5': [[120, 92, 40], [206, 172, 106]],   // 香槟金
  'bike-6': [[70, 70, 70], [150, 150, 150]],    // 钛灰
  // —— 首页轮播 ——
  'banner-1': [[22, 30, 58], [66, 108, 178]],
  'banner-2': [[76, 18, 38], [188, 68, 88]],
  'banner-3': [[18, 58, 48], [58, 148, 128]],
  // —— 积分商品 ——
  'gift-1': [[150, 90, 30], [230, 170, 90]],
  'gift-2': [[40, 80, 120], [100, 160, 210]],
  'gift-3': [[70, 50, 110], [150, 120, 200]],
  'gift-4': [[110, 60, 60], [200, 130, 120]],
  // —— 其它 ——
  'coupon': [[186, 122, 36], [240, 196, 110]],  // 秒杀券
  'avatar': [[90, 120, 160], [180, 200, 230]],  // 头像
};

const pngCache = new Map();
function getPng(name) {
  if (pngCache.has(name)) return pngCache.get(name);
  const [top, bottom] = IMG_COLORS[name] || IMG_COLORS['bike-6'];
  const buf = makePng(400, top, bottom);
  pngCache.set(name, buf);
  return buf;
}

/** 相对路径，前端会拼成 uni.$api + '/' + url */
const rel = (name) => `uploads/${name}.png`;
/** 绝对地址，用在富文本 <img src=""> 里 */
const abs = (name) => `${ORIGIN}/uploads/${name}.png`;
/** 从图片对象反查出文件名（uploads/bike-1.png → bike-1） */
const imgName = (im) => String(im.url).replace(/^uploads\//, '').replace(/\.png$/, '');

// ======================================================================
// 二、通用工具
// ======================================================================

const pad = (n) => String(n).padStart(2, '0');

function fmt(date) {
  return (
    `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ` +
    `${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`
  );
}

/**
 * 关键：时间一律按「距今 N 分钟」动态计算，而不是写死。
 * 这样小程序里的三套倒计时（15分钟支付 / 24小时锁单 / 秒杀）才会真的在跳。
 */
function ago(minutes) {
  return fmt(new Date(Date.now() - minutes * 60 * 1000));
}
const agoDays = (d) => ago(d * 24 * 60);

/** 未来 N 天的日期，形如 2026-12-20 */
function futureDate(days) {
  const d = new Date(Date.now() + days * 24 * 60 * 60 * 1000);
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/** 统一响应信封，对齐后端 BaseController::result() */
const ok = (data, msg) => ({ code: 200, msg: msg || '操作成功', data });
const bad = (msg, code) => ({ code: code || 201, msg: msg || '操作失败', data: null });

/**
 * 图片对象，对齐后端 t_source 表。
 * 前端到处都在读 img.url / img.thumbnail，所以这个结构必须完整。
 */
let imgSeq = 500;
function imgObj(name) {
  return {
    id: imgSeq++,
    url: rel(name),
    thumbnail: rel(name),
    thumbwidth: 120,
    thumbheight: 85,
    fileurl: rel(name),
    width: 400,
    height: 400,
    suffix: '.png',
  };
}

// ======================================================================
// 三、基础数据
// ======================================================================

const NICKNAME = '张雪';
const PHONE = '13800138000';
const IDNUMBER = '500103199001011234';
const OPENID = 'oMock_ZXminiUser000001';
const AVATAR = imgObj('avatar');

/** 当前登录用户（所有需要用户信息的接口都返回它） */
function userInfo() {
  return {
    id: 1,
    openid: OPENID,
    phone: PHONE,
    pwd: '123456',
    salt: '',
    nickname: NICKNAME,
    realname: NICKNAME,
    idnumber: IDNUMBER,
    imgsid: AVATAR.id,
    createtime: '2026-01-06 09:12:33',
    updatetime: ago(30),
    score: 2860,
    sex: 1,
    login_token: null,
    ip: '127.0.0.1',
    session_key: 'mockSessionKey==',
    session_key_updatetime: ago(30),
    status: 1,
    img: AVATAR,
  };
}

// ---------------------------------------------------------------- 门店

const STORES = [
  {
    id: 1, name: '张雪机车旗舰店', province: '重庆市', city: '重庆市',
    lon: '106.551600', lat: '29.563000', uname: '张雪', phone: '023-6888 6666',
    tags: '金融分期服务,可代客上牌,试驾体验', level: '旗舰店',
    posname: '重庆市渝北区龙兴镇两江大道 1 号', status: 1, imgsid: null, headimg: null,
  },
  {
    id: 2, name: '重庆南坪店', province: '重庆市', city: '重庆市',
    lon: '106.570200', lat: '29.521000', uname: '李正', phone: '023-6611 2233',
    tags: '金融分期服务,可代客上牌', level: 'A级店',
    posname: '重庆市南岸区南坪西路 18 号', status: 1, imgsid: null, headimg: null,
  },
  {
    id: 3, name: '成都新南门店', province: '四川省', city: '成都市',
    lon: '104.065250', lat: '30.657120', uname: '张锋', phone: '028-8600 1080',
    tags: '金融分期服务,可代客上牌', level: 'A级店',
    posname: '成都市高新区新南天地 3 栋 1 层', status: 1, imgsid: null, headimg: null,
  },
  {
    id: 4, name: '成都天府大道店', province: '四川省', city: '成都市',
    lon: '104.072100', lat: '30.572600', uname: '王浩', phone: '028-8666 2233',
    tags: '试驾体验,24小时救援', level: 'B级店',
    posname: '成都市武侯区天府大道中段 588 号', status: 1, imgsid: null, headimg: null,
  },
  {
    id: 5, name: '北京朝阳店', province: '北京市', city: '北京市',
    lon: '116.494583', lat: '39.867629', uname: '刘畅', phone: '010-8899 0011',
    tags: '金融分期服务,试驾体验', level: 'A级店',
    posname: '北京市朝阳区东四环中路 39 号', status: 1, imgsid: null, headimg: null,
  },
  {
    id: 6, name: '广州天河店', province: '广东省', city: '广州市',
    lon: '113.324800', lat: '23.128700', uname: '陈斌', phone: '020-3888 5566',
    tags: '金融分期服务', level: 'A级店',
    posname: '广州市天河区黄埔大道西 120 号', status: 1, imgsid: null, headimg: null,
  },
  {
    id: 7, name: '深圳南山店', province: '广东省', city: '深圳市',
    lon: '113.930600', lat: '22.533300', uname: '黄磊', phone: '0755-2666 8899',
    tags: '试驾体验,24小时救援', level: 'B级店',
    posname: '深圳市南山区科苑南路 2666 号', status: 1, imgsid: null, headimg: null,
  },
  {
    id: 8, name: '杭州西湖店', province: '浙江省', city: '杭州市',
    lon: '120.130200', lat: '30.259400', uname: '吴敏', phone: '0571-8700 1234',
    tags: '可代客上牌', level: 'B级店',
    posname: '杭州市西湖区文三路 90 号', status: 1, imgsid: null, headimg: null,
  },
];

// ---------------------------------------------------------------- 分类

/**
 * 注意：products/detail.vue 和 products/list.vue 都靠
 * `catename === '核销券'` 来判断秒杀券商品，所以这条分类必须有。
 */
const CATES = [
  { id: 1, catename: '街车' },
  { id: 2, catename: '复古' },
  { id: 3, catename: '拉力' },
  { id: 4, catename: '巡航' },
  { id: 5, catename: '配件' },
  { id: 9, catename: '核销券' },
];

// ---------------------------------------------------------------- 产品

function version(id, name, price, sort) {
  return {
    id, name, price: price.toFixed(2), sid: null, status: 1,
    createtime: '2026-01-06 10:03:43', updatetime: null, sort, img: [],
  };
}

function addition(id, name, cate, addpay) {
  return {
    id, name, sid: null, cateid: 1, addpay: addpay.toFixed(2), status: 1,
    createtime: '2026-01-06 10:49:01', updatetime: null, cate, img: [],
  };
}

/** 通用版本 / 加装件（大多数车型共用同一套） */
const V_STD = () => [version(101, '标准版', 0, 1), version(102, '高配版', 4000, 2)];
const V_RALLY = () => [version(103, '标准版', 0, 1), version(104, '越野版', 6000, 2)];
const A_WHEEL = () => [addition(201, '同色轮毂', '轮毂', 0), addition(202, '异色轮毂', '轮毂', 1600)];
const A_BOX = () => [addition(203, '铝合金尾箱', '箱包', 2800), addition(204, '侧边箱', '箱包', 4200)];

function color(id, gid, name, price, imgName, versions, additions, leftStock) {
  const im = imgObj(imgName);
  return {
    id, gid, name,
    price: price.toFixed(2),
    imgsid: im.id,
    status: 1,
    versionids: versions.map((v) => v.id).join(','),
    additionids: additions.length ? additions.map((a) => a.id).join(',') : null,
    /** 前端靠它判售罄：'无限制' 或 数字 */
    left_stock: leftStock,
    img: im,
    version: versions,
    addition: additions,
  };
}

/** 原始定义，稍后展开成接口要的形状 */
const PRODUCT_DEFS = [
  {
    id: 1, name: 'ZX500 街车版', type: 1, cateid: 1,
    price: 39980, orderprice: 5000, showprice: 1, show_popup: 1,
    limitnum: 0, allowdrive: 1,
    desc: '500cc 直列双缸水冷发动机，滑动离合，全 LED 灯具，KYB 倒置前叉。',
    colors: [
      color(11, 1, '曜石黑', 39980, 'bike-1', V_STD(), A_WHEEL(), 12),
      color(12, 1, '竞速红', 39980, 'bike-2', V_STD(), A_WHEEL(), 5),
      color(13, 1, '香槟金', 40980, 'bike-5', V_STD(), A_WHEEL(), '无限制'),
    ],
  },
  {
    id: 2, name: 'ZX300 复古版', type: 1, cateid: 2,
    price: 23980, orderprice: 3000, showprice: 1, show_popup: 0,
    limitnum: 0, allowdrive: 1,
    desc: '298cc 单缸风冷，复古圆灯，辐条轮毂，双出排气。',
    colors: [
      color(14, 2, '竞速红', 23980, 'bike-2', V_STD(), A_WHEEL(), 20),
      color(15, 2, '钛灰', 23980, 'bike-6', V_STD(), A_WHEEL(), 8),
    ],
  },
  {
    id: 3, name: 'ZX500RR 拉力版', type: 1, cateid: 3,
    price: 45800, orderprice: 5000, showprice: 1, show_popup: 1,
    limitnum: 1, allowdrive: 1,
    desc: '拉力旅行定位，21L 大油箱，真空辐条轮，支持原厂三箱。',
    colors: [
      color(16, 3, '深海蓝', 45800, 'bike-3', V_RALLY(), A_BOX(), 3),
      color(17, 3, '军用绿', 45800, 'bike-4', V_RALLY(), A_BOX(), 0),
    ],
  },
  {
    id: 4, name: 'ZX800 巡航版', type: 1, cateid: 4,
    price: 68900, orderprice: 8000, showprice: 1, show_popup: 1,
    limitnum: 0, allowdrive: 1,
    desc: '800cc V 型双缸，巡航车架，定速巡航，胎压监测。',
    colors: [
      color(18, 4, '军用绿', 68900, 'bike-4', V_STD(), A_BOX(), '无限制'),
      color(19, 4, '曜石黑', 68900, 'bike-1', V_STD(), A_BOX(), 6),
      color(20, 4, '钛灰', 69900, 'bike-6', V_STD(), A_BOX(), 4),
    ],
  },
  {
    id: 5, name: 'ZX400 街车版', type: 1, cateid: 1,
    price: 29980, orderprice: 3000, showprice: 1, show_popup: 0,
    limitnum: 0, allowdrive: 1,
    desc: '400cc 双缸，轻量化车架，座高 790mm，新手友好。',
    colors: [
      color(21, 5, '深海蓝', 29980, 'bike-3', V_STD(), A_WHEEL(), 15),
      color(22, 5, '香槟金', 29980, 'bike-5', V_STD(), A_WHEEL(), 9),
    ],
  },
  {
    // type === 4 → 前端识别为「核销券 / 秒杀券」
    id: 6, name: 'ZX500RR 首发纪念券', type: 4, cateid: 9,
    price: 199, orderprice: 100, showprice: 1, show_popup: 0,
    limitnum: 1, allowdrive: 0,
    desc: '限量首发纪念券，凭券可优先锁定 ZX500RR 一台，定金 100 元，24 小时内下单有效。',
    colors: [],
  },
];

/** 把原始定义展开成接口返回的完整形状 */
function buildProduct(def) {
  const cover = def.colors.length ? def.colors[0].img : imgObj('coupon');
  const imgs = def.colors.length ? def.colors.map((c) => c.img) : [cover];
  // 秒杀券没有颜色，图片放在富文本里，前端会用正则从 info 里抠
  const info = def.type === 4
    ? `<p>${def.desc}</p><img src="${abs('coupon')}" /><p>剩余名额有限，抢完即止。</p>`
    : `<img src="${abs(imgName(def.colors[0].img))}" /><p>${def.desc}</p>`;

  return {
    id: def.id,
    name: def.name,
    type: def.type,
    cateid: def.cateid,
    price: def.price.toFixed(2),
    orderprice: def.orderprice.toFixed(2),
    info,
    createtime: '2026-01-06 13:33:59',
    updatetime: '2026-01-06 13:34:39',
    videoid: null,
    imgsid: imgs.map((i) => i.id).join(','),
    status: 1,
    showprice: def.showprice,
    showpricetime: null,
    limitnum: def.limitnum,
    show_popup: def.show_popup,
    allowdrive: def.allowdrive,
    purchase_notice: `<p><b>${def.name} · 购车须知</b></p><p>1. 定金支付后 15 分钟内未完成支付，订单将自动关闭。</p><p>2. 支付成功后 24 小时内需完成锁单，否则系统自动锁定，定金不退。</p><p>3. 实际交付顺序以锁单顺序为准，预计交付时间以门店通知为准。</p>`,
    imgs,
    video: [],
    price_info: def.colors,
    para_info: [
      { id: 1, name: '发动机', value: '直列双缸 / V型双缸' },
      { id: 2, name: '整备质量', value: '168 kg' },
      { id: 3, name: '座高', value: '790 mm' },
    ],
  };
}

const PRODUCTS = PRODUCT_DEFS.map(buildProduct);
const findProduct = (pid) => PRODUCTS.find((p) => String(p.id) === String(pid)) || null;

// ---------------------------------------------------------------- 积分商品

const SCORE_PRODUCTS = [
  { id: 1, name: '张雪机车定制钥匙扣', score: 200, cateid: 1, img: 'gift-1', info: '<p>锌合金材质，激光雕刻 LOGO。</p>' },
  { id: 2, name: '骑行手套（夏季款）', score: 800, cateid: 1, img: 'gift-2', info: '<p>碳纤维护甲，透气网布，触屏指尖。</p>' },
  { id: 3, name: 'ZX500RR 1:12 合金模型', score: 1500, cateid: 1, img: 'gift-3', info: '<p>22 个可动部件，还原真车涂装。</p>' },
  { id: 4, name: '张雪机车定制棒球帽', score: 500, cateid: 2, img: 'gift-4', info: '<p>全棉刺绣，可调节后扣。</p>' },
  { id: 5, name: '机车保养券（含机油）', score: 2000, cateid: 2, img: 'gift-2', info: '<p>全国门店通用，含原厂全合成机油一桶。</p>' },
];

function scoreProduct(p) {
  return {
    id: p.id,
    name: p.name,
    score: p.score,
    cateid: p.cateid,
    info: p.info,
    status: 1,
    img: imgObj(p.img),
  };
}

// ---------------------------------------------------------------- 订单

const BASE_FIELDS = {
  nickname: NICKNAME,
  phone: PHONE,
  idnumber: IDNUMBER,
  store_phone: '023-6888 6666',
};

/** 组装一条普通购车订单 */
function order(o) {
  return Object.assign({}, BASE_FIELDS, {
    id: o.id,
    orderno: o.orderno,
    status: o.status,
    orderCode: null, // 普通订单没有券号；有这个值就是秒杀券订单

    // 图片：前端会拼成 uni.$api + '/' + url
    url: rel(o.img || 'bike-1'),

    pid: o.pid || 1,
    model: o.model || '',
    name: o.name || '',
    colorname: o.color || '',
    versionname: o.version || '',
    additionnames: o.addition || '',
    otherinfo: o.otherinfo || '',

    store_name: o.store || '重庆张雪机车旗舰店',

    createtime: ago(o.minutes),
    paymoney: o.paymoney,
    money: o.money,
    showprice: o.showprice === undefined ? 1 : o.showprice,
    // show_popup 是商品级配置（真实后端按 pid 去 goods 表查），别再逐单手写
    show_popup: o.show_popup === undefined
      ? ((findProduct(o.pid || 1) || {}).show_popup ? 1 : 0)
      : o.show_popup,

    // 锁车排队相关（detail-lock / detail-finish 页会用）
    lock_sort: o.lock_sort || 0,
    sortnum: o.sortnum || 0,
    showsortnum: 1,
    expected_delivery_date_text: o.delivery || '',
  });
}

/** 组装一条秒杀券订单（字段来自 zxjc_coupon 表，与普通订单不同源） */
function couponOrder(o) {
  return {
    id: o.id,
    orderCode: o.orderCode, // 有值 → 前端识别为秒杀券
    orderno: o.orderCode,
    code: o.code,
    status: o.status,
    userId: 1,
    goodId: o.goodId,

    name: NICKNAME,
    phone: PHONE,
    idnumber: IDNUMBER,
    storeName: o.store || '张雪机车旗舰店',
    store_name: o.store || '张雪机车旗舰店',

    payMoney: o.paymoney,
    paymoney: o.paymoney,
    money: o.paymoney,
    showprice: 1,
    show_popup: 0,

    createtime: ago(o.minutes),
    url: rel('coupon'),

    // 前端会用正则从 goodInfo 里抠 <img src>，所以这里塞一个完整的 http 地址
    goodInfo: `<p>秒杀活动券</p><img src="${abs('coupon')}" />`,
  };
}

/** 已支付过的订单 id —— 内存态，重启服务即回到初始数据 */
const paidOrderIds = new Set();

/** 已锁单的订单 id → 分配到的锁单序号 —— 内存态 */
const lockedOrderIds = new Map();

/** 锁单序号的发号器，接着已有数据往后发（1004 是第 37 台） */
let lockSeq = 37;

/** 运行时通过「下单 / 抢购」接口创建的订单 —— 内存态 */
const runtimeOrders = new Map();

/**
 * 把「支付过 / 锁过单」这两个运行时标记应用到订单上。
 * 支付：普通订单 1（待支付）→ 2（已支付），秒杀券 0（待支付）→ 1（待审核）；
 * 锁单：再往前推到 3（已锁定），并带上锁单序号。
 * 用 orderCode 区分两类订单：普通订单 orderCode 是 null。
 */
function applyRuntimeStatus(o) {
  if (!o) return;
  const id = String(o.id);

  if (lockedOrderIds.has(id)) {
    o.status = 3;
    o.lock_sort = lockedOrderIds.get(id);
    o.sortnum = lockedOrderIds.get(id);
    // 真实后端按「锁单序号 + 商品」用 DeliveryRule 算，这里给个稳定可读的预估日期
    o.expected_delivery_date_text =
      o.expected_delivery_date_text || futureDate(40 + (Number(id) % 20));
    return;
  }
  if (paidOrderIds.has(id)) {
    o.status = o.orderCode ? 1 : 2;
  }
}

/** 每次请求都重新生成，保证倒计时是「活的」 */
function buildOrderList() {
  const normal = [
    // ---- 待支付（15 分钟倒计时进行中，还剩约 10 分钟）----
    order({
      id: 1001, orderno: 'ZX2026101200101', status: 1, minutes: 5,
      model: 'ZX500', name: '街车版', color: '曜石黑', version: '标准版',
      addition: '铝合金轮毂', paymoney: 5000, money: 39980, img: 'bike-1',
    }),
    // ---- 待支付（已超时，等后端关单）----
    order({
      id: 1002, orderno: 'ZX2026101200102', status: 1, minutes: 25, pid: 2,
      model: 'ZX300', name: '复古版', color: '竞速红', version: '标准版',
      paymoney: 3000, money: 23980, img: 'bike-2',
    }),
    // ---- 已支付（24 小时自动锁单倒计时进行中）----
    order({
      id: 1003, orderno: 'ZX2026101200103', status: 2, minutes: 180, pid: 3,
      model: 'ZX500', name: '拉力版', color: '深海蓝', version: '高配版',
      addition: '护杠,尾箱', paymoney: 5000, money: 45800, img: 'bike-3',
      otherinfo: '希望尽快安排生产',
    }),
    // ---- 已锁定（开启交期弹窗，会多一个「交期查看」按钮）----
    order({
      id: 1004, orderno: 'ZX2026101200104', status: 3, minutes: 2880, pid: 4,
      model: 'ZX800', name: '巡航版', color: '军用绿', version: '顶配版',
      addition: '边箱,风挡', paymoney: 8000, money: 68900, img: 'bike-4',
      show_popup: 1, lock_sort: 37, sortnum: 37, delivery: '2026-12-20',
    }),
    // ---- 已完成（尾款已付）----
    order({
      id: 1005, orderno: 'ZX2026092800105', status: 4, minutes: 14400,
      model: 'ZX500', name: '街车版', color: '香槟金', version: '高配版',
      paymoney: 5000, money: 42980, img: 'bike-5',
      lock_sort: 12, sortnum: 12, delivery: '2026-10-05',
    }),
    // ---- 订单关闭（超时未支付）----
    order({
      id: 1006, orderno: 'ZX2026101100106', status: 5, minutes: 1500, pid: 2,
      model: 'ZX300', name: '复古版', color: '钛灰', version: '标准版',
      paymoney: 3000, money: 23980, img: 'bike-6',
    }),
    // ---- 退款流程的四个状态 ----
    order({
      id: 1007, orderno: 'ZX2026101000107', status: 6, minutes: 600, pid: 3,
      model: 'ZX500', name: '拉力版', color: '曜石黑', version: '标准版',
      paymoney: 5000, money: 39980, img: 'bike-1', otherinfo: '个人原因，申请退款',
    }),
    order({
      id: 1008, orderno: 'ZX2026100900108', status: 7, minutes: 700, pid: 2,
      model: 'ZX300', name: '复古版', color: '竞速红', version: '高配版',
      paymoney: 3000, money: 26980, img: 'bike-2',
    }),
    order({
      id: 1009, orderno: 'ZX2026100800109', status: 8, minutes: 800,
      model: 'ZX500', name: '街车版', color: '深海蓝', version: '标准版',
      paymoney: 5000, money: 39980, img: 'bike-3',
    }),
    order({
      id: 1010, orderno: 'ZX2026100700110', status: 9, minutes: 900, pid: 4,
      model: 'ZX800', name: '巡航版', color: '军用绿', version: '顶配版',
      paymoney: 8000, money: 68900, img: 'bike-4',
    }),
  ];

  const coupons = [
    // ---- 秒杀券：待支付（15 分钟秒杀倒计时）----
    couponOrder({
      id: 2001, orderCode: 'rewx2610120001', code: 'A1B2C3D4', status: 0,
      minutes: 3, paymoney: 100, goodId: 6,
    }),
    // ---- 秒杀券：待审核 ----
    couponOrder({
      id: 2002, orderCode: 'rewx2610110002', code: 'E5F6G7H8', status: 1,
      minutes: 120, paymoney: 100, goodId: 6,
    }),
    // ---- 秒杀券：未使用（后台已审核，二维码已生成）----
    couponOrder({
      id: 2003, orderCode: 'rewx2610050003', code: 'J9K1L2M3', status: 3,
      minutes: 1440, paymoney: 199, goodId: 6,
    }),
  ];

  const all = [...runtimeOrders.values(), ...normal, ...coupons];
  all.forEach(applyRuntimeStatus);

  // 对齐真实后端：按 createtime 倒序，最新的排最前
  // （后端 Order.php 里是 ->order('createtime', 'desc')）
  return all.sort((a, b) => String(b.createtime).localeCompare(String(a.createtime)));
}

const findOrder = (id) => {
  const o =
    runtimeOrders.get(String(id)) ||
    buildOrderList().find((x) => String(x.id) === String(id));
  if (o) applyRuntimeStatus(o);
  return o || null;
};

// ---------------------------------------------------------------- 试驾 / 维修

function driveOrder(o) {
  return {
    id: o.id,
    userid: 1,
    nickname: NICKNAME,
    phone: PHONE,
    storeid: o.storeid || 1,
    store_name: o.store || '张雪机车旗舰店',
    goodsid: o.goodsid || 1,
    carinfo: o.carinfo,
    date: o.date,
    createtime: ago(o.minutes),
    updatetime: null,
    status: o.status,
  };
}

function buildDriveOrders() {
  return [
    driveOrder({ id: 3001, carinfo: 'ZX500 街车版 · 高配版 · 曜石黑', date: futureDate(3), minutes: 60, status: 1, store: '张雪机车旗舰店' }),
    driveOrder({ id: 3002, carinfo: 'ZX800 巡航版 · 标准版 · 军用绿', date: futureDate(-6), minutes: 9000, status: 2, store: '成都新南门店' }),
    driveOrder({ id: 3003, carinfo: 'ZX300 复古版 · 标准版 · 竞速红', date: futureDate(-2), minutes: 3000, status: 3, store: '北京朝阳店' }),
  ];
}

function fixOrder(o) {
  return {
    id: o.id,
    userid: 1,
    nickname: NICKNAME,
    phone: PHONE,
    storeid: o.storeid || 1,
    store_name: o.store || '张雪机车旗舰店',
    type: o.type, // 1 维修 / 2 保养
    question: o.question,
    date: o.date,
    createtime: ago(o.minutes),
    updatetime: null,
    otherinfo: null,
    status: o.status,
  };
}

function buildFixOrders() {
  return [
    fixOrder({ id: 4001, type: 1, question: '发动机异响，低速时明显', date: futureDate(2), minutes: 90, status: 1 }),
    fixOrder({ id: 4002, type: 1, question: '前刹车片磨损，需要更换', date: futureDate(-12), minutes: 17000, status: 2 }),
    fixOrder({ id: 4003, type: 2, question: '6000 公里常规保养', date: futureDate(5), minutes: 300, status: 1, store: '重庆南坪店' }),
    fixOrder({ id: 4004, type: 2, question: '换机油 + 机滤', date: futureDate(-30), minutes: 43000, status: 2, store: '成都天府大道店' }),
    fixOrder({ id: 4005, type: 1, question: '链条松紧调整', date: futureDate(-3), minutes: 4300, status: 3 }),
  ];
}

// ---------------------------------------------------------------- 积分记录

function buildScoreRecords() {
  return [
    { id: 5001, userid: 1, item: 1, score: 500, lastscore: 2860, otherinfo: '购车订单 ZX2026092800105 完成，赠送积分', createtime: ago(60) },
    { id: 5002, userid: 1, item: 2, score: 1500, lastscore: 2360, otherinfo: '兑换「ZX500RR 1:12 合金模型」', createtime: ago(3000) },
    { id: 5003, userid: 1, item: 1, score: 300, lastscore: 3860, otherinfo: '每日签到', createtime: ago(4320) },
    { id: 5004, userid: 1, item: 2, score: 800, lastscore: 3560, otherinfo: '兑换「骑行手套（夏季款）」', createtime: ago(7200) },
    { id: 5005, userid: 1, item: 1, score: 1000, lastscore: 4360, otherinfo: '预约试驾完成，赠送积分', createtime: ago(9000) },
    { id: 5006, userid: 1, item: 3, score: 0, lastscore: 3360, otherinfo: '积分规则调整，历史积分同步', createtime: ago(20000) },
  ];
}

function buildScoreOrders() {
  return [
    { id: 6001, orderno: 'SC2026101200601', userid: 1, spid: 3, score: 1500, status: 1, createtime: ago(200) },
    { id: 6002, orderno: 'SC2026092000602', userid: 1, spid: 2, score: 800, status: 2, createtime: ago(29000) },
    { id: 6003, orderno: 'SC2026080100603', userid: 1, spid: 1, score: 200, status: 3, createtime: ago(100000) },
  ];
}

// ---------------------------------------------------------------- 系统内容

/** fieldid → 购车向导文案 */
const GUIDE_TEXT = {
  11: '恭喜您已成功锁定车辆！车辆锁定后我们将安排生产，请耐心等待门店交车通知。收到通知后请于 7 个工作日内到店签署购车合同并支付尾款、办理提车；如未提车的，车辆将顺延交付给下一个客户，定金不予退还。如有疑问请联系您的专属顾问。',
  12: '感谢您选择张雪机车！车辆已完成交付。如需售后保养服务，可在「个人中心 - 维修保养」中预约，全国门店通用。',
  13: '您的订单已支付成功。请在 24 小时内完成锁单，锁定后将安排车辆生产。若未及时锁单，系统将在 24 小时后自动为您锁定，排序以锁单顺序为准。',
  15: '请您核对以下订单信息，确认无误后提交。提交后请在 15 分钟内完成支付，超时订单将自动关闭。支付成功后 24 小时内需完成锁单。',
  20: '您正在使用秒杀券下单，请尽快完成支付。秒杀名额有限，超时未支付券将自动释放给其他用户。',
};

/** type → 协议 / 规则文案 */
const TREATY_TEXT = {
  1: '<h3>隐私政策</h3><p>我们非常重视您的个人信息保护。本政策说明我们如何收集、使用、存储和共享您的个人信息。</p><p>1. 我们仅收集为提供服务所必需的信息，包括手机号、姓名、身份证号、收货地址等。</p><p>2. 未经您的同意，我们不会向任何第三方提供您的个人信息，法律法规另有规定的除外。</p><p>3. 您可以随时在个人中心查看、更正或删除您的个人信息。</p>',
  2: '<h3>用户协议</h3><p>欢迎使用张雪机车小程序。在使用本服务前，请您仔细阅读并同意本协议。</p><p>1. 您承诺所提交的购车信息真实、准确、完整。</p><p>2. 定金支付后，订单将在 15 分钟内有效，超时未支付自动关闭。</p><p>3. 车辆锁定后定金不予退还，交付顺序以锁单顺序为准。</p>',
  3: '<h3>积分规则</h3><p><b>一、积分获取</b></p><p>· 完成购车订单：+500 积分</p><p>· 完成预约试驾：+1000 积分</p><p>· 每日签到：+300 积分</p><p>· 参与论坛互动：+10 积分/次</p><p><b>二、积分使用</b></p><p>积分可在「积分商城」兑换配件、周边及保养券，兑换后积分立即扣除，恕不退还。</p><p><b>三、积分有效期</b></p><p>积分自获得之日起 24 个月内有效，逾期自动清零。</p>',
  4: '<h3>提车说明</h3><p>1. 车辆到店后，我们将通过短信和电话通知您。</p><p>2. 提车时请携带本人身份证原件及购车合同。</p><p>3. 如需代办上牌，请提前 3 个工作日告知门店并准备相关材料。</p><p>4. 提车前请仔细检查车辆外观、里程数及随车工具，确认无误后签署交接单。</p>',
  10: '<img src="' + abs('banner-3') + '" style="width:100%" /><h3>张雪机车 · 官方直营</h3><p>全国 8 家直营门店，支持金融分期、代客上牌、24 小时道路救援。欢迎到店试驾体验。</p>',
};

// ---------------------------------------------------------------- 首页轮播

/**
 * 构建一次就固定下来：首页会 JSON.stringify 整个数组做对比，
 * 如果 id 每次都变，视图会被判定为「有变化」而反复重绘。
 */
const SWIPERS = [
  { img: 'banner-1', gid: 1, sort: 1 },
  { img: 'banner-2', gid: 3, sort: 2 },
  { img: 'banner-3', gid: 4, sort: 3 },
].map((it, i) => {
  const im = imgObj(it.img);
  return {
    id: i + 1,
    imgsid: im.id,
    gid: it.gid,
    createtime: '2026-01-02 21:45:59',
    updatetime: null,
    sort: it.sort,
    status: 1,
    img: im,
    // 前端读的是 headimgurl（不是 img.url），所以两个都给
    headimgurl: im.url,
  };
});

// ======================================================================
// 四、路由
// ======================================================================

/** 秒杀券库存（每次 panicBuy 会真的减） */
let couponStock = { remaining: 37, total: 100 };

const ROUTES = {
  // ---------------------------------------------------------- 首页 / 系统
  '/index/getindeximglist': () =>
    ok({ data: SWIPERS, count: SWIPERS.length }, `查询首页轮播封面图列表成功！共${SWIPERS.length}条数据。`),

  '/index/getsyscontentbyfield': (q) => {
    // 首页轮播图下方的富文本板块
    return ok(
      `<h3>张雪机车 · 官方直营</h3><p>全国 8 家直营门店，支持金融分期、代客上牌、24 小时道路救援。</p><img src="${abs('banner-3')}" style="width:100%" />`,
      '获取成功'
    );
  },

  '/index/getsyscontentbyfieldid': (q) => {
    const fieldid = Number(q.fieldid);
    // fieldid 14 是「是否显示在线客服」的开关，前端会 Number() 它
    if (fieldid === 14) return ok('1', '获取成功');
    return ok(GUIDE_TEXT[fieldid] || GUIDE_TEXT[13], '获取成功');
  },

  '/index/getsysinfo': () => ok('023-6888 6666', '获取成功'),

  '/index/gettreatycontent': (q) => {
    const type = Number(q.type);
    return ok(TREATY_TEXT[type] || TREATY_TEXT[1], '获取成功');
  },

  '/index/getsourceinfobysid': (q) => {
    const im = imgObj('bike-1');
    return ok({
      id: im.id, adminid: null, userid: 1,
      thumbnail: im.thumbnail, thumbwidth: 120, thumbheight: 106,
      url: im.url, fileurl: im.fileurl, width: 400, height: 400,
      suffix: '.png', size: 1068947, type: 1, duration: null,
      createtime: ago(1440), updatetime: null, category: '', otherinfo: null, status: 1,
    }, '获取成功!');
  },

  '/index/uploadsource': () => ok({ sid: 999, url: rel('avatar') }, '上传成功'),

  // ---------------------------------------------------------- 门店
  '/store/getstorelistbycity': () => ok(STORES, `查询成功！共${STORES.length}条数据。`),

  '/store/getstoreinfobysid': (q) => {
    const s = STORES.find((x) => String(x.id) === String(q.sid)) || STORES[0];
    return ok(s, '查询门店信息成功！');
  },

  '/store/getnearstorebypos': () => ok({ store: STORES[0], distance: 1.23 }, '获取最近门店成功！'),

  // ---------------------------------------------------------- 产品
  '/product/getproductcatelist': () => ok(CATES, '获取分类列表成功！'),

  '/product/getproductlist': (q) => {
    const cateid = q.cateid ? String(q.cateid) : '';
    const type = q.type ? Number(q.type) : null;
    let list = PRODUCTS.slice();
    if (cateid) list = list.filter((p) => String(p.cateid) === cateid);
    if (type) list = list.filter((p) => Number(p.type) === type);
    return ok(list, `获取产品列表成功！共拉取到${list.length}件商品。`);
  },

  '/product/getproductinfobypid': (q) => {
    const p = findProduct(q.pid);
    return p ? ok(p, '获取产品详情成功！') : bad('产品不存在');
  },

  '/product/getcanbuyproductnumbyidnumber': () => ok({ can_buy: true, num: 1 }, '可以购买'),
  '/product/getcanbuyproductnumbypid': () => ok({ can_buy: true, num: 1 }, '可以购买'),

  // ---------------------------------------------------------- 用户
  '/user/getuserinfobyid': () => ok(userInfo(), '获取用户的基本信息成功！'),

  '/user/getopenidbycode': () => ok({ openid: OPENID, session_key: 'mockSessionKey==' }, '获取成功！'),

  '/user/loginbypwd': () => ok(userInfo(), '登录成功！'),

  '/user/checkcode': () => ok(userInfo(), '验证成功！'),

  '/user/getphonebycode': () => ok(userInfo(), '登录成功！'),

  '/user/getaccesstoken': () => ok({ access_token: 'MOCK_ACCESS_TOKEN_ZXmini', expires_in: '2026-12-31 23:59:59' }, '获取access_token成功！'),

  // 前端会读 data.body.Code === 'OK' 才认为发送成功
  '/user/sendmsgverify': (q) => ok({ body: { Code: 'OK', Message: '短信发送成功', Phone: q.phone || PHONE } }, '发送成功！'),

  '/user/updateuserinfobyid': () => ok(userInfo(), '更新用户资料成功！'),

  '/user/bindphonebyopenid': () => ok(userInfo(), '绑定成功！'),

  '/user/updatephone': () => ok(userInfo(), '修改成功！'),
  '/user/bindbyphonepwd': () => ok(userInfo(), '修改成功！'),

  // ---------------------------------------------------------- 购车订单
  '/order/getorderlist': () => {
    const list = buildOrderList();
    return ok({ data: list, count: list.length }, `获取购车订单列表成功！共拉取到${list.length}条数据。`);
  },

  '/order/getorderinfobyoid': (q) => {
    const o = findOrder(q.oid || q.id);
    return o ? ok(o, '请求成功！') : bad('订单不存在', 404);
  },

  '/order/getdeliverypopupinfo': (q) => {
    const o = findOrder(q.oid || q.id);
    return ok({
      lock_sort: o ? o.lock_sort : 37,
      sortnum: o ? o.sortnum : 37,
      product_name: o ? `${o.model}${o.name}` : 'ZX800巡航版',
      expected_delivery_date_text: (o && o.expected_delivery_date_text) || futureDate(40),
      delivery_date_text: (o && o.expected_delivery_date_text) || futureDate(40),
    }, '获取成功！');
  },

  /**
   * 这个接口在同一页被用了两次：
   *   - 下单前：读 data.popup_content，渲染「重要提示」弹窗
   *   - 支付后：读 data.expected_sort，渲染「订单确认」弹窗
   * 两个字段都得给，少一个就有一个弹窗是空的。
   */
  '/order/getorderconfirmpopup': () => ok({
    expected_sort: 38,
    count: 37,
    popup_content:
      '<p>尊敬的顾客您好：</p>' +
      '<p>您即将提交的是<b>购车定金订单</b>，请仔细阅读以下内容：</p>' +
      '<p>1、提交订单后请在 <b>15 分钟</b>内完成支付，超时订单将自动关闭；</p>' +
      '<p>2、支付成功后 <b>24 小时</b>内需完成锁单，逾期系统将自动为您锁定，定金不退；</p>' +
      '<p>3、车辆交付顺序以锁单顺序为准，具体交付时间以门店通知为准；</p>' +
      '<p>4、定金支付后如申请退款，需经门店审核通过后原路退回，退款处理时间为 3-7 个工作日。</p>' +
      '<p>请确认以上内容后继续操作。</p>',
  }, '获取成功！'),

  '/order/checkiplimit': () => ok({ frozen: false, remain: 5 }, '正常'),

  '/order/checkparameter': () => ok(true, '参数合法'),
  '/order/judgestock': () => ok({ status: 1, stock: 99 }, '库存充足'),

  '/order/createorder': (q) => {
    const oid = nextOid();
    const pid = Number(q.pid) || 1;
    const prod = findProduct(pid);
    // 商品名是「ZX500RR 拉力版」这种形式，拆成 model + name 两个字段
    const [model, name] = prod ? prod.name.split(/\s+/) : ['ZX500', '街车版'];

    // 把这单记下来：支付后状态要能跟着变，否则前端支付成功后的轮询会白等满 12 秒
    runtimeOrders.set(String(oid), order({
      id: oid,
      orderno: 'ZX' + new Date().toISOString().slice(0, 10).replace(/-/g, '') + String(oid),
      status: 1, minutes: 0,
      pid, model, name,
      color: '曜石黑', version: '标准版',
      paymoney: prod ? Number(prod.orderprice) : 5000,
      money: prod ? Number(prod.price) : 39980,
      img: `bike-${pid}`,
    }));
    return ok({ oid, prepayid: 'mock_prepay_id' }, '下单成功！');
  },

  '/order/lockorder': (q) => {
    const oid = String(q.oid || 1003);
    // 真实后端会按 pid 取 max(lock_sort)+1 排队；这里发个递增号，锁完列表里就能看到
    if (!lockedOrderIds.has(oid)) lockedOrderIds.set(oid, ++lockSeq);
    return ok({ oid: Number(oid), lock_sort: lockedOrderIds.get(oid) }, '锁车成功！');
  },

  // 前端会 JSON.parse(data.prepay.orderinfo) 去唤起支付
  '/order/payorderbyoid': (q) => {
    const oid = q.oid || 1001;
    paidOrderIds.add(String(oid)); // 记下已支付，订单状态立刻前进一格
    return ok({
      oid,
      prepay: {
        prepayid: 'mock_prepay_id',
        orderinfo: JSON.stringify({
          timeStamp: String(Math.floor(Date.now() / 1000)),
          nonceStr: 'mocknoncestr000000000000000000',
          package: 'prepay_id=mock_prepay_id',
          signType: 'RSA',
          paySign: 'mockpaysign',
        }),
      },
    }, '获取支付参数成功！');
  },

  '/order/cancelorderbyoid': () => ok(null, '订单已关闭！'),

  '/order/updateorderinfo': () => ok(true, '更新成功！'),

  '/order/refundapplybyoid': () => ok(true, '退款申请已提交！'),

  '/order/confirmorder': () => ok(true, '确认成功！'),

  // ---------------------------------------------------------- 秒杀券
  '/coupon/getcouponlistbyid': (q) => {
    const o = findOrder(q.id || q.oid) || buildOrderList().find((x) => x.orderCode);
    return ok([o], '查询成功');
  },

  '/coupon/createcouponorder': () => ok({ oid: nextOid(), prepayid: 'mock_prepay_id' }, '下单成功！'),

  '/coupon/panicbuy': () => {
    if (couponStock.remaining <= 0) {
      return { code: 201, msg: '已告罄', data: { remaining: 0, total: couponStock.total } };
    }
    couponStock.remaining -= 1;
    const oid = nextOid();
    const orderCode = 'rewx' + Date.now().toString().slice(-10);
    // 同样记下来：支付后券状态要能跟着变
    runtimeOrders.set(String(oid), couponOrder({
      id: oid, orderCode, code: 'MOCK' + String(oid).slice(-4),
      status: 0, minutes: 0, paymoney: 100, goodId: 6,
    }));
    return {
      code: 200,
      msg: '抢购成功！',
      data: {
        data: { id: oid, orderCode },
        remaining: couponStock.remaining,
        total: couponStock.total,
      },
    };
  },

  '/coupon/cancelorder': () => ok(null, '已取消！'),
  '/coupon/payorderbyoid': (q) => {
    const oid = q.oid || 2001;
    paidOrderIds.add(String(oid)); // 记下已支付，券状态立刻从「待支付」变「待审核」
    return ok({
      oid,
      prepay: {
        prepayid: 'mock_prepay_id',
        orderinfo: JSON.stringify({
          timeStamp: String(Math.floor(Date.now() / 1000)),
          nonceStr: 'mocknoncestr000000000000000000',
          package: 'prepay_id=mock_prepay_id',
          signType: 'RSA',
          paySign: 'mockpaysign',
        }),
      },
    }, '获取支付参数成功！');
  },

  // ---------------------------------------------------------- 积分商城
  '/scoreproduct/getscoreproductcatelist': () => ok(
    [{ id: 1, catename: '配件' }, { id: 2, catename: '其他' }],
    '查询积分商品分类成功！'
  ),

  '/scoreproduct/getscoreproductlist': (q) => {
    const cateid = q.cateid ? String(q.cateid) : '';
    let list = SCORE_PRODUCTS.map(scoreProduct);
    if (cateid) list = list.filter((p) => String(p.cateid) === cateid);
    return ok(list, `查询积分商品列表成功！共${list.length}条数据。`);
  },

  '/scoreproduct/getscorelistbyid': () => ok(buildScoreRecords(), '查询积分变更记录列表成功！'),

  '/scoreproduct/createscoreproductorder': () => ok({ oid: nextOid() }, '兑换成功！'),

  '/scoreproduct/getuserscoreproductorderlist': () => ok(buildScoreOrders(), '查询积分商品订单列表成功！'),

  // ---------------------------------------------------------- 预约试驾
  '/driveorder/getgoodlist': () => {
    const list = PRODUCTS.filter((p) => p.allowdrive === 1);
    return ok(list, `获取产品列表成功！共拉取到${list.length}件商品。`);
  },

  '/driveorder/createdriveorder': () => ok({ doid: String(nextOid()) }, '预约试驾成功！'),

  '/driveorder/getdriveorderlistbyid': () => ok(buildDriveOrders(), '查询试驾订单信息列表成功！'),

  '/driveorder/canceldriveoderbydid': () => ok(null, '取消成功！'),

  // ---------------------------------------------------------- 维修保养
  '/fixorder/createfixorder': () => ok({ foid: String(nextOid()) }, '提交维修保养订单成功！'),

  '/fixorder/getfixorderlistbyid': (q) => {
    let list = buildFixOrders();
    if (q.type) list = list.filter((o) => String(o.type) === String(q.type));
    return ok(list, `查询用户的维修保养订单信息列表成功！共${list.length}条数据!`);
  },

  '/fixorder/cancelfixoderbyfid': () => ok(null, '取消本次预约记录成功！'),
};

let oidSeq = 7000;
const nextOid = () => ++oidSeq;

/**
 * 查表：先按完整路径，再退化到「最后两段」。
 * 这样既兼容 /order/createOrder，也兼容后端实际带的 /index.php/ 前缀
 * 和大小写差异（接口文档里就有 Order/checkParameter 这种写法）。
 */
function lookup(pathname) {
  const p = pathname.replace(/^\/index\.php/, '').replace(/\/+$/, '').toLowerCase();
  if (ROUTES[p]) return ROUTES[p];
  const segs = p.split('/').filter(Boolean);
  if (segs.length >= 2) {
    const short = '/' + segs.slice(-2).join('/');
    if (ROUTES[short]) return ROUTES[short];
  }
  return null;
}

function route(pathname, query) {
  // ---- 占位图 ----
  if (pathname.startsWith('/uploads/')) {
    return { __image: pathname.slice('/uploads/'.length).replace(/\.(png|jpg|jpeg|gif)$/i, '') };
  }

  const handler = lookup(pathname);
  if (handler) {
    try {
      return handler(query);
    } catch (err) {
      console.error('  [mock] 处理出错:', pathname, err);
      return bad('mock 内部错误: ' + err.message);
    }
  }

  // ---- 其余接口：一律返回成功，让前端流程能走完 ----
  return ok({}, '操作成功（mock 未实现该接口）');
}

// ======================================================================
// 五、HTTP 服务
// ======================================================================

function readBody(req) {
  return new Promise((resolve) => {
    const chunks = [];
    req.on('data', (c) => chunks.push(c));
    req.on('end', () => {
      const raw = Buffer.concat(chunks).toString('utf8');
      if (!raw) return resolve({});
      try {
        const parsed = JSON.parse(raw);
        // 有些调用传的是裸值（比如 getInfo(1)），退化成 { id: 1 }
        return resolve(parsed && typeof parsed === 'object' ? parsed : { id: parsed });
      } catch (e) {
        // 不是 JSON，按 querystring 解析
        const out = {};
        raw.split('&').forEach((kv) => {
          const [k, v] = kv.split('=');
          if (k) out[decodeURIComponent(k)] = decodeURIComponent(v || '');
        });
        return resolve(out);
      }
    });
    req.on('error', () => resolve({}));
  });
}

/** 只打印「有意义的」请求，图片和兜底不刷屏 */
const NOISY = /^\/uploads\//;

const server = http.createServer(async (req, res) => {
  const parsed = new URL(req.url, `http://${HOST}:${PORT}`);
  const pathname = parsed.pathname;
  const query = Object.fromEntries(parsed.searchParams.entries());

  // POST 的 body 也并进 query，方便按 oid / id / pid 取值
  const body = await readBody(req);
  Object.assign(query, body);

  const result = route(pathname, query);

  // ---- 图片分支 ----
  if (result && result.__image !== undefined) {
    const png = getPng(result.__image);
    res.writeHead(200, {
      'Content-Type': 'image/png',
      'Content-Length': png.length,
      'Cache-Control': 'no-cache',
    });
    res.end(png);
    return;
  }

  const payload = JSON.stringify(result);
  res.writeHead(200, {
    'Content-Type': 'application/json; charset=utf-8',
    'Content-Length': Buffer.byteLength(payload),
  });
  res.end(payload);

  if (!NOISY.test(pathname)) {
    const hit = lookup(pathname) ? '' : '  ← 兜底';
    console.log(`  [mock] ${req.method} ${pathname}  ->  ${result.code}${hit}`);
  }
});

server.listen(PORT, HOST, () => {
  const total = Object.keys(ROUTES).length;
  console.log('');
  console.log('  ┌────────────────────────────────────────────┐');
  console.log('  │  张雪机车小程序 · 本地 Mock 服务已启动        │');
  console.log('  └────────────────────────────────────────────┘');
  console.log('');
  console.log(`  地址：http://${HOST}:${PORT}`);
  console.log(`  已实现 ${total} 个接口，覆盖首页/商品/订单/门店/积分/试驾/维修/用户`);
  console.log('');
  console.log('  图片按需生成，路径形如 /uploads/bike-1.png');
  console.log('  等待小程序请求…（Ctrl+C 停止）');
  console.log('');
});
