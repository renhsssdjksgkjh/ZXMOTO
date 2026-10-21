<template>
    <!-- 根据是否秒杀订单来动态切换底部留白 原120rpx -> 220rpx，避免底部内容被遮挡 -->
    <view class="container"
    :style="{ paddingBottom: '180rpx' }"
    >
        <!-- 商品信息 -->
        <view class="section">
            <image class="image" :src="formData.img" mode="aspectFit"></image>
            <view class="info">
                <view class="name">{{ formData.model ? formData.model + ' ' : '' }}{{ formData.name }}</view>

                <view class="price" v-if="formData.showprice">¥{{ Number(formData.money).toFixed(2) }}</view>
                <view class="price" v-else> ¥ 待定 </view>
                <!-- 新增库存展示 -->
                <view class="stock" v-if="isPanicBuyOrder">
                    总共：{{ stockInfo.total }} 张
                </view>
                <view class="stock" v-if="isPanicBuyOrder">
                    剩余：{{ stockInfo.remaining }} 张
                </view>
            </view>
            
        </view>

        <view class="extraInfo">
            <view class="extraInfoItem" v-if="Object.keys(versionData).length">
                <view class="label">版本:</view>
                <view class="value">{{ versionData.name }}</view>
            </view>
            <view class="extraInfoItem" v-if="addData.length" v-for="(item, index) in addData" :key="index">
                <view class="label">{{ item.cate }}:</view>
                <view class="value">{{ item.name }}￥{{ Number(item.addpay).toFixed(2) }}</view>
            </view>
        </view>
        <!-- 预定方式 -->
        <view class="card" v-if="formData.paymoney != 0">
            <view class="title">预定方式</view>
            <view class="info">
                <text class="label">预付定金</text>
                <text class="amount">¥{{ Number(formData.paymoney).toFixed(2) }}</text>
            </view>
            <view class="info">
                <text class="label">尾款</text>
                <text class="amount" v-if="formData.showprice">¥{{ Math.max(0, formData.money - formData.paymoney).toFixed(2) }}</text>
                <text class="amount" v-else>¥ 待定</text>
            </view>
            <text class="tip">支付定金后锁定订单，剩余款项提车时支付</text>
        </view>
        <view class="card" v-else>
            <view class="title">预定方式</view>
            <view class="info">
                <text class="label">全款支付</text>
                <text class="amount">¥{{ Number(formData.money).toFixed(2) }}</text>
            </view>
        </view>

        <!-- 提车人信息 -->
        <view class="card">
            <view class="title">提车人信息</view>
            <view class="form-item">
                <text class="label required">您的姓名</text>
                <input class="input" type="text" v-model="formData.nickname" placeholder="请输入姓名" />
            </view>
            <view class="form-item">
                <text class="label required">提车门店</text>
                <picker class="picker" :range="range" mode="multiSelector" @change="handleStoreChange"
                    @columnchange="columnchange" v-if="!isPanicBuyOrder">
                    <view class="picker-value">
                        {{ formData.storeId ? formData.storeName : '请选择门店' }}
                    </view>
                </picker>
                <view class="picker-value" v-else>
                    {{ formData.storeName || '张雪机车旗舰店' }}
                </view>
            </view>
            <view class="form-item">
                <text class="label required">联系方式</text>
                <input class="input" type="number" v-model="formData.phone" placeholder="请输入手机号码" maxlength="11" />
            </view>
            <view class="form-item">
                <text class="label required">身份证号</text>
                <input class="input" type="idcard" v-model="formData.idnumber" placeholder="请输入身份证号" maxlength="18" />
                <text style="color: #e6a23c; font-size: 24rpx; display: block; margin-top: 8rpx;">
                    订车时填报的身份证号和提车时开发票的身份证号必须一致，不能更改，请务必填写正确的身份证号
                </text>
            </view>
            <view class="form-item">
                <text class="label">备注</text>
                <input class="input" type="text" v-model="formData.otherinfo" placeholder="请输入内容" />
            </view>
        </view>

        <view class="deliver" v-if="deliverInfo">
            <view class="info">
                <text>{{ deliverInfo }}</text>
            </view>
        </view>

        <!-- 购车须知 -->
        <view class="notice-section">
            <checkbox-group @change="handleAgreementChange">
                <label class="agreement">
                    <checkbox ref="noticeCheck" value="noticeStatus" :checked="noticeStatus" color="#007AFF" />
                    <text class="agreement-text">我已阅读并同意</text>
                    <text class="agreement-link" @tap.stop="showNotice">《购车须知》</text>
                </label>
            </checkbox-group>
        </view>

        <!-- 底部提交栏（含倒计时） -->
        <view class="submit-bar">
            <!-- 秒杀订单倒计时 -->
            <view class="submit-countdown" v-if="isPanicBuyOrder && !orderSubmitted">
                <text class="countdown-text">剩余支付时间：</text>
                <uni-countdown
                    :color="'#d4380d'"
                    :minute="countdownData.minutes"
                    :second="countdownData.seconds"
                    :show-day="false"
                    :show-hour="false"
                    @timeup="handleCountdownEnd"
                />
            </view>
            <!-- 普通订单倒计时 -->
            <view class="submit-countdown" v-if="!isPanicBuyOrder && !orderSubmitted && !orderExpired">
                <text class="countdown-text">下单倒计时：</text>
                <uni-countdown
                    :color="'#d4380d'"
                    :minute="orderCountdown.minutes"
                    :second="orderCountdown.seconds"
                    :show-day="false"
                    :show-hour="false"
                />
            </view>
            <view class="submit-row">
                <view class="price-info">
                    <text class="deposit-text">{{ formData.paymoney != 0 ? '定金' : '总价' }}：</text>
                    <text class="deposit-value">{{ formData.paymoney != 0 ? Number(formData.paymoney).toFixed(2) : Number(formData.money).toFixed(2) }}</text>
                </view>
                <button :loading="submitStatus" :disabled="submitDisabled || orderExpired" class="submit-btn" @tap="handleSubmit">{{ orderExpired ? '已超时' : '提交订单' }}</button>
            </view>
        </view>
    </view>
    <!-- 下单前重要提示弹窗 -->
    <view class="order-confirm-mask" v-if="preOrderPopupVisible" @tap="preOrderPopupResolve && preOrderPopupResolve(false)">
        <view class="pre-order-popup" @tap.stop>
            <view class="pre-order-title">⚠️ <text style="color:red;font-weight:bold;">重要提示</text></view>
            <scroll-view scroll-y class="pre-order-body">
                <text class="pre-order-content">{{ preOrderPopupContent }}</text>
            </scroll-view>
            <view class="order-confirm-footer">
                <view class="order-confirm-btn cancel" @tap="preOrderPopupResolve && preOrderPopupResolve(false)">取消</view>
                <view class="order-confirm-btn confirm" @tap="preOrderPopupResolve && preOrderPopupResolve(true)">确认</view>
            </view>
        </view>
    </view>
    <!-- 订单确认自定义弹窗 -->
    <view class="order-confirm-mask" v-if="orderConfirmPopupVisible" @tap="handleOrderConfirmCancel">
        <view class="order-confirm-popup" @tap.stop>
            <view class="order-confirm-title">订单确认</view>
            <scroll-view scroll-y class="order-confirm-body">
                <rich-text :nodes="orderConfirmHtml"></rich-text>
            </scroll-view>
            <view class="order-confirm-footer">
                <view class="order-confirm-btn cancel" @tap="handleOrderConfirmCancel">我再想想</view>
                <view class="order-confirm-btn confirm" @tap="handleOrderConfirmOk">立即锁单</view>
            </view>
        </view>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad, onUnload , onHide} from '@dcloudio/uni-app'
import { productsDetail, getCanBuyProductNumByIdnumber } from "@/api/products.js"
import { createOrder, orderDetail, createCouponOrder, getCouponcancelOrder, cancelOrderByOid, getOrderConfirmPopup, checkIpLimit,payOrderByOid} from "@/api/order.js"
import { storeList, nearStore } from "@/api/store.js"
import { sysContent } from "@/api/set.js"

const formData = reactive({
    id: '', // 用户id
    pid: '',	// 产品id
    name: '',
    img: "",
    storeId: '',
    storeName: '',
    model: '',
    money: "",
    paymoney: '',
    otherinfo: "",
    showprice: 1,
    cId: '',
    show_popup: 0
})
const storeData = ref([])
const provinceList = ref([])
const storesList = ref([])
const range = ref([])
const noticeStatus = ref(false)
const submitStatus = ref(false)
const submitDisabled = ref(true)
const orderConfirmPopupVisible = ref(false)
const orderConfirmHtml = ref('')
const orderConfirmOid = ref('')
const preOrderPopupVisible = ref(false)
const preOrderPopupContent = ref('')
let preOrderPopupResolve = null
const versionData = reactive({})
const addData = ref([])
const deliverInfo = ref('')
const isPanicBuyOrder = ref(false) // 是否为秒杀订单
const orderSubmitted = ref(false) // 订单是否已提交
const selectedLeftStock = ref(null) // 当前选中颜色的 left_stock（可能为数字/字符串“无限制”）
const stockInfo = reactive({
    remaining: 0,
    total: 0
})
const pageEnterTime = ref(null) // 页面进入时间戳
let countdownTimer = null

// 倒计时数据 - 只保留分钟和秒
const countdownData = reactive({
    minutes: 15,
    seconds: 0
})

// 普通订单15分钟支付倒计时
const orderCountdown = reactive({
    minutes: 15,
    seconds: 0
})
let orderCountdownTimer = null
const orderExpired = ref(false)
const createdOid = ref('')

// 秒杀订单此页面倒计时
function startCountdownForPanicBuy() {
    pageEnterTime.value = Date.now()
    
    // 初始化倒计时显示
    updateCountdownDisplay()
    
    countdownTimer = setInterval(async () => {
        if (orderSubmitted.value) {
            clearInterval(countdownTimer)
            countdownTimer = null
            return
        }
        
        const elapsed = Date.now() - pageEnterTime.value
        const remaining = 15 * 60 * 1000 - elapsed // 剩余时间（毫秒）
        
        if (remaining <= 0) {
            // 倒计时结束
            clearInterval(countdownTimer)
            countdownTimer = null
            await handleCountdownEnd()
        } else {
            // 更新倒计时显示
            updateCountdownDisplay(remaining)
        }
    }, 1000)
}

// 更新倒计时显示 - 只计算分钟和秒
function updateCountdownDisplay(remaining = null) {
    if (remaining === null) {
        // 初始化时设置为15分钟
        remaining = 15 * 60 * 1000
    }
    
    // 只计算分钟和秒
    countdownData.minutes = Math.floor(remaining / (60 * 1000))
    countdownData.seconds = Math.floor((remaining % (60 * 1000)) / 1000)
}

// 倒计时结束处理
async function handleCountdownEnd() {
    try {
        await getCouponcancelOrder({
            userId: formData.id,
            goodId: formData.pid
        })
    } catch (err) {
        console.error("超时取消秒杀订单失败:", err)
    }
    
    uni.showToast({
        title: '超时未支付，订单已自动取消',
        icon: 'none'
    })
    
    setTimeout(() => {
        uni.redirectTo({
            url: '/pages/order/list'
        })
    }, 1500)
}

// 普通订单15分钟倒计时
function startOrderCountdown() {
    const startTime = Date.now()
    orderCountdown.minutes = 15
    orderCountdown.seconds = 0

    orderCountdownTimer = setInterval(async () => {
        if (orderSubmitted.value) {
            clearInterval(orderCountdownTimer)
            orderCountdownTimer = null
            return
        }

        const elapsed = Date.now() - startTime
        const remaining = 15 * 60 * 1000 - elapsed

        if (remaining <= 0) {
            clearInterval(orderCountdownTimer)
            orderCountdownTimer = null
            orderExpired.value = true
            submitDisabled.value = true

            // 如果订单已创建但未支付，调用取消接口恢复库存
            if (createdOid.value) {
                try {
                    await cancelOrderByOid({
                        id: formData.id,
                        oid: createdOid.value
                    })
                } catch (e) {
                    console.error('超时取消订单失败:', e)
                }
            }

            uni.showToast({
                title: '下单超时，订单已自动取消',
                icon: 'none'
            })
            setTimeout(() => {
                uni.reLaunch({
                    url: '/pages/products/list'
                })
            }, 1500)
        } else {
            orderCountdown.minutes = Math.floor(remaining / (60 * 1000))
            orderCountdown.seconds = Math.floor((remaining % (60 * 1000)) / 1000)
        }
    }, 1000)
}

// 获取购车向导内容
async function getSysContent() {
    try {
        let res = await sysContent({
            fieldid: isPanicBuyOrder.value ? 20 : 15
        })
        if (res.code == 200) {
            deliverInfo.value = res.data
        }
    } catch (error) {
        console.error(error);
    }
}

// 计算总价
function computePrice(colorInfo, detail) {
    let price = 0
    for (let i = 0; i < addData.value.length; i++) {
        price += Number(addData.value[i].addpay)
    }
    
    // 优先使用 price_info 中的价格，如果为空则使用 detail.price
    let basePrice = 0
    if (colorInfo && colorInfo.price) {
        basePrice = Number(colorInfo.price)
    } else if (detail && detail.price) {
        basePrice = Number(detail.price)
    }
    
    if (versionData.price) {
        return Number(versionData.price) + Number(price)
    } else {
        return basePrice + Number(price)
    }
}

onLoad((options) => {
    disablePageLeaveConfirm()
    // 检查登录状态
    const userInfo = uni.getStorageSync('userInfo')
    if (!userInfo) {
        uni.showModal({
            title: '提示',
            content: '请先登录后继续操作',
            confirmText: '去登录',
            success: (res) => {
                if (res.confirm) {
                    uni.navigateTo({
                        url: '/pages/login/index'
                    })
                } else {
                    uni.navigateBack()
                }
            }
        })
        return
    }
    
    // 检查是否为秒杀订单（券类型）
    const orderData = JSON.parse(options.data)
    
    // 通过 type 判断是否为券（type===4）
    if (orderData.type === 4 || orderData.isPanicBuy) {
        isPanicBuyOrder.value = true
        // 记录 cId（后端在抢券时就生成了占位订单号）
        formData.cId = orderData.cId || ''
        // 读取库存信息（从上一页传入）
        if (typeof orderData.remaining === 'number') stockInfo.remaining = orderData.remaining
        if (typeof orderData.total === 'number') stockInfo.total = orderData.total
        // 启用页面离开确认
        enablePageLeaveConfirm()
        // 启动倒计时
        startCountdownForPanicBuy()
    } else {
        // 普通订单启动15分钟下单倒计时
        startOrderCountdown()
    }

    // 获取商品信息
    getData(orderData.id, orderData.color)
    // 判断版本
    if ('versionData' in orderData) Object.assign(versionData, orderData.versionData)
    // 判断添加件
    if ('addData' in orderData) addData.value = orderData.addData

    // 在确认是否为秒杀订单后，再拉取购车向导内容
    getSysContent()
})

// 列改变
function columnchange(e) {
    if (!e.detail.column) {
        triggerStoreData(provinceList.value[e.detail.value])
    }
}

// 切换门店数据
function triggerStoreData(value) {
    storesList.value = storeData.value.filter(item => item.province == value).map(item => (item.name))
    range.value[1] = storesList.value
}

// 获取数据
async function getData(id, colorId) {
    
    let detailRes = await productsDetail({
        pid: id
    })
    let detail = detailRes.data
    let colorInfo = {}
    
    // 如果有颜色ID，则查找对应的颜色信息
    if (colorId && detail.price_info && detail.price_info.length > 0) {
        detail.price_info.forEach(item => {
            if (item.id == colorId) {
                colorInfo = item
            }
        });
    }
    
    let userInfo = uni.getStorageSync('userInfo')
    // 用户id
    formData.id = userInfo.id ? userInfo.id : ''
    // 购车门店id
    formData.storeId = ""
    formData.storeName = ""
    // 产品id
    formData.pid = detail.id ? detail.id : ''
    // 产品配置分类id
    formData.priceid = colorId ? Number(colorId) : ''
    // 当前选中颜色剩余库存（用于下单前校验）
    selectedLeftStock.value = (colorInfo && Object.keys(colorInfo).length > 0) ? (colorInfo.left_stock ?? null) : null
    // 商品名称
    formData.name = detail.name ? detail.name : ''
    // 商品总价
    formData.money = computePrice(colorInfo, detail)
    // 实际支付价格/定金
    formData.paymoney = detail.orderprice ? detail.orderprice : ''
    // 订单备注
    formData.otherinfo = ""
    // 用户姓名
    formData.nickname = userInfo.realname ? userInfo.realname : ''
    // 用户联系方式
    formData.phone = userInfo.phone ? userInfo.phone : ''
    // 用户身份证号
    formData.idnumber = userInfo.idnumber ? userInfo.idnumber : ''

    //是否展示价格
    formData.showprice = detail.showprice
    // 支付成功弹窗配置
    formData.show_popup = detail.show_popup || 0

    // 主图处理逻辑
    if (colorInfo && colorInfo.img && colorInfo.img.url) {
        // 有颜色信息且颜色有图片
        formData.img = uni.$api + '/' + colorInfo.img.url
        formData.model = colorInfo.name ? colorInfo.name : ''
    } else if (detail.img && detail.img.url) {
        // 没有颜色信息，使用产品默认图片
        formData.img = uni.$api + '/' + detail.img.url
        formData.model = ''
    } else if (isPanicBuyOrder.value && detail.info) {
        // 秒杀订单且没有常规图片，从info字段中提取图片
        const imgMatch = detail.info.match(/<img[^>]+src=["']([^"']+)["'][^>]*>/i)
        if (imgMatch && imgMatch[1]) {
            formData.img = imgMatch[1] // 直接使用完整的图片URL
            formData.model = ''
        } else {
            // 设置默认图片
            formData.img = ''
            formData.model = ''
        }
    } else {
        // 设置默认图片
        formData.img = ''
        formData.model = ''
    }
    
    // 获取门店列表 - 确保无论什么情况都会调用
    try {
        let storeRes = await storeList()
        if (storeRes.code !== 200) {
            uni.showToast({
                title: '获取门店列表失败',
                icon: 'none'
            })
            return
        }
        storeData.value = storeRes.data
        provinceList.value = [...new Set(storeData.value.map(item => (item.province)))]
        if (provinceList.value.length > 0) {
            triggerStoreData(provinceList.value[0])
            range.value = [provinceList.value, storesList.value]
        }
        
        // 如果是秒杀订单，则固定门店为“张雪机车旗舰店”，并跳过最近门店定位
        if (isPanicBuyOrder.value) {
            const fixedStore = storeData.value.find(item => item.name === '张雪机车旗舰店')
            if (fixedStore) {
                formData.storeId = fixedStore.id
                formData.storeName = fixedStore.name
            } else {
                // 找不到时至少固定显示名称，避免阻塞提交
                formData.storeId = ''
                formData.storeName = '张雪机车旗舰店'
            }
            return
        }
        
        // 获取最近门店
        const location = uni.getLocation({
            type: 'gcj02',
            success: async function (res) {
                try {
                    const storeRes = await nearStore({
                        lon: res.longitude,
                        lat: res.latitude
                    });
                    if (storeRes.code === 200 && storeRes.data.store) {
                        let store = storeRes.data.store
                        formData.storeId = store.id
                        formData.storeName = store.name
                    }
                } catch (error) {
                    console.error('获取最近门店失败:', error)
                }
            },
            fail: function (error) {
                console.error('获取位置失败:', error)
            }
        });
    } catch (error) {
        console.error('获取门店列表失败:', error)
        uni.showToast({
            title: '获取门店列表失败',
            icon: 'none'
        })
    }
    
}

// 提交
async function handleSubmit() {
    submitStatus.value = true
    submitDisabled.value = true
    //验证姓名
    if (formData.nickname == "") {
        uni.showToast({
            title: '请输入您的姓名',
            icon: 'none'
        })
        submitStatus.value = false
        submitDisabled.value = !noticeStatus.value
        return
    }
   
    // 验证手机号
    if (!formData.phone || !(/^1[3-9]\d{9}$/.test(formData.phone))) {
        uni.showToast({
            title: '请输入正确的手机号码',
            icon: 'none'
        })
        submitStatus.value = false
        submitDisabled.value = !noticeStatus.value
        return
    }
    // 验证门店（秒杀订单固定门店名，不强制要求 storeId）
    if (isPanicBuyOrder.value) {
        if (!formData.storeName) {
            formData.storeName = '张雪机车旗舰店'
        }
    } else {
        if (!formData.storeId || !formData.storeName) {
            uni.showToast({
                title: '请选择门店',
                icon: 'none',
            })
            submitStatus.value = false
            submitDisabled.value = !noticeStatus.value
            return
        }
    }
    // 验证身份证
    if (!formData.idnumber || !(/^[1-9]\d{5}(18|19|20)\d{2}((0[1-9])|(1[0-2]))(([0-2][1-9])|10|20|30|31)\d{3}[0-9Xx]$/.test(formData.idnumber))) {
        uni.showToast({
            title: '请输入正确的身份证号',
            icon: 'none'
        })
        submitStatus.value = false
        submitDisabled.value = !noticeStatus.value
        return
    } else {
        if (formData.idnumber) {
            let birthDate;
            if (formData.idnumber.length == 18) {
                const year = formData.idnumber.substring(6, 10)
                const month = formData.idnumber.substring(10, 12)
                const day = formData.idnumber.substring(12, 14)
                birthDate = new Date(year, month - 1, day)
            } else if (formData.idnumber.length == 15) {
                const year = '19' + formData.idnumber.substring(6, 8)
                const month = formData.idnumber.substring(8, 10)
                const day = formData.idnumber.substring(10, 12)
                birthDate = new Date(year, month - 1, day)
            }

            // 验证日期是否有效
            if (!birthDate || isNaN(birthDate.getTime())) {
                uni.showToast({
                    title: '请输入正确的身份证号',
                    icon: 'none'
                })
                submitStatus.value = false
                submitDisabled.value = !noticeStatus.value
                return
            }

            // 获取当前日期（不包含时间部分）
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            // 获取出生日期（不包含时间部分）
            const birthDateOnly = new Date(birthDate);
            birthDateOnly.setHours(0, 0, 0, 0);

            // 比较出生日期是否小于当前日\期
            if (birthDateOnly >= today) {
                uni.showToast({
                    title: '请输入正确的身份证号',
                    icon: 'none'
                })
                submitStatus.value = false
                submitDisabled.value = !noticeStatus.value
                return
            }
        }
    }

    // 颜色/库存校验：未选择颜色则禁止下单；left_stock="无限制"放行，否则<=0禁止下单
    if (!formData.priceid) {
        uni.showToast({
            title: '请选择颜色',
            icon: 'none'
        })
        submitStatus.value = false
        submitDisabled.value = !noticeStatus.value
        return
    }

    const leftStockStr = (selectedLeftStock.value ?? '').toString().trim()
    if (leftStockStr !== '无限制') {
        const leftStockNum = Number(leftStockStr)
        if (!Number.isFinite(leftStockNum)) {
            uni.showToast({
                title: '库存信息异常，请稍后重试',
                icon: 'none'
            })
            submitStatus.value = false
            submitDisabled.value = !noticeStatus.value
            return
        }
        if (leftStockNum <= 0) {
            uni.showToast({
                title: '库存不足，暂无法下单',
                icon: 'none'
            })
            submitStatus.value = false
            submitDisabled.value = !noticeStatus.value
            return
        }
    }

    let canbuyRes = await getCanBuyProductNumByIdnumber({
        idnumber: formData.idnumber,
        pid: formData.pid,
    });

    if (canbuyRes.code !== 200 || canbuyRes.data.can_buy === false) {
        const limitNum = canbuyRes.data?.limitnum || 0
        const hadBuyNum = canbuyRes.data?.had_buy_num || 0
        uni.showToast({
            title: `本产品限购${limitNum}辆，您已购买${hadBuyNum}辆，暂时无法购买`,
            icon: 'none',
            duration: 3000
        })
        submitStatus.value = false
        submitDisabled.value = !noticeStatus.value
        return
    }

    // IP限制检查（非秒杀订单）
    if (!isPanicBuyOrder.value) {
        try {
            let ipRes = await checkIpLimit({ id: formData.id })
            if (ipRes.code === 200 && ipRes.data && ipRes.data.frozen === true) {
                uni.showModal({
                    title: '温馨提示',
                    content: '由于您的操作过于频繁，您的IP已被冻结，请于24小时后再进行操作。',
                    showCancel: false,
                    confirmText: '确认'
                })
                submitStatus.value = false
                submitDisabled.value = !noticeStatus.value
                return
            }
        } catch (e) {
            console.error('IP限制检查失败:', e)
        }
    }

    // 下单确认弹窗（非秒杀订单）
    if (!isPanicBuyOrder.value) {
        try {
            let popupRes = await getOrderConfirmPopup({ pid: formData.pid })
            if (popupRes.code === 200 && popupRes.data) {
                // 去除HTML标签，将<br>/<p>等转为换行，保留纯文本
                let rawContent = popupRes.data.popup_content || ''
                let plainContent = rawContent
                    .replace(/<br\s*\/?>/gi, '\n')
                    .replace(/<\/p>/gi, '\n')
                    .replace(/<\/div>/gi, '\n')
                    .replace(/<\/li>/gi, '\n')
                    .replace(/<[^>]*>/g, '')
                    .replace(/&nbsp;/gi, ' ')
                    .replace(/&amp;/gi, '&')
                    .replace(/&lt;/gi, '<')
                    .replace(/&gt;/gi, '>')
                    .replace(/&quot;/gi, '"')
                    .replace(/\n{3,}/g, '\n\n')
                    .trim()
                const confirmed = await new Promise((resolve) => {
                    preOrderPopupContent.value = plainContent
                    preOrderPopupVisible.value = true
                    preOrderPopupResolve = (val) => {
                        preOrderPopupVisible.value = false
                        preOrderPopupResolve = null
                        resolve(val)
                    }
                })
                if (!confirmed) {
                    submitStatus.value = false
                    submitDisabled.value = !noticeStatus.value
                    return
                }
            }
        } catch (e) {
            console.error('获取弹窗信息失败:', e)
        }
    }
    const userInfo =await uni.getStorageSync('userInfo')
    let obj = {
        id: formData.id,
        storeid: formData.storeId,
        pid: formData.pid,
        priceid: formData.priceid,
        name: formData.name,
        money: formData.money,
        paymoney: formData.paymoney > 0 ? formData.paymoney : formData.money,
        otherinfo: formData.otherinfo,
        nickname: formData.nickname,
        phone: formData.phone,
        idnumber: formData.idnumber,
        vid: versionData?.id ? versionData.id : '',
        addids: addData.value.length ? addData.value.map(item => (item.id)).join(',') : '',
    }
    // 提交订单
    let res
    if (isPanicBuyOrder.value) {
        const couponPayload = {
            userId: formData.id,
            goodId: formData.pid,
            userName: formData.nickname,
            storeName: formData.storeName,
            phone: formData.phone,
            idnumber: formData.idnumber,
            // payMoney: formData.paymoney > 0 ? formData.paymoney : formData.money,
            payMoney: formData.paymoney,
            cId: formData.cId
        }
        res = await createCouponOrder(couponPayload)
        disablePageLeaveConfirm()
    } else {
        res = await createOrder(obj)
    }
    // 提交结果
    if (res.code === 200) {
        // 记录订单ID，用于超时自动取消
        createdOid.value = res.data.oid
        // 标记订单已提交，禁用页面离开确认
        orderSubmitted.value = true
        if (isPanicBuyOrder.value) {
            disablePageLeaveConfirm()
        }
        

        let payOrderObj = {
            id: userInfo.id,
            oid: res.data.oid,
        };
        
    
        let payOrderRes = await payOrderByOid(payOrderObj);

        if (payOrderRes.code === 200) {
            let payInfo = JSON.parse(payOrderRes.data.prepay.orderinfo)
            // 唤起支付
            uni.requestPayment({
                provide: 'wxpay',
                orderInfo: { ...payInfo },
                timeStamp: payInfo.timeStamp,
                nonceStr: payInfo.nonceStr,
                package: payInfo.package,
                signType: payInfo.signType,
                paySign: payInfo.paySign,
                success: async (payRes) => {
                    // 等待后端回调更新订单状态（最多等12秒）
                    const oid = res.data.oid
                    for (let i = 0; i < 6; i++) {
                        await new Promise(resolve => setTimeout(resolve, 2000))
                        try {
                            let detailRes = await orderDetail({ oid: oid })
                            if (detailRes.code === 200 && detailRes.data && detailRes.data.status != 1) break
                        } catch (e) { }
                    }
                    // 支付成功弹窗
                    if (formData.show_popup == 1) {
                        // 获取该商品当前最大lock_sort + 1作为预计排序
                        let sortText = '1+'
                        try {
                            let sortRes = await getOrderConfirmPopup({ pid: formData.pid })
                            if (sortRes.code === 200 && sortRes.data && sortRes.data.expected_sort) {
                                sortText = sortRes.data.expected_sort + '+'
                            }
                        } catch (e) { }
                        const line1 = `尊敬的顾客您好，根据订单顺序，当前锁车预计排序为：${sortText}；如不及时锁单，排序会变化，建议立即锁定。实际交付以锁单顺序排序为准。`
                        const line2 = `订单支付24小时后车辆自动锁定，您也可以选择提前锁定，锁定后将安排车辆生产，定金不退，请您在24小时内完成确认！！！`
                        orderConfirmHtml.value = `<div style="font-size:14px;line-height:1.6;color:#333;word-wrap:break-word;word-break:break-all;"><p style="margin:0 0 10px 0;">${line1}</p><p style="margin:0;font-weight:bold;color:#e53935;">${line2}</p></div>`
                        orderConfirmOid.value = oid
                        orderConfirmPopupVisible.value = true
                    } else {
                        uni.reLaunch({
                            url: `/pages/order/list`
                        })
                    }
                },
                fail(payErr) {
                    // 用户取消支付，恢复按钮可点击
                    submitStatus.value = false
                    submitDisabled.value = !noticeStatus.value
                    uni.showToast({
                        title: '支付已取消',
                        icon: 'none'
                    })
                    setTimeout(() => {
                        uni.redirectTo({
                            url: '/pages/order/list'
                        })
                    }, 0)

                },
                complete() {
                    // 如果订单确认弹窗正在显示，保持按钮禁用，防止重复提交
                    if (orderConfirmPopupVisible.value) return
                }
            })
        } else {
            submitStatus.value = false
            submitDisabled.value = !noticeStatus.value
            uni.showToast({
                title: res.msg || '提交失败',
                icon: 'none'
            })
            return
        }

    } else {
        submitStatus.value = false
        submitDisabled.value = !noticeStatus.value
        uni.showToast({
            title: res.msg || '提交失败',
            icon: 'none'
        })
        return
    }
}

// 门店改变
// 订单确认弹窗：确认锁单，跳转到订单详情页
function handleOrderConfirmOk() {
    orderConfirmPopupVisible.value = false
    uni.redirectTo({
        url: `/pages/order/detail?id=${orderConfirmOid.value}`
    })
}

// 订单确认弹窗：取消
function handleOrderConfirmCancel() {
    orderConfirmPopupVisible.value = false
    uni.reLaunch({
        url: `/pages/order/list`
    })
}

function handleStoreChange(e) {
    if (isPanicBuyOrder.value) return
    formData.storeName = storesList.value[e.detail.value[1]]
    const matchedStore = storeData.value.filter(item => item.name == formData.storeName)[0]
    if (matchedStore) {
        formData.storeId = matchedStore.id
    }
}

// 购车须知
function handleAgreementChange(e) {
    noticeStatus.value = e.detail.value.includes('noticeStatus')
    submitDisabled.value = !noticeStatus.value
}

// 显示购车须知
function showNotice() {
    uni.navigateTo({
        url: `/pages/products/notice?pid=${formData.pid}`
    })
}

// 启用页面离开确认
function enablePageLeaveConfirm() {
    if (!isPanicBuyOrder.value) return; // 保险：普通订单不启用
    // #ifdef MP-WEIXIN
    wx.enableAlertBeforeUnload({
        message: '退出后，本次秒杀的优惠券将失效。'
    })
    // #endif
}

// 禁用页面离开确认
function disablePageLeaveConfirm() {
    // #ifdef MP-WEIXIN
    wx.disableAlertBeforeUnload({
        success: () => {},
        fail: () => {},
        complete: () => {}
    })
    // #endif
}

// 页面卸载时清理
onUnload(async () => {
    if (countdownTimer) {
        clearInterval(countdownTimer)
        countdownTimer = null
    }
    if (orderCountdownTimer) {
        clearInterval(orderCountdownTimer)
        orderCountdownTimer = null
    }
    if (isPanicBuyOrder.value && !orderSubmitted.value) {
        disablePageLeaveConfirm()
        // 秒杀订单未提交时，离开页面自动取消
        try {
            await getCouponcancelOrder({
                userId: formData.id,
                goodId: formData.pid
            })
        } catch (error) {
            console.error("取消秒杀订单失败:", error)
        }
    }
})
</script>

<style lang="less">
.container {
    padding-bottom: 120rpx;
    
    .section {
        padding: 30rpx;
        background-color: #ffffff;
        display: flex;
        align-items: center;

        .image {
            width: 200rpx;
            height: 200rpx;
            margin-right: 20rpx;
        }

        .info {
            flex: 1;

            .name {
                font-size: 32rpx;
                font-weight: bold;
                margin-bottom: 10rpx;
            }

            .price {
                color: #ff4d4f;
                font-size: 36rpx;
                font-weight: bold;
            }
            .stock {
                margin-top: 10rpx;
                font-size: 26rpx;
                color: #666;
            }
        }
    }

    .card {
        margin: 20rpx;
        padding: 20rpx;
        background-color: #ffffff;
        border-radius: 12rpx;

        .title {
            font-size: 28rpx;
            font-weight: bold;
            margin-bottom: 20rpx;
        }

        .info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10rpx;

            .label {
                font-size: 28rpx;
            }

            .amount {
                color: #ff4d4f;
                font-size: 32rpx;
                font-weight: bold;
            }
        }

        .tip {
            font-size: 24rpx;
            color: #999;
        }

        .form-item {
            margin-bottom: 30rpx;

            .label {
                display: block;
                font-size: 28rpx;
                color: #333;
                margin-bottom: 10rpx;
            }

            .required::before {
                content: '*';
                color: #ff4d4f;
                margin-right: 4rpx;
            }

            .input {
                width: calc(100% - 20rpx);
                height: 80rpx;
                background-color: #f8f8f8;
                border-radius: 8rpx;
                padding-left: 20rpx;
                font-size: 28rpx;
            }

            .picker {
                width: 100%;
                height: 80rpx;
                background-color: #f8f8f8;
                border-radius: 8rpx;

                .picker-value {
                    height: 80rpx;
                    line-height: 80rpx;
                    padding: 0 20rpx;
                    font-size: 28rpx;
                }
            }
        }
    }

    .deliver {
        padding: 0 20rpx;
        margin: 0 20rpx;
        font-size: 28rpx;

        .info {}
    }

    .popup {
        width: 100%;

        .noticePopup {
            background-color: #fff;
            width: 80%;
            margin: 0 auto;
            padding: 20rpx;

            .scroll {
                max-height: 80vh;

                .content {}
            }

            .btnList {
                margin-top: 20rpx;
                display: flex;

                .btnItem {}

                .cancel {}

                .confirm {}
            }
        }
    }

    .extraInfo {
        padding: 20rpx;
        margin: 20rpx;

        .extraInfoItem {
            display: flex;
            margin: 10rpx;

            .label {
                font-weight: 700;
                margin-right: 20rpx;
            }

            .value {}
        }
    }

    .submit-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background-color: #ffffff;
        box-shadow: 0 -2rpx 10rpx rgba(0, 0, 0, 0.05);
        z-index: 2;

        .submit-countdown {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff7f7;
            border-bottom: 1rpx solid #ffd6d6;
            padding: 12rpx 0;
            font-size: 26rpx;
            color: #d4380d;

            .countdown-text {
                margin-right: 6rpx;
                color: #595959;
            }
        }

        .submit-row {
            display: flex;
            align-items: center;
            height: 100rpx;
            padding: 0 30rpx;
        }

        .price-info {
            flex: 1;

            .deposit-text {
                font-size: 28rpx;
                color: #666;
            }

            .deposit-value {
                font-size: 36rpx;
                color: #ff4d4f;
                font-weight: bold;
            }
        }

        .submit-btn {
            width: 240rpx;
            height: 80rpx;
            line-height: 80rpx;
            background-color: #5881bc;
            color: #ffffff;
            font-size: 28rpx;
            border-radius: 40rpx;
        }

        .submit-btn[disabled] {
            opacity: 0.6;
        }
    }
}

.notice-section {
    padding: 30rpx;
}

.agreement {
    display: flex;
    align-items: center;
}

.agreement-text {
    font-size: 26rpx;
    color: #666;
    margin-left: 10rpx;
}

.agreement-link {
    font-size: 26rpx;
    color: #5881bc;
}

.order-confirm-mask {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.6);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
}

.order-confirm-popup {
    width: 650rpx;
    max-height: 80vh;
    background: #fff;
    border-radius: 20rpx;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.order-confirm-title {
    text-align: center;
    font-size: 34rpx;
    font-weight: bold;
    padding: 30rpx 0 20rpx;
    border-bottom: 1rpx solid #eee;
}

.order-confirm-body {
    padding: 30rpx;
    max-height: 55vh;
    box-sizing: border-box;
    overflow-x: hidden;
}

.order-confirm-body rich-text {
    display: block;
    width: 100%;
}

.order-confirm-footer {
    display: flex;
    border-top: 1rpx solid #eee;
}

.order-confirm-btn {
    flex: 1;
    text-align: center;
    padding: 28rpx 0;
    font-size: 30rpx;
}

.order-confirm-btn.cancel {
    color: #999;
    border-right: 1rpx solid #eee;
}

.order-confirm-btn.confirm {
    color: #e64340;
    font-weight: bold;
}

.pre-order-popup {
    width: 650rpx;
    max-height: 80vh;
    background: #fff;
    border-radius: 20rpx;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.pre-order-title {
    text-align: center;
    font-size: 34rpx;
    font-weight: bold;
    padding: 30rpx 0 20rpx;
    border-bottom: 1rpx solid #eee;
}

.pre-order-body {
    padding: 30rpx;
    max-height: 55vh;
    box-sizing: border-box;
    overflow-x: hidden;
}

.pre-order-content {
    font-size: 28rpx;
    line-height: 1.8;
    color: #333;
    text-align: left;
    white-space: pre-wrap;
    word-wrap: break-word;
}
</style>
