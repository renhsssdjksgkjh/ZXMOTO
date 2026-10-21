<template>
    <view class="content">
        <view class="tabList">
            <view :class="item.id == current ? 'tabItem current' : 'tabItem'" v-for="item in tabList" :key="item.id"
                @tap.stop="triggerTab(item)">
                <text>{{ item.name }}</text>
            </view>
        </view>
        <scroll-view scroll-y class="orderList" @scrolltolower="loadMore" refresher-enabled
            :refresher-triggered="refreshStatus" @refresherrefresh="refresh">
            <view class="orderItem" v-for="item in orderData" :key="item.id">
                <view class="order-top">
                    <view class="orderId"> 订单编号：{{ item.orderno }} </view>

                    <!-- 秒杀订单待支付倒计时 -->
                    <view v-if="item.orderCode && item.status == 0" class="lockOrder">
                        <text>秒杀倒计时: </text>
                        <uni-countdown v-if="item.status == 0" :color="'red'" :day="item.seckillDays"
                            :hour="item.seckillHours" :minute="item.seckillMinutes" :second="item.seckillSeconds"
                            @timeup="seckillCountDownEnd(item)">
                        </uni-countdown>
                    </view>


                    <!-- 待支付订单15分钟支付倒计时 -->
                    <view class="lockOrder" v-if="item.status == 1 && !item.orderCode && item.payCountdown > 0">
                        <text> 支付倒计时: </text>
                        <uni-countdown :color="'red'" :minute="item.payMinutes" :second="item.paySeconds"
                            :show-day="false" :show-hour="false" @timeup="payCountDownEnd(item)">
                        </uni-countdown>
                    </view>
                    <view class="lockOrder" v-if="item.status == 1 && !item.orderCode && item.payCountdown <= 0">
                        <text style="color: red"> 已超时，等待取消 </text>
                    </view>

                    <view class="lockOrder"
                        v-if="(item.status == 2 && !item.orderCode) || (item.status == 3 && !item.orderCode)">
                        <text> 自动锁单倒计时: </text>
                        <uni-countdown v-if="item.status == 2" :color="'red'" :day="item.days" :hour="item.hours"
                            :minute="item.minutes" :second="item.seconds" @timeup="countDownEnd(item)"></uni-countdown>
                        <text v-if="item.status == 3">已锁单</text>
                    </view>
                </view>
                <view class="orderItem-main">
                    <view class="order-image">
                        <image class="productImage" :src="getOrderImage(item)" mode=""></image>
                    </view>
                    <view class="order-data">
                        <view class="dataItem" style="font-weight: 700">
                            {{ item.model || "" }}{{ item.name }}
                        </view>
                        <view class="dataItem"> 门店：{{ item.store_name }} </view>
                        <view class="dataItem"> 下单时间：{{ item.createtime }} </view>
                        <view class="dataItem" v-if="!item.orderCode">
                            定金：<text style="color: red">￥{{ Number(item.paymoney).toFixed(2) }}</text>
                        </view>
                        <view class="dataItem">
                            总价：
                            <text v-if="item.showprice == 1" style="color: red">￥{{ Number(item.money).toFixed(2)
                                }}</text>
                            <text v-else>待定</text>
                        </view>
                    </view>
                </view>
                <view>
                    <!-- 针对秒杀订单 -->
                    <view class="tips" v-if="item.orderCode">
                        <button class="tipsItem editor" @tap.stop="detail_coupon(item.id)">详情</button>
                        <!-- 秒杀订单的支付按钮 -->
                        <button class="tipsItem pay" :loading="!!payLoading[item.id]" :disabled="!!payLoading[item.id]"
                            v-if="item.status === 0" @tap.stop="topay_coupon(item)">
                            去支付
                        </button>

                        <!-- 秒杀订单的取消订单按钮，状态为已支付，取消请求 -->
                        <button class="tipsItem cancel" :loading="!!cancelOrderLoading[item.id]"
                            :disabled="!!cancelOrderLoading[item.id]" v-if="item.status == 0"
                            @tap.stop="cancelOrder_coupon(item)">取消订单</button>
                    </view>

                    <!-- 普通订单状态 -->
                    <view class="tips" v-else>
                        <!-- 详情 -->
                        <button class="tipsItem editor" @tap.stop="detail(item.id)"
                            v-if="item.status === 2">进入锁车</button>
                        <button class="tipsItem editor" @tap.stop="detaillock(item.id)"
                            v-if="item.status === 3">详情</button>
                        <button class="tipsItem editor" @tap.stop="detailfinish(item.id)"
                            v-if="item.status === 4">交付详情</button>
                        <button class="tipsItem editor" @tap.stop="detail1(item.id)"
                            v-if="item.status !== 2 && item.status !== 3 && item.status !== 4">详情</button>
                        <!-- 交期查看：已锁车且产品弹窗开启 -->
                        <button class="tipsItem delivery" v-if="item.status == 3 && item.show_popup == 1"
                            @tap.stop="showDeliveryInfo(item)">交期查看</button>
                        <!-- 修改 -->
                        <button class="tipsItem" @tap.stop="edit(item.id)" v-if="item.status == 2">修改订单</button>
                        <!-- 退款 状态为2，已付款 -->
                        <button class="tipsItem repay" :loading="refundStatus" :disabled="refundStatus"
                            v-if="item.status === 2" @tap.stop="pay(item)">退款</button>
                        <!-- 支付 状态为1，待支付，倒计时未结束 -->
                        <button class="tipsItem pay" :loading="!!payLoading[item.id]" :disabled="!!payLoading[item.id]"
                            v-if="item.status === 1 && item.payCountdown > 0" @tap.stop="topay(item)">去支付</button>
                        <!-- 取消订单 状态为1，待支付 -->
                        <button class="tipsItem cancel" :loading="!!cancelOrderLoading[item.id]"
                            :disabled="!!cancelOrderLoading[item.id]" v-if="item.status == 1"
                            @tap.stop="cancelOrder(item)">取消订单</button>
                        <!-- 取消退款 状态为6，取消申请退款 -->
                        <!-- cancelRepay功能暂未实现，后端无对应接口 -->
                        <!-- <text class="tipsItem cancelRepay" v-if="item.status == 6" @tap.stop="cancelRepay(item)">取消退款</text> -->
                    </view>
                </view>
                <view class="order-status">
                    <!-- 秒杀订单状态 -->
                    <view v-if="item.orderCode">
                        <view class="status" v-if="item.status == 0">待支付</view>
                        <view class="status" v-if="item.status == 1">待审核</view>
                        <view class="status" v-if="item.status == 2">已取消</view>
                        <view class="status" v-if="item.status == 3">未使用</view>
                        <view class="status" v-if="item.status == 4">已使用</view>
                        <view class="status" v-if="item.status == 5">退款</view>
                        <view class="status" v-if="item.status == 6">已退款</view>
                    </view>

                    <!-- 普通订单状态 -->
                    <view v-else>
                        <text v-if="item.status == 1">待支付</text>
                        <text v-if="item.status == 2">已支付</text>
                        <text v-if="item.status == 3">已锁定</text>
                        <text v-if="item.status == 4">已完成</text>
                        <text v-if="item.status == 5">订单关闭</text>
                        <text v-if="item.status == 6">申请退款中</text>
                        <text v-if="item.status == 7">退款审核通过</text>
                        <text v-if="item.status == 8">退款拒绝</text>
                        <text v-if="item.status == 9">退款成功</text>
                    </view>
                </view>
            </view>
            <view class="noData" v-if="!orderData.length">
                <image class="noDataImage" src="/static/iconfont/空订单.svg" mode=""></image>
            </view>
            <uni-load-more v-if="orderData.length && !refreshStatus" :status="loadStatus"></uni-load-more>
        </scroll-view>

        <!-- 交期查看自定义弹窗（支持富文本红色字体） -->
        <view class="delivery-mask" v-if="deliveryPopupVisible" @tap="deliveryPopupVisible = false">
            <view class="delivery-popup" @tap.stop>
                <view class="delivery-title">预计交期</view>
                <scroll-view scroll-y class="delivery-body">
                    <rich-text :nodes="deliveryPopupContent"></rich-text>
                </scroll-view>
                <view class="delivery-btn" @tap="deliveryPopupVisible = false">确认</view>
            </view>
        </view>
    </view>
</template>

<script setup>
import { ref, reactive } from "vue";
import { onShow } from "@dcloudio/uni-app";
import {
    orderList,
    orderDetail,
    refundMoney,
    payOrderByOid,
    cancelOrderByOid,
    payCouponOrderByOid,
    getCouponcancelOrder,
    getDeliveryPopupInfo,
    confirmOrder
} from "@/api/order.js";

const current = ref(0);
const tabList = ref([
    {
        id: 0,
        name: "全部",
    },
    {
        id: 1,
        name: "待支付",
    },
    {
        id: 2,
        name: "已支付",
    },
    {
        id: 3,
        name: "已锁车",
    },
    {
        id: 4,
        name: "已完成",
    },
]);
const userInfo = reactive(uni.getStorageSync("userInfo"));
const orderData = ref([]);
const loadStatus = ref("nomore");
const refreshStatus = ref(false);
const deliveryPopupVisible = ref(false);
const deliveryPopupContent = ref('');
const payLoading = reactive({});
const refundStatus = ref(false);
const cancelOrderLoading = reactive({});

// 倒计时
function countDown(item) {
    // 如果是秒杀订单，直接返回，不进行倒计时
    if (item.orderCode) return;  // 秒杀订单跳过倒计时
    // 下单时间的时间戳
    let timestampStart = new Date(item.createtime.replaceAll("-", "/")).getTime();

    // 24小时的时间戳
    let timestampEnd = 1 * 24 * 60 * 60 * 1000;

    // 当前时间的时间戳
    let timestampCurrent = new Date().getTime();

    // 判断锁单时间是否超过当前时间
    let isDate = timestampStart + timestampEnd - timestampCurrent > 0;

    if (isDate) {
        // 时间差
        let dateDiff = timestampStart + timestampEnd - timestampCurrent;
        // 天
        let days = Math.floor(dateDiff / (24 * 60 * 60 * 1000));
        if (days > 0) {
            dateDiff = dateDiff - days * 24 * 60 * 60 * 1000;
            item.days = days;
        }
        // 时
        let hours = Math.floor(dateDiff / (60 * 60 * 1000));
        if (hours > 0) {
            dateDiff = dateDiff - hours * 60 * 60 * 1000;
            item.hours = hours;
        }

        // 分
        let minutes = Math.floor(dateDiff / (60 * 1000));
        if (minutes > 0) {
            dateDiff = dateDiff - minutes * 60 * 1000;
            item.minutes = minutes;
        }

        // 秒
        let seconds = Math.floor(dateDiff / 1000);
        if (seconds > 0) {
            dateDiff = dateDiff - seconds * 1000;
            item.seconds = seconds;
        }
    }
}

// 倒计时结束
function countDownEnd(item) {
    if (item.status == 2 && !item.orderCode) {
        item.status = 3;
    }
}

// 待支付订单支付倒计时结束，自动取消订单
async function payCountDownEnd(item) {
    item.payCountdown = 0
    item.payMinutes = 0
    item.paySeconds = 0
    try {

        // await cancelOrderByOid({
        //     id: userInfo.id,
        //     oid: item.id
        // })

        uni.showToast({ title: '订单已超时', icon: 'none' })
    } catch (e) {
        console.error('超时自动取消失败:', e)
    }
    getData()
}

// 秒杀订单倒计时
function seckillCountDown(item) {
    // 秒杀订单的支付过期时间，假设秒杀订单支付限制为15分钟
    const seckillLimit = 15 * 60 * 1000; // 15分钟的毫秒数

    let timestampStart = new Date(item.createtime.replaceAll("-", "/")).getTime(); // 下单时间戳
    let timestampEnd = timestampStart + seckillLimit; // 秒杀过期时间戳

    let timestampCurrent = new Date().getTime(); // 当前时间戳

    // 判断秒杀时间是否已过
    let isSeckillActive = timestampEnd - timestampCurrent > 0;

    if (isSeckillActive) {
        let timeRemaining = timestampEnd - timestampCurrent; // 剩余时间

        // 计算剩余的天、时、分、秒
        item.seckillDays = Math.floor(timeRemaining / (24 * 60 * 60 * 1000));
        item.seckillHours = Math.floor((timeRemaining % (24 * 60 * 60 * 1000)) / (60 * 60 * 1000));
        item.seckillMinutes = Math.floor((timeRemaining % (60 * 60 * 1000)) / (60 * 1000));
        item.seckillSeconds = Math.floor((timeRemaining % (60 * 1000)) / 1000);
    }
}


// 秒杀倒计时结束时的处理
async function seckillCountDownEnd(item) {
    // 处理倒计时结束的逻辑

    try {
        // 自动调用取消订单接口
        let obj = {
            userId: userInfo.id,
            goodId: item.goodId,
        };

        let res = await getCouponcancelOrder(obj);

        if (res.code === 200) {
            item.status = 2; // 设置为已取消
            uni.showToast({
                title: "订单已自动取消",
                icon: "none",
                duration: 2000
            });
            // 刷新订单列表
            refresh();
        } else {
            // console.log("秒杀订单自动取消失败:", res.message);
            item.status = 2; // 即使接口失败也设置为已取消状态
        }
    } catch (error) {
        // console.error("秒杀订单自动取消出错:", error);
        item.status = 2; // 出错时也设置为已取消状态
    }
}

// 从GoodInfo字段提取图片URL的函数
function extractImageFromGoodInfo(goodInfo) {

    if (!goodInfo) return null;

    // 使用正则表达式匹配img标签中的src属性
    const imgRegex = /<img[^>]+src=["']([^"']+)["'][^>]*>/i;
    const match = goodInfo.match(imgRegex);

    if (match && match[1]) {
        return match[1];
    }

    return null;
}

// 获取订单图片的函数
function getOrderImage(item) {
    // 如果是秒杀订单，从GoodInfo字段提取图片
    if (item.orderCode) {
        const extractedImage = extractImageFromGoodInfo(item.goodInfo);
        return extractedImage;
    }

    // 普通订单继续使用item.url字段
    return item.url;
}

// 交期查看弹窗
async function showDeliveryInfo(item) {
    const goodsName = (item.model || '') + (item.name || '')
    try {
        let res = await getDeliveryPopupInfo({
            id: userInfo.id,
            pid: item.pid,
            oid: item.id
        })
        if (res.code === 200 && res.data) {
            const data = res.data
            if (data.lock_sort && data.expected_delivery_date_text) {
                const dateParts = data.expected_delivery_date_text.split('-')
                const dateStr = `${dateParts[0]}年${parseInt(dateParts[1])}月${parseInt(dateParts[2])}日`
                const name = data.product_name || goodsName
                deliveryPopupContent.value = `<div style="font-size:14px;line-height:1.8;color:#333;word-wrap:break-word;word-break:break-word;overflow-wrap:break-word;">尊敬的顾客您好，您订购的【${name}】车辆当前排序为第${data.lock_sort}台，预计发货时间为${dateStr}前。<br/><span style="color:red;font-weight:bold;">车辆到店，收到门店交车通知后请于7个工作日内到店提车，如未提车的，车辆将顺延交付给下一个客户，定金不退。</span><br/>如遇生产、物料、物流等因素影响，发货时间可能相应调整，实际以最终发货为准，感谢您的理解与支持！本说明最终解释权归重庆张雪机车销售有限公司所有。</div>`
                deliveryPopupVisible.value = true
            } else if (data.lock_sort && data.expected_delivery_date) {
                const dateParts = data.expected_delivery_date.split('-')
                const dateStr = `${dateParts[0]}年${parseInt(dateParts[1])}月${parseInt(dateParts[2])}日`
                const name = data.product_name || goodsName
                deliveryPopupContent.value = `<div style="font-size:14px;line-height:1.8;color:#333;word-wrap:break-word;word-break:break-word;overflow-wrap:break-word;">尊敬的顾客您好，您订购的【${name}】车辆当前排序为第${data.lock_sort}台，预计发货时间为${dateStr}前。<br/><span style="color:red;font-weight:bold;">车辆到店，收到门店交车通知后请于7个工作日内到店提车，如未提车的，车辆将顺延交付给下一个客户，定金不退。</span><br/>如遇生产、物料、物流等因素影响，发货时间可能相应调整，实际以最终发货为准，感谢您的理解与支持！本说明最终解释权归重庆张雪机车销售有限公司所有。</div>`
                deliveryPopupVisible.value = true
            }
            else {
                deliveryPopupContent.value = `<div style="font-size:14px;line-height:1.8;color:#333;word-wrap:break-word;word-break:break-word;overflow-wrap:break-word;">尊敬的顾客您好，您订购的【${data.product_name || goodsName}】车辆目前正在加急排产中，请您耐心等候，感谢您的信任与理解！</div>`
                deliveryPopupVisible.value = true
            }
        } else {
            deliveryPopupContent.value = `<div style="font-size:14px;line-height:1.8;color:#333;word-wrap:break-word;word-break:break-word;overflow-wrap:break-word;">尊敬的顾客您好，您订购的【${goodsName}】车辆目前正在加急排产中，请您耐心等候，感谢您的信任与理解！</div>`
            deliveryPopupVisible.value = true
        }
    } catch (error) {
        deliveryPopupContent.value = `<div style="font-size:14px;line-height:1.8;color:#333;word-wrap:break-word;word-break:break-word;overflow-wrap:break-word;">尊敬的顾客您好，您订购的【${goodsName}】车辆目前正在加急排产中，请您耐心等候，感谢您的信任与理解！</div>`
        deliveryPopupVisible.value = true
    }
}

// 取消订单,状态=1 时
async function cancelOrder(value) {
    cancelOrderLoading[value.id] = true;
    uni.showToast({
        title: "正在为您取消订单...",
        icon: "none",
    });
    let oid = value.id;
    let uid = userInfo.id;
    //创建预支付订单，进行支付
    let obj = {
        id: uid,
        oid: oid,
    };
    let res = await cancelOrderByOid(obj);
    cancelOrderLoading[value.id] = false;
    if (res.code === 200) {
        uni.showToast({
            title: "取消成功",
            icon: "success",
        });
        refresh();
    } else {
        uni.showToast({
            title: "取消失败，请稍后重试！",
            icon: "none",
        });
        return;
    }
}

// 秒杀订单 取消按钮
async function cancelOrder_coupon(value) {
    cancelOrderLoading[value.id] = true;
    uni.showToast({
        title: "正在为您取消订单...",
        icon: "none",
    });

    let obj = {
        userId: userInfo.id,
        goodId: value.goodId,
    };
    let res = await getCouponcancelOrder(obj);
    cancelOrderLoading[value.id] = false;
    if (res.code === 200) {
        uni.showToast({
            title: "取消成功",
            icon: "success",
        });
        refresh();
    } else {
        uni.showToast({
            title: "取消失败，请稍后重试！",
            icon: "none",
        });
        return;
    }
}

//普通订单 待支付订单继续支付
async function topay(value) {
    const oid = value.id;
    payLoading[oid] = true;
    let uid = userInfo.id;
    //创建预支付订单，进行支付
    let obj = {
        id: uid,
        oid: oid,
    };
    let res = await payOrderByOid(obj);
    if (res.code === 200) {
        let payInfo = JSON.parse(res.data.prepay.orderinfo);

        // 唤起支付
        uni.requestPayment({
            provide: "wxpay",
            orderInfo: { ...payInfo },
            timeStamp: payInfo.timeStamp,
            nonceStr: payInfo.nonceStr,
            package: payInfo.package,
            signType: payInfo.signType,
            paySign: payInfo.paySign,
            success: async (payRes) => {
                uni.showToast({
                    title: "支付成功！",
                });
                // 轮询等待后端回调更新订单状态
                await pollOrderStatus(obj.oid, obj.id);
                refresh();
            },
            fail(payErr) { },
            complete() {
                payLoading[oid] = false;
            },
        });
    } else {
        payLoading[oid] = false;
        uni.showToast({
            title: "提交失败",
            icon: "none",
        });
        return;
    }
}

// 秒杀订单 待支付订单继续支付
async function topay_coupon(value) {
    const oid = value.id;
    payLoading[oid] = true;
    let uid = userInfo.id;
    //创建预支付订单，进行支付
    let obj = {
        id: uid,
        oid: oid,
    };
    let res = await payCouponOrderByOid(obj);
    if (res.code === 200) {
        let payInfo = JSON.parse(res.data.prepay.orderinfo);
        // 唤起支付
        uni.requestPayment({
            provide: "wxpay",
            orderInfo: { ...payInfo },
            timeStamp: payInfo.timeStamp,
            nonceStr: payInfo.nonceStr,
            package: payInfo.package,
            signType: payInfo.signType,
            paySign: payInfo.paySign,
            success: async (payRes) => {
                uni.showToast({
                    title: "支付成功！",
                });
                // 轮询等待后端回调更新订单状态
                await pollOrderStatus(obj.oid, obj.id);
                refresh();
            },
            fail(payErr) { },
            complete() {
                payLoading[oid] = false;
            },
        });
    } else {
        payLoading[oid] = false;
        uni.showToast({
            title: "提交失败",
            icon: "none",
        });
        return;
    }
}

// 退款
function pay(value) {
    refundStatus.value = true;
    uni.showModal({
        title: "发起退款",
        content: "您确定要发起退款吗？",
        confirmText: "退款",
        success: async (res) => {
            if (res.confirm) {
                let res2 = await refundMoney({
                    id: userInfo.id,
                    oid: value.id,
                });
                refundStatus.value = false;
                refresh();
            } else if (res.cancel) {
                refundStatus.value = false;
            }
        },
        complete: () => { },
    });
}


// async function refund_coupon(value) {
//     refundStatus.value = true;
//     uni.showModal({
//         title: "发起退款",
//         content: "您确定要发起退款吗？",
//         confirmText: "退款",
//     });
//     if (res.confirm) {
//         let res2 = await refundMoney({
//             id: userInfo.id,
//             oid: value.id,
//         });
//         refundStatus.value = false;
//         refresh();
//     }
// }

// 切换tab
function triggerTab(value) {
    current.value = value.id;
    getData();
}

// 加载数据
function loadMore() {
    // loadStatus.value = "loading"
}

// 支付成功后轮询订单状态，等待后端回调更新
async function pollOrderStatus(oid, uid) {
    const maxRetries = 6;
    const interval = 2000; // 每2秒查一次
    for (let i = 0; i < maxRetries; i++) {
        await new Promise(resolve => setTimeout(resolve, interval));
        try {
            let res = await orderDetail({ oid: oid });
            if (res.code === 200 && res.data && res.data.status != 1) {
                return; // 状态已更新，不再轮询
            }
        } catch (e) {
            // 查询失败，继续轮询
        }
    }
}

// 下拉刷新
function refresh() {
    getData();
}

//TUDO 2
function mapStatus(item) {
    if (item.orderCode) {
        // 秒杀订单的状态映射
        switch (item.status) {
            case 0: return 1; // 待支付
            case 1: return 2; // 待审核
            case 2: return 0; // 已取消
            case 3: return 2; // 未使用
            case 4: return 4; // 已使用
            case 5: return 0; // 退款
            case 6: return 0; // 已退款
            default: return 0; // 全部
        }
    } else {
        // 普通订单的状态映射
        switch (item.status) {
            case 1: return 1; // 待支付
            case 2: return 2; // 已支付
            case 3: return 3; // 已锁车
            case 4: return 4; // 已完成
            case 5: return 5; // 已取消
            case 6: return 5; // 申请退款中 → 算到 退款
            case 7: return 5; // 退款审核通过
            case 8: return 5; // 退款拒绝
            case 9: return 6; // 退款成功
            default: return 0; // 全部
        }
    }
}

// 获取数据
async function getData() {
    refreshStatus.value = true;
    let res = await orderList({
        id: userInfo.id,
    });
    if (res.code !== 200) {
        uni.showToast({
            title: "获取数据失败",
            icon: "none",
        });
        return;
    }
    // if (current.value) {
    //     orderData.value = res.data.data
    //         .filter((item) => item.status == current.value)
    //         .map((item) => ({
    //             ...item,
    //             // 只为普通订单设置url，秒杀订单不需要
    //             url: item.orderCode ? null : (uni.$api + "/" + item.url),
    //         }));
    // } else {
    //     orderData.value = res.data.data.map((item) => ({
    //         ...item,
    //         // 只为普通订单设置url，秒杀订单不需要
    //         url: item.orderCode ? null : (uni.$api + "/" + item.url),
    //     }));
    // }


    //TUDO 1
    let list = res.data.data.map((item) => ({
        ...item,
        url: item.orderCode ? null : (uni.$api + "/" + item.url),
        tabStatus: mapStatus(item), // 给每个订单统一一个 tabStatus
    }));

    if (current.value) {
        orderData.value = list.filter((item) => item.tabStatus == current.value);
    } else {
        orderData.value = list;
    }


    for (let i = 0; i < orderData.value.length; i++) {
        if (orderData.value[i].status == 2) {
            orderData.value[i]["days"] = 0;
            orderData.value[i]["hours"] = 0;
            orderData.value[i]["minutes"] = 0;
            orderData.value[i]["seconds"] = 0;
            countDown(orderData.value[i]);
        }
    }

    // 为秒杀订单设置倒计时
    for (let i = 0; i < orderData.value.length; i++) {
        if (orderData.value[i].orderCode && orderData.value[i].status === 0) {
            // 处理秒杀倒计时
            seckillCountDown(orderData.value[i]);
        }
    }

    // 为待支付普通订单计算15分钟支付倒计时
    for (let i = 0; i < orderData.value.length; i++) {
        let item = orderData.value[i]
        if (item.status == 1 && !item.orderCode) {
            const createTime = new Date(item.createtime.replaceAll("-", "/")).getTime()
            const expireTime = createTime + 15 * 60 * 1000
            const remaining = expireTime - Date.now()
            item.payCountdown = remaining
            if (remaining > 0) {
                item.payMinutes = Math.floor(remaining / (60 * 1000))
                item.paySeconds = Math.floor((remaining % (60 * 1000)) / 1000)
            } else {
                item.payMinutes = 0
                item.paySeconds = 0
            }
        }
    }

    refreshStatus.value = false;
}

// 修改
async function edit(id) {
    uni.navigateTo({
        url: `/pages/order/edit?id=` + id,
    });
}

// 详情 已支付
function detail(id) {
    uni.navigateTo({
        url: `/pages/order/detail?id=` + id,
    });
}

// 详情 状态非2、3、4
function detail1(id) {
    uni.navigateTo({
        url: `/pages/order/detail1?id=` + id,
    });
}

// 详情 已锁车
function detaillock(id) {
    uni.navigateTo({
        url: `/pages/order/detail-lock?id=` + id,
    });
}

// 详情 已完成
function detailfinish(id) {
    uni.navigateTo({
        url: `/pages/order/detail-finish?id=` + id,
    });
}

// 秒杀详情 
function detail_coupon(id) {
    uni.navigateTo({
        url: `/pages/order/detail-coupon?id=` + id,
    });
}

// 页面显示时刷新数据（从锁车等子页面返回时自动刷新）
onShow(() => {
    getData();
});
</script>

<style lang="less">
.content {
    min-height: 100vh;
    background-color: #ececec;

    .tabList {
        display: flex;
        background-color: white;

        .tabItem {
            width: calc(100% / 3);
            text-align: center;
            height: 80rpx;
            line-height: 80rpx;
            font-size: 30rpx;
        }

        .current {
            border-bottom: solid 1rpx #5881bc;
        }
    }

    .orderList {
        padding: 20rpx;
        height: calc(100vh - 140rpx);

        .orderItem {
            width: calc(100% - 80rpx);
            background-color: white;
            padding: 10rpx 20rpx;
            margin-bottom: 20rpx;
            position: relative;
            border-radius: 20rpx;

            .order-top {
                padding-bottom: 20rpx;
                border-bottom: solid 1rpx #ececec;
                margin: 4rpx 0;

                .orderId {
                    font-size: 28rpx;
                }

                .lockOrder {
                    display: flex;

                    .countDown {
                        color: red;
                    }
                }
            }

            .orderItem-main {
                display: flex;
                padding: 20rpx 0;

                .order-data {
                    .dataItem {
                        font-size: 30rpx;
                        margin: 10rpx 0;
                    }
                }

                .order-image {
                    width: 200rpx;
                    height: 200rpx;
                    border-radius: 10rpx;
                    overflow: hidden;
                    margin: auto 0;
                    margin-right: 20rpx;

                    .productImage {
                        width: 200rpx;
                        height: 200rpx;
                        display: block;
                    }
                }
            }

            .tips {
                width: 100%;
                padding: 10rpx 0;
                border-top: solid 1rpx #ececec;
                display: grid;
                grid-template-columns: repeat(3, 1fr);

                .tipsItem {
                    height: 60rpx;
                    line-height: 40rpx;
                    font-size: 30rpx;
                    padding: 10rpx;
                    border-radius: 40rpx;
                    margin: 10rpx 20rpx;
                    text-align: center;
                }

                .pay {
                    background-color: #5881bc;
                    color: white;
                }

                .delivery {
                    background-color: #e6a23c;
                    color: white;
                }
            }

            .order-status {
                position: absolute;
                top: 10rpx;
                right: 20rpx;
                padding: 8rpx 18rpx;
                border-radius: 30rpx;
                font-size: 22rpx;
                color: #5881bc;
                border: solid 1rpx #5881bc;
            }
        }

        .noData {
            width: calc(100% - 40rpx);
            height: 100%;
            position: relative;

            .noDataImage {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
            }
        }
    }
}

.delivery-mask {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
}

.delivery-popup {
    width: 650rpx;
    max-height: 80vh;
    background: #fff;
    border-radius: 20rpx;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.delivery-title {
    text-align: center;
    font-size: 34rpx;
    font-weight: bold;
    padding: 30rpx 0 20rpx;
    color: #333;
}

.delivery-body {
    padding: 0 30rpx 20rpx 30rpx;
    max-height: 60vh;
    box-sizing: border-box;
    width: 100%;
    overflow-x: hidden;
}

.delivery-body rich-text {
    display: block;
    width: 100%;
    overflow: hidden;
}

.delivery-btn {
    text-align: center;
    padding: 24rpx 0;
    font-size: 32rpx;
    color: #576B95;
    border-top: 1rpx solid #eee;
    font-weight: bold;
}
</style>
