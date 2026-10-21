<template>
    <view class="detail">
        <view class="guide" v-if="guideContent">
            <view class="title">购车向导</view>
            <view class="content">{{ guideContent }}</view>
        </view>
        <view class="product">
            <view class="title">待锁定定单</view>
            <view class="countDown">
                <view>
                    距离自动锁定订单还剩：
                </view>
                <uni-countdown :color="'red'" :day="detail.days" :hour="detail.hours" :minute="detail.minutes"
                    :second="detail.seconds" @timeup="countDownEnd(detail)"></uni-countdown>
            </view>
            <view class="image">
                <image :src="detail.url" mode="widthFix"></image>
            </view>
            <view class="tip">
                <view class="tips">
                    <view class="name">
                        {{ detail.name }}
                        <text style="margin-left: 10rpx;" v-if="detail.additionnames">{{ detail.additionnames }}</text>
                    </view>
                    <view class="price">已付￥{{ detail.paymoney }}</view>
                </view>
                <view class="info"></view>
            </view>
        </view>
        <view class="aging">
            <view class="title">
                <view class="left">分期方案付款明细</view>
                <view class="right">付款记录</view>
            </view>
            <view class="flow">
                <view class="orderMoney">
                    <view class="name">
                        <view class="dot"></view>
                        定金
                    </view>
                    <view class="price">￥{{ detail.paymoney }}</view>
                    <view class="status">已支付</view>
                </view>
                <view class="line"></view>
                <view class="finalPayment">
                    <view class="name">
                        <view class="dot"></view>
                        尾款
                    </view>
                    <view class="status">提车前支付</view>
                </view>
            </view>
        </view>
        <view class="orderInfo">
            <view class="title">订单信息</view>
            <view class="item orderId">
                <view class="label">订单编号</view>
                <view class="value id">
                    {{ detail.orderno }}
                    <view class="line"></view>
                    <view class="copy" @tap.stop="copyOrderid(detail.orderno)">复制</view>
                </view>
            </view>
            <view class="item">
                <view class="label">创建时间</view>
                <view class="value">{{ detail.createtime }}</view>
            </view>
            <view class="item" v-if="detail.colorname">
                <view class="label">颜色</view>
                <view class="value">{{ detail.colorname }}</view>
            </view>
            <view class="item" v-if="detail.versionname">
                <view class="label">版本</view>
                <view class="value">{{ detail.versionname }}</view>
            </view>
            <view class="item" v-if="detail.otherinfo">
                <view class="label">备注信息</view>
                <view class="value">{{ detail.otherinfo }}</view>
            </view>
        </view>
        <view class="collapse">
            <view class="top" @tap.stop="buyCarShow = !buyCarShow">
                <view class="title">
                    <view class="arrow" :class="{ 'right': !buyCarShow, 'bottom': buyCarShow }"></view>
                    <text>购车人信息</text>
                </view>
                <view class="name" v-if="!buyCarShow">{{ detail.nickname }}</view>
            </view>
            <view class="content" :class="{ 'hide': !buyCarShow, 'show': buyCarShow }">
                <view class="contentItem">
                    <view class="label">用户姓名</view>
                    <view class="value">{{ detail.nickname }}</view>
                </view>
                <view class="contentItem">
                    <view class="label">电话</view>
                    <view class="value">{{ detail.phone }}</view>
                </view>
                <view class="contentItem">
                    <view class="label">身份证号</view>
                    <view class="value">{{ detail.idnumber }}</view>
                </view>
            </view>
        </view>
        <view class="collapse">
            <view class="top" @tap.stop="deliveryInfoShow = !deliveryInfoShow">
                <view class="title">
                    <view class="arrow" :class="{ 'right': !deliveryInfoShow, 'bottom': deliveryInfoShow }"></view>
                    <text>交付信息</text>
                </view>
                <view class="name" v-if="!deliveryInfoShow">{{ detail.store_name }}</view>
            </view>
            <view class="content" :class="{ 'hide': !deliveryInfoShow, 'show': deliveryInfoShow }">
                <view class="contentItem">
                    <view class="label">门店</view>
                    <view class="value">{{ detail.store_name }}</view>
                </view>
                <view class="contentItem">
                    <view class="label">门店电话</view>
                    <view class="value">{{ detail.store_phone }}</view>
                </view>
            </view>
        </view>
        <view class="btn">
            <button class="lockOrder" @tap.stop="lockOrder">锁定定单</button>
        </view>
        <uni-popup ref="lockOrderRef" type="bottom">
            <view class="popup-lockOrder">
                <view class="popup-title">锁定定单</view>
                <view class="popup-content" style="color: red;">锁定后，车辆将安排生产，无法更改配置或取消订单，定金不退</view>
                <view class="popup-bom">
                    <button size="mini" class="popup-btn cancel" @tap.stop="popupCancel">取消</button>
                    <button :loading="submitStatus" :disabled="submitStatus" size="mini" class="popup-btn confirm"
                        @tap.stop="popupConfirm">确定</button>
                </view>
            </view>
        </uni-popup>

        <!-- 交期弹窗（支持富文本红色字体） -->
        <view class="delivery-mask" v-if="deliveryPopupVisible" @tap="closeDeliveryPopup">
            <view class="delivery-popup" @tap.stop>
                <view class="delivery-title">预计交期</view>
                <scroll-view scroll-y class="delivery-body">
                    <rich-text :nodes="deliveryPopupContent"></rich-text>
                </scroll-view>
                <view class="delivery-btn" @tap="closeDeliveryPopup">确认</view>
            </view>
        </view>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { orderDetail, lockOrderByOid, getDeliveryPopupInfo } from "@/api/order.js"
import { sysContent } from "@/api/set.js"

const guideContent = ref('')
const detail = reactive({})
const buyCarShow = ref(false)
const licencePlateShow = ref(false)
const deliveryInfoShow = ref(false)
const submitStatus = ref(false)
const deliveryPopupVisible = ref(false)
const deliveryPopupContent = ref('')
const lockOrderRef = ref(null)
const dataLoaded = ref(false)

// 获取购车向导内容
async function getSysContent() {
    try {
        let res = await sysContent({
            fieldid: 13
        })
        if (res.code == 200) {
            guideContent.value = res.data
        }
    } catch (error) {
        console.error(error);
    }
}
getSysContent()

// 计算倒计时
function countDown(item) {
    // 先初始化为0，防止undefined传给uni-countdown
    item.days = 0
    item.hours = 0
    item.minutes = 0
    item.seconds = 0

    // 下单时间的时间戳
    let timestampStart = new Date(item.createtime.replaceAll('-', '/')).getTime()

    // 24小时的时间戳
    let timestampEnd = 1 * 24 * 60 * 60 * 1000

    // 当前时间的时间戳
    let timestampCurrent = new Date().getTime()

    // 判断锁单时间是否超过当前时间
    let dateDiff = (timestampStart + timestampEnd) - timestampCurrent

    if (dateDiff > 0) {
        // 天
        item.days = Math.floor(dateDiff / (24 * 60 * 60 * 1000))
        dateDiff = dateDiff - (item.days * 24 * 60 * 60 * 1000)
        // 时
        item.hours = Math.floor(dateDiff / (60 * 60 * 1000))
        dateDiff = dateDiff - (item.hours * 60 * 60 * 1000)
        // 分
        item.minutes = Math.floor(dateDiff / (60 * 1000))
        dateDiff = dateDiff - (item.minutes * 60 * 1000)
        // 秒
        item.seconds = Math.floor(dateDiff / 1000)
    }
}

// 获取订单数据
async function getData(id) {
    let res = await orderDetail({
        oid: id
    })
    if (res.code !== 200) return
    let detailRes = res.data
    countDown(detailRes)
    Object.assign(detail, {
        ...detailRes,
        url: uni.$api + '/' + detailRes.url
    })
    dataLoaded.value = true
}

// 锁定订单
function lockOrder() {
    if (lockOrderRef.value) {
        lockOrderRef.value.open('bottom')
    }
}

// 锁定订单弹窗 确定
async function popupConfirm() {
    submitStatus.value = true
    let res
    try {
        res = await lockOrderByOid({
            id: detail.userid,
            oid: detail.id
        })
    } catch (e) {
        submitStatus.value = false
        uni.showToast({ title: '网络异常，请重试', icon: 'none' })
        return
    }
    if (res.code !== 200) {
        submitStatus.value = false
        return
    }
    submitStatus.value = false

    // 锁车成功后获取交期信息并弹窗展示
    try {
        let deliveryRes = await getDeliveryPopupInfo({
            id: detail.userid,
            pid: detail.pid,
            oid: detail.id
        })
        if (deliveryRes.code === 200 && deliveryRes.data && deliveryRes.data.lock_sort) {
            const d = deliveryRes.data
            //兼容
            if(d.expected_delivery_date_text){
                const dateParts = (d.expected_delivery_date_text || '').split('-')
            }else if(d.expected_delivery_date){
                const dateParts = (d.expected_delivery_date || '').split('-')
            }
            
            const dateStr = dateParts.length === 3 ? `${dateParts[0]}年${parseInt(dateParts[1])}月${parseInt(dateParts[2])}日` : '待确认'
            const name = d.product_name || detail.name || ''
            deliveryPopupContent.value = `<div style="font-size:14px;line-height:1.8;color:#333;word-wrap:break-word;word-break:break-word;overflow-wrap:break-word;">尊敬的顾客您好，您订购的【${name}】车辆当前排序为第${d.lock_sort}台，预计发货时间为${dateStr}前。<br/><span style="color:red;font-weight:bold;">收到门店交车通知后请于7个工作日内到店提车，如未提车的，车辆将顺延交付给下一个客户，定金不退。</span><br/>如遇生产、物料、物流等因素影响，发货时间可能相应调整，实际以最终发货为准，感谢您的理解与支持！本说明最终解释权归重庆张雪机车销售有限公司所有。</div>`
            deliveryPopupVisible.value = true
        } else {
            uni.showToast({ title: '锁车成功', icon: 'success', duration: 1500 })
            setTimeout(() => {
                uni.redirectTo({
                    url: `/pages/order/detail-lock?id=${detail.id}`
                })
            }, 1500)
        }
    } catch (e) {
        uni.showToast({ title: '锁车成功', icon: 'success', duration: 1500 })
        setTimeout(() => {
            uni.redirectTo({
                url: `/pages/order/detail-lock?id=${detail.id}`
            })
        }, 1500)
    }
}

// 锁定订单弹窗 取消
function popupCancel() {
    if (lockOrderRef.value) {
        lockOrderRef.value.close()
    }
}

// 关闭交期弹窗并跳转
function closeDeliveryPopup() {
    deliveryPopupVisible.value = false
    uni.redirectTo({
        url: `/pages/order/detail-lock?id=${detail.id}`
    })
}

// 复制订单编号
function copyOrderid(data) {
    uni.setClipboardData({
        data: String(data)
    });
}

// 倒计时结束 - 24小时自动锁单时间到，提示用户并刷新页面
function countDownEnd(item) {
    // 数据未加载完成时忽略（初始值为0会立即触发timeup）
    if (!dataLoaded.value) return
    uni.showModal({
        title: '提示',
        content: '自动锁单时间已到，系统将自动锁定您的订单。',
        showCancel: false,
        confirmText: '确认',
        success: () => {
            // 刷新当前页面获取最新状态
            if (item && item.id) {
                getData(item.id)
            }
        }
    })
}

onLoad((options) => {
    getData(options.id)
})
</script>

<style lang="less">
.detail {
    padding: 20rpx;
    padding-bottom: 80rpx;
    min-height: 100vh;

    .guide {
        padding: 20rpx;
        background-color: #eaf2ff;
        color: #5d82c8;
        font-weight: 600;
        border-radius: 20rpx;

        .title {
            font-size: 35rpx;
            margin-bottom: 20rpx;
        }

        .content {
            font-size: 25rpx;
        }
    }

    .product {
        margin-top: 20rpx;

        .title {
            font-size: 50rpx;
            margin: 20rpx 0;
        }

        .countDown {
            font-size: 25rpx;
            display: flex;
        }

        .deliveryDate {
            font-size: 25rpx;
        }

        .image {
            display: flex;

            image {
                width: 400rpx;
                margin: 0 auto;
            }
        }

        .tip {
            .tips {
                .name {
                    font-weight: 600;
                }

            }

            .info {
                margin-top: 10rpx;
                font-size: 30rpx;
            }
        }

    }

    .aging {
        padding: 20rpx 0;
        border-bottom: solid 5rpx #f5f5f5;

        .title {
            display: flex;
            margin-bottom: 20rpx;
            justify-content: space-between;

            .left {
                font-weight: 600;
                font-size: 35rpx;
            }

        }

        .flow {

            .orderMoney {
                display: flex;
                justify-content: space-between;
                height: 60rpx;

                .name {
                    .dot {
                        width: 20rpx;
                        height: 20rpx;
                        border-radius: 50%;
                        background-color: #d9d9d9;
                        display: inline-block;
                        margin-right: 20rpx;
                    }

                    line-height: 60rpx;
                    margin: 0 20rpx;
                }

                .price {
                    line-height: 60rpx;
                    margin: 0 40rpx;
                }

                .status {
                    width: 220rpx;
                    text-align: end;
                    line-height: 60rpx;
                    font-size: 25rpx;
                }
            }

            .line {
                height: 40rpx;
                border-left: solid 5rpx #e3e3e3;
                transform: translateX(30rpx);
            }

            .finalPayment {
                display: flex;
                justify-content: space-between;
                height: 60rpx;

                .name {
                    .dot {
                        width: 20rpx;
                        height: 20rpx;
                        border-radius: 50%;
                        background-color: #d9d9d9;
                        display: inline-block;
                        margin-right: 20rpx;
                    }

                    line-height: 60rpx;
                    margin: 0 20rpx;
                }

                .price {
                    line-height: 60rpx;
                    margin: 0 40rpx;
                }

                .status {
                    width: 220rpx;
                    text-align: end;
                    line-height: 60rpx;
                    font-size: 25rpx;
                }
            }

        }
    }

    .orderInfo {
        padding: 20rpx 0;
        border-bottom: solid 5rpx #f5f5f5;

        .title {
            font-weight: 600;
            font-size: 35rpx;
        }

        .orderId {
            display: flex;
            justify-content: space-between;
            height: 50rpx;
            line-height: 50rpx;
            margin: 40rpx 0;

            .id {
                display: flex;

                .line {
                    height: 30rpx;
                    margin: auto 20rpx;
                    border-left: 2rpx solid #d6d6d6;
                }

                .copy {
                    color: #4180d6;
                }
            }
        }

        .item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30rpx;
        }
    }

    .collapse {
        margin: 20rpx 0;

        .top {
            display: flex;
            justify-content: space-between;
            height: 50rpx;
            line-height: 50rpx;

            .title {
                width: 300rpx;
                font-weight: 600;
                font-size: 35rpx;

                .arrow {
                    display: inline-block;
                    margin-right: 10rpx;
                    width: 0;
                    height: 0;
                    border-top: 15rpx solid transparent;
                    border-bottom: 15rpx solid transparent;
                    border-left: 15rpx solid #000;

                    transition: transform 0.5s ease;

                    &.right {
                        transform: rotateZ(0deg);
                    }

                    &.bottom {
                        transform: rotateZ(90deg);
                    }
                }
            }

            .name {
                width: calc(100% - 300rpx);
                color: #aeaeae;
                font-size: 25rpx;
                text-align: end;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
        }

        .content {
            overflow: hidden;
            transition: opacity 0.5s ease;

            &.hide {
                opacity: 0;
                height: 0;
            }

            &.show {
                opacity: 1;
            }

            .contentItem {
                margin: 60rpx 40rpx;
                display: flex;
                justify-content: space-between;

                .label {
                    width: 30%;
                    font-weight: 600;
                }

                .value {
                    width: 70%;
                    text-align: end;
                }
            }
        }
    }

    .btn {

        position: fixed;
        bottom: 0;
        left: 50%;
        transform: translate(-50%);
        width: 100%;
        background-color: #fff;

        .lockOrder {
            width: 90%;
            height: 80rpx;
            line-height: 80rpx;
            border-radius: 20rpx;
            background-color: #5881bc;
            color: #fff;
        }
    }

    .popup-lockOrder {
        background-color: #fff;
        border-top-left-radius: 20rpx;
        border-top-right-radius: 20rpx;
        padding: 20rpx;

        .popup-title {
            text-align: center;
            font-weight: 700;
            font-size: 40rpx;
        }

        .popup-content {
            margin: 20rpx 0;
        }

        .popup-bom {
            display: flex;

            .popup-btn {
                width: 100%;
                margin: 20rpx 30rpx;
            }

            .confirm {
                background-color: #5881bc;
                color: #fff;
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