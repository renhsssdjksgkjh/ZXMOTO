# 张雪机车小程序 · 本地 Mock 服务

让小程序在**不依赖任何后端**的情况下完整跑起来，所有页面都有内容可看。

后端两台服务器（测试服 `zxcs` / 正式服 `jcxcx`）都已下线，小程序虽然能在微信开发者工具里渲染，
但所有接口拿不到数据，页面全是空的。这个服务就是补上那一层数据。

---

## 怎么跑

### 1. 启动服务

在本目录下执行：

```bash
node server.js
```

看到这段就说明起来了：

```
┌────────────────────────────────────────────┐
│  张雪机车小程序 · 本地 Mock 服务已启动        │
└────────────────────────────────────────────┘
地址：http://127.0.0.1:3399
已实现 45 个接口，覆盖首页/商品/订单/门店/积分/试驾/维修/用户
```

**这个窗口要一直开着**，关掉服务小程序就取不到数据了。停止按 `Ctrl+C`。

> 零依赖，不需要 `npm install`。只用 Node 内置的 `http` 和 `zlib`。

### 2. 让小程序指向本地

小程序产物里的接口地址已经改好了（`zxjc-xcx/unpackage/dist/build/mp-weixin/app.js`）：

```js
o.index.$api = "http://127.0.0.1:3399"
```

如果哪天重新编译了小程序，这个改动会被覆盖，需要重新改一次（见文末）。

### 3. 在微信开发者工具里重新编译

打开项目（目录 `zxjc-xcx/unpackage/dist/build/mp-weixin`），点工具栏的「编译」。

---

## 各页面能看到什么

### 首页（`pages/index/index`）
- **3 张轮播图**（渐变占位图），点进去跳对应的商品详情
- 轮播图下方可**下滑切换**到第二个板块（富文本内容）

### 商品列表（`pages/products/list`）
- 顶部 6 个分类：街车 / 复古 / 拉力 / 巡航 / 配件 / **核销券**
- 5 款机车 + 1 张秒杀券，每款显示对应配色的封面图

### 商品详情（`pages/products/detail`）
- 多颜色切换（3 个色款）、版本切换（标准版 / 高配版）、加装件选择（轮毂）
- **售罄态可看**：ZX500RR 拉力版的「军用绿」`left_stock = 0`，会显示「（售罄）」
- ZX500RR 首发纪念券是 `type = 4`，走**秒杀抢单**流程

### 门店（`pages/store/index`）
- 地图上 8 个门店标记点
- 省份 / 城市二级筛选（重庆 / 四川 / 北京 / 广东 / 浙江）
- 门店卡片：名称、地址、距离、维修保养、联系门店、导航

### 购车订单列表（`pages/order/list`）
13 条数据，覆盖后端全部 9 个订单状态 + 秒杀券的 3 个状态：

| 订单号 | status | 你会看到 |
|---|---|---|
| 1001 | 1 待支付 | 15 分钟支付倒计时**正在跳** |
| 1002 | 1 待支付 | 下单 25 分钟 → 红字「已超时，等待取消」 |
| 1003 | 2 已支付 | 24 小时自动锁单倒计时**正在跳** |
| 1004 | 3 已锁定 | 显示「已锁单」，多一个橙色「交期查看」按钮 |
| 1005 | 4 已完成 | 「交付详情」按钮 |
| 1006 | 5 订单关闭 | 只读 |
| 1007~1010 | 6/7/8/9 | 退款申请中 / 审核通过 / 拒绝 / 成功 |
| 2001 | 券 0 | 秒杀 15 分钟倒计时**正在跳** |
| 2002 | 券 1 | 待审核 |
| 2003 | 券 3 | 未使用，详情页有二维码 |

**倒计时是真的在跳的** —— 假数据里的 `createtime` 是按「距今 N 分钟」动态算的，
不是写死的日期，所以每次请求倒计时都是活的。

### 订单详情页
| 从哪进 | 页面 | 说明 |
|---|---|---|
| 1003「进入锁车」 | `detail` | 待锁定单，24h 倒计时 + 锁定按钮 |
| 1004「详情」 | `detail-lock` | 已锁定，显示「第 37 位锁单车主」 |
| 1005「交付详情」 | `detail-finish` | 已完成，尾款已付 |
| 1001 等「详情」 | `detail1` | 通用详情 |
| 2003「详情」 | `detail-coupon` | 秒杀券 + 二维码 |

### 个人中心（`pages/mine/index`）
- 头像、昵称、手机号、积分 2860
- 客服电话（点「客服热线」弹 023-6888 6666）

### 积分商城
| 页面 | 内容 |
|---|---|
| `point/index` | 2 个分类，5 件积分商品，顶部显示可用积分 |
| `point/myPoint` | 6 条积分变更记录（+/-/变更三种类型） |
| `point/exchange/index` | 3 条兑换记录（待确认 / 已兑换 / 兑换关闭） |
| `point/pointRule` | 积分规则富文本 |
| `point/detail` | 商品详情（数据由列表页带过来，不请求接口） |

### 预约试驾
| 页面 | 内容 |
|---|---|
| `testDrive/testDrive` | 5 款可试驾车型下拉、8 家门店选择、日期选择 |
| `testDrive/list` | 3 条试驾记录（已预约 / 已完成 / 已取消） |

### 维修保养
| 页面 | 内容 |
|---|---|
| `services/index` | 维修/保养二选一、门店、日期、问题描述 |
| `services/list` | 5 条记录，按维修/保养分 tab |

### 登录 / 注册 / 完善资料
- **验证码**：点「发送验证码」直接返回成功，倒计时开始跑
- **登录**：`admin` 随便填，只要手机号格式对、密码 ≥ 6 位就能登录成功
  （会往 storage 里写一份完整的 `userInfo`，包含 `id` / `phone` / `nickname` / `score` / `img`）
- **完善资料**：能读到当前用户信息并回填

---

## 接口覆盖

共 **45 个**接口。响应格式对齐后端 `BaseController::result()`：

```json
{ "code": 200, "msg": "...", "data": { ... } }
```

| 模块 | 接口 |
|---|---|
| 首页 / 系统 | `getIndexImgList` `getSysContentByField` `getSysContentByFieldid` `getSysInfo` `getTreatyContent` `getSourceInfoBySid` `uploadSource` |
| 门店 | `getStoreListByCity` `getStoreInfoBySid` `getNearStoreByPos` |
| 产品 | `getProductCateList` `getProductList` `getProductInfoByPid` `getCanBuyProductNumByIdnumber` `getCanBuyProductNumByPid` |
| 用户 | `getUserInfoById` `getOpenidByCode` `loginByPwd` `checkCode` `getPhoneByCode` `getAccessToken` `sendMsgVerify` `updateUserInfoById` `bindPhoneByOpenid` |
| 购车订单 | `getOrderList` `getOrderInfoByOid` `getDeliveryPopupInfo` `getOrderConfirmPopup` `checkIpLimit` `checkParameter` `judgeStock` `createOrder` `lockOrder` `payOrderByOid` `cancelOrderByOid` `updateOrderInfo` `refundApplyByOid` |
| 秒杀券 | `getCouponListById` `createCouponOrder` `payOrderByOid` `panicBuy` `cancelOrder` |
| 积分商城 | `getScoreProductCateList` `getScoreProductList` `getScoreListById` `createScoreProductOrder` `getUserScoreProductOrderList` |
| 预约试驾 | `getGoodList` `createDriveOrder` `getDriveOrderListById` `cancelDriveOderByDid` |
| 维修保养 | `createFixOrder` `getFixOrderListById` `cancelFixOderByFid` |

**其余任何接口**一律返回 `{code:200, data:{}}`，保证前端流程不会中途报错。

### 关于商品图

`/uploads/*.png` 是**运行时用 zlib 现生成的渐变 PNG**，不依赖任何图片文件。
每款车 / 每张轮播 / 每个积分商品配色不同，方便区分卡片。

### 关于「一个接口两种用途」

`/order/getOrderConfirmPopup` 在 `pages/products/order.vue` 里被调用了**两次**，读的是不同字段：

| 时机 | 读的字段 | 渲染 |
|---|---|---|
| 点「提交订单」后 | `popup_content` | 「⚠️ 重要提示」弹窗正文 |
| 支付成功后 | `expected_sort` | 「订单确认」弹窗里的预计排序 |

两个字段都得返回，少一个对应的弹窗就是**空壳**（框架弹出来、里面没字）。
你现在看到的「重要提示没有数据」就是这个原因，已补上。

### 关于写操作

下单、锁车、支付这些接口一律返回成功，让流程能走完。
其中 `/order/payOrderByOid` 会返回一个**格式完整但假的** `prepay.orderinfo`，
所以 `uni.requestPayment` 会被正常唤起，然后在开发者工具里失败 →
前端 toast「支付已取消」→ 自动跳到订单列表。这是预期行为，不是 bug。

### 关于秒杀

`/coupon/panicBuy` 的库存是**真的会减的**（初始 37/100）。
抢完 37 次之后会返回「已告罄」。重启服务即恢复。

---

## 重新编译后怎么恢复

小程序重新编译会覆盖 `app.js`，接口地址会变回 `https://jcxcx.cqzxmoto.com`。

改回来（改的是**编译产物**，不是源码）：

```bash
# 在 zxjc-xcx/unpackage/dist/build/mp-weixin/ 下
sed -i 's|https://jcxcx.cqzxmoto.com|http://127.0.0.1:3399|g' app.js
```

如果你用的是 **dev 版产物**（`dist/dev/mp-weixin/`，从 HBuilderX 运行时用的那个），
它的原始地址是 `https://zxcs.cqzxmoto.com`，替换时注意区分。

---

## 这个改动碰了什么、没碰什么

| | |
|---|---|
| 新增 | `mock-server/server.js`、`mock-server/README.md` |
| 修改 | `zxjc-xcx/unpackage/dist/build/mp-weixin/app.js`（**编译产物**，1 个字符串）+ 备份 `app.js.orig.bak` |
| 未动 | `zxjc-xcx/` 的所有源码、`backend-后端源码/`、`store-admin/`、任何 `package.json` |

小程序源码一个字节都没改。想彻底还原，删掉 `mock-server/` 目录，
再把 `app.js.orig.bak` 覆盖回 `app.js` 即可。

---

## 已知的、**不是 mock 造成的**问题

这些是项目源码里本来就有的问题，mock 只是让它们显现出来。没有修改，只做记录。

| 现象 | 位置 | 原因 |
|---|---|---|
| 退款中的订单只在「全部」tab 出现 | `pages/order/list.vue` | `mapStatus()` 把 6~9 都映射成 5/6，但 tab 只到 4，没有承接的 tab |
| 待锁定页的交付弹窗从不出现 | `pages/order/detail.vue` | `dateParts` 在 `if` 块里用 `const` 声明、却在块外引用，必然抛 ReferenceError，被 catch 掉后直接跳转 |
| 请求失败时下拉刷新卡在三个点 | `pages/order/list.vue` | `getData()` 没有 try/catch，出错时提前 return，`refreshStatus` 没被重置 |
| 积分商品详情的图不显示 | `pages/point/detail.vue` | 模板调用了 `getFullPath()`，但脚本里没有定义这个函数 |
| 商品页和订单页的登录判断口径不一致 | `pages/mine/index.vue` vs `pages/products/*.vue` | 前者查 `userInfo.phone`，后者只查 storage 里有没有 `userInfo` |
| 「维修保养」记录点详情进不去 | `pages/services/list.vue` | 跳转的 `/pages/services/detail` 在 `pages.json` 里没有注册 |
