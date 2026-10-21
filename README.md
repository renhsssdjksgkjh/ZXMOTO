# 张雪机车（ZXMOTO）数字化销售平台

张雪机车线上销售与门店服务平台，包含 **微信小程序（用户端）**、**门店/总部管理后台**、**PHP 后端 API** 三个部分，另附一套**本地 Mock 服务**，可在后端不可用时独立演示前后端页面。

> 版本：小程序 `1.2.2`（`versionCode 100`）
> 后端框架：ThinkPHP 6.0 · PHP 7.1+
> 前端框架：Vue 3 · Element Plus · uni-app

---

## 仓库组成

| 目录 | 说明 | 技术栈 |
| --- | --- | --- |
| [`zxjc-xcx/`](#1-微信小程序-zxjc-xcx) | 用户端微信小程序：看车、下单、锁车、门店、积分、试驾、维修保养 | uni-app（Vue 3）+ 微信小程序 |
| [`store-admin/`](#2-管理后台-store-admin) | 门店与总部管理后台：订单、产品、门店、用户、积分、核销券、权限 | Vue 3 + Vue CLI 5 + Element Plus |
| [`backend-后端源码/`](#3-后端-backend-后端源码) | 小程序 API + 管理后台 API + 定时任务 | ThinkPHP 6.0 + MySQL |
| [`mock-server/`](#4-本地-mock-服务-mock-server) | 小程序接口的本地 Mock 服务（45 个接口，零依赖） | Node.js（内置模块） |
| [`store-admin/mock/`](store-admin/mock/index.js) | 管理后台开发环境的 Mock 中间件 | webpack devServer 中间件 |

根目录另附接口文档、功能清单、用户手册、定时器与服务器说明等资料，见 [相关文档](#相关文档)。

---

## 目录结构

```text
zxjc/
├── zxjc-xcx/                    # 微信小程序（uni-app 源码 + 编译产物）
│   ├── api/                     # 接口封装（按业务域拆分）
│   ├── pages/                   # 页面：首页/商品/订单/门店/积分/试驾/维修/登录...
│   ├── components/              # 公共组件（客服、富文本解析、折叠面板等）
│   ├── common/                  # 公共方法
│   ├── static/                  # 静态资源
│   ├── manifest.json            # 应用配置（appid、版本、权限）
│   ├── pages.json               # 页面路由与 tabBar
│   └── unpackage/               # 编译产物（dist/dev、dist/build）
│
├── store-admin/                 # 管理后台
│   ├── src/
│   │   ├── api/                 # 按业务域拆分的接口
│   │   ├── views/               # 页面（订单/产品/门店/用户/积分/核销券/权限...）
│   │   ├── layouts/             # 布局
│   │   ├── components/          # 通用表格、编辑器、滑块验证码等
│   │   ├── router/              # 路由与菜单配置
│   │   └── utils/               # 工具（城市数据、空闲检测）
│   ├── mock/index.js            # 开发环境 Mock 中间件
│   ├── .env.development         # 开发环境接口地址
│   ├── .env.production          # 生产环境接口地址
│   └── vue.config.js            # 代理、别名、Mock 挂载
│
├── backend-后端源码/             # 后端
│   ├── app/
│   │   ├── controller/          # 小程序接口控制器
│   │   │   └── admin/           # 管理后台接口控制器
│   │   ├── model/               # 数据模型
│   │   ├── command/             # 定时任务命令
│   │   └── common/              # 公共方法
│   ├── config/                  # 框架配置
│   ├── route/                   # 路由
│   ├── .env                     # 环境配置（数据库、短信等，勿提交）
│   └── think                    # ThinkPHP 命令行入口
│
├── mock-server/                 # 小程序本地 Mock 服务
│   ├── server.js                # 零依赖 Node 服务（端口 3399）
│   └── README.md                # 使用说明与已知问题
│
├── 张雪机车接口文档.md/.docx      # 前后端接口文档（Apipost 导出）
├── 系统功能清单.docx
├── 用户使用帮助手册V1.0.3.docx
├── 定时器说明
└── 服务器账号密码文档说明.txt      # ⚠️ 含敏感凭据
```

---

## 快速开始

### 1. 微信小程序 `zxjc-xcx`

使用 **HBuilderX** 导入项目目录 `zxjc-xcx`。

- 小程序 appid：`wx790bb6b59c8e920a`（见 [`manifest.json`](zxjc-xcx/manifest.json)）
- 接口域名在 [`main.js`](zxjc-xcx/main.js) 中设置：
  - 开发：`https://zxcs.cqzxmoto.com`
  - 生产：`https://jcxcx.cqzxmoto.com`
- 运行到微信开发者工具时编译产物在 `unpackage/dist/dev/mp-weixin/`
- 发行时产物在 `unpackage/dist/build/mp-weixin/`

> 两台后端服务器目前**均已下线**。若只想看页面效果，请使用 [本地 Mock 服务](#4-本地-mock-服务-mock-server)。

### 2. 管理后台 `store-admin`

```bash
cd store-admin
npm install
npm run serve     # 开发，默认 http://localhost:8080
npm run build     # 生产构建，产物在 dist/
```

开发环境下接口经 devServer 代理 `/api` → `VUE_APP_BASE_URL`（见 [`.env.development`](store-admin/.env.development)）。

**本地 Mock 默认开启**，挂载在 [`vue.config.js`](store-admin/vue.config.js) 的 `devServer.setupMiddlewares` 中，无需后端即可登录和浏览页面：

- 关闭方式：删除 `setupMiddlewares` 那一行，或把 [`store-admin/mock/index.js`](store-admin/mock/index.js) 里的 `ENABLE` 改为 `false`
- Mock 登录使用任意账号密码即可，返回一个拥有全部权限的演示管理员
- 仅 `npm run serve` 生效，`npm run build` 产物不受影响

### 3. 后端 `backend-后端源码`

环境要求：PHP 7.1+（生产环境实际使用 7.2）、MySQL、Composer，并启用 `curl / json / gd / openssl / dom / libxml / simplexml` 扩展。

```bash
cd backend-后端源码
composer install
cp .example.env .env      # 然后按实际环境填写数据库、短信等配置
php think run             # 或由 Nginx/Apache 指向 index.php
```

- 入口文件：`index.php`；命令行入口：`think`
- 小程序接口控制器：`app/controller/*.php`
- 管理后台接口控制器：`app/controller/admin/*.php`
- 短信能力依赖 `alibabacloud/dysmsapi-20170525`
- 数据库结构**未包含在本仓库中**，需从服务器导出

### 4. 本地 Mock 服务 `mock-server`

不需要安装依赖，直接运行：

```bash
cd mock-server
node server.js
```

启动后监听 `http://127.0.0.1:3399`，实现 45 个小程序接口（首页、商品、订单、门店、积分、试驾、维修、用户等），响应格式与后端一致。

小程序要连到本地 Mock 时，需将编译产物中的接口地址改为本地：

```bash
# 在 zxjc-xcx/unpackage/dist/build/mp-weixin/ 下
sed -i 's|https://jcxcx.cqzxmoto.com|http://127.0.0.1:3399|g' app.js
```

> 重新编译会覆盖该改动；dev 版产物的原始地址是 `https://zxcs.cqzxmoto.com`。
> 详细说明、各页面演示数据、以及**项目源码中已知但未修复的问题**，见 [`mock-server/README.md`](mock-server/README.md)。

---

## 接口约定

### 统一响应格式

```json
{ "code": 200, "msg": "ok", "data": {} }
```

列表接口的 `data` 固定为 `{ "data": [...], "count": 总数 }`。

### 请求头签名

小程序与管理后台均通过请求头携带身份信息：

| 请求头 | 说明 |
| --- | --- |
| `Request-Uid` | 当前用户 / 管理员 ID |
| `Request-Token` | 签名：小程序为 `md5(uid + 'zxmini').substring(0, 20)`，后台为 `md5(uid + 'zxjc').substring(0, 20)` |
| `Request-Time` | 请求时间，格式 `YYYY-MM-DD HH:mm:ss` |
| `Request-Openid` | 小程序用户 openid |

管理后台在业务码 `401001 / 401002` 时清除登录态并跳转登录页。

完整的接口清单与字段说明见 [`张雪机车接口文档.md`](张雪机车接口文档.md)（约 1.5 万行，含小程序 API 与管理员后台 API 两部分）。

---

## 功能模块

### 用户端小程序

| 模块 | 页面 |
| --- | --- |
| 首页 | 轮播图、公告/富文本、入口 |
| 商品 | 分类、列表、详情（颜色/版本/加装件）、购车须知、下单 |
| 秒杀券 | 限量券抢购、支付、核销二维码 |
| 购车订单 | 列表、详情、待锁定、已锁定、交付完成、退款申请 |
| 门店 | 地图选店、省市筛选、导航、联系门店 |
| 积分商城 | 积分商品、我的积分、兑换记录、积分规则 |
| 预约试驾 | 预约、记录 |
| 维修保养 | 预约、记录 |
| 用户 | 登录、注册、完善资料、个人中心 |
| 其他 | 客服、论坛、隐私弹窗 |

### 管理后台

| 模块 | 内容 |
| --- | --- |
| 订单 | 总部订单、门店订单、退款审核、核销/核销券 |
| 产品 | 产品、颜色、版本、加装件、机车类型、轮播图 |
| 门店 | 门店管理、门店标签 |
| 用户 | 小程序用户 |
| 积分 | 积分商品分类、积分商品、积分订单 |
| 预约试驾 | 总部 / 门店视角 |
| 维修保养 | 总部 / 门店视角 |
| 核销券审核 | 待审核、历史审核、历史提交、已驳回 |
| 系统 | 管理员、角色权限、修改密码、下载中心、系统信息 |

---

## 定时任务

服务器 crontab 配置见根目录 [`定时器说明`](定时器说明)，依赖 `php think` 命令：

| 命令 | 频率 | 作用 |
| --- | --- | --- |
| `order:lock` | 每 5 分钟 | 支付后 24 小时自动锁单 |
| `order:autocancel` | 每分钟 | 超时未支付订单自动取消 |
| `iplimit:clean` | 每天 01:00 | 清理 IP 限购记录 |
| `refund:pay` | 每天 02:00 | 退款打款处理 |
| `export:excel` | 每分钟 | 导出任务处理 |
| `order:cms` / `log:clean` | 未启用 | 订单 CMS 同步 / 日志清理 |

命令实现位于 `backend-后端源码/app/command/`，注册于 [`config/console.php`](backend-后端源码/config/console.php)。`order:cms`、`log:clean` 虽已注册，但 crontab 中对应行被注释，当前不会执行。

---

## 相关文档

| 文件 | 内容 |
| --- | --- |
| [`张雪机车接口文档.md`](张雪机车接口文档.md) / `.docx` | 小程序与管理后台全部接口 |
| `系统功能清单.docx` | 功能范围清单 |
| `用户使用帮助手册V1.0.3.docx` | 终端用户操作手册 |
| [`定时器说明`](定时器说明) | 服务器 crontab 与命令说明 |
| [`mock-server/README.md`](mock-server/README.md) | 本地 Mock 使用说明、演示数据、已知问题 |
| `服务器账号密码文档说明.txt` | 服务器信息 ⚠️ 含明文账号密码 |

---

## 注意事项

1. **敏感文件不要提交**：根目录 `服务器账号密码文档说明.txt` 与 `backend-后端源码/.env` 含服务器/数据库/短信凭据。当前 [`.gitignore`](.gitignore) 只忽略了 `node_modules/`、`dist/`、`unpackage/`、`.env`、`.DS_Store`，建议把 `服务器账号密码文档说明.txt` 也加入忽略列表，并立即轮换已泄露的凭据。
2. **后端已下线**：测试服 `zxcs.cqzxmoto.com` 与正式服 `jcxcx.cqzxmoto.com` 当前均不可用，页面演示请使用 Mock。
3. **Mock 不是后端**：Mock 只返回假数据，所有写操作都返回成功，支付参数也是假的；不可用于联调真实业务。
4. **编译产物会被覆盖**：小程序重新编译后，指向 `http://127.0.0.1:3399` 的地址改动会丢失，需重新替换。
5. **已知源码问题**：订单退款 tab 缺失、待锁定页交付弹窗报错、积分商品详情图不显示等，详见 [`mock-server/README.md`](mock-server/README.md#已知的不是-mock-造成的问题)。
6. **仓库无数据库脚本**：`backend-后端源码` 不包含 SQL 文件，部署前需另行准备数据库结构与初始数据。
