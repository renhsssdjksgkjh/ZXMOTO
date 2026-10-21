<template>
    <view class="detail">
        <view class="guide" v-if="guideContent">
            <view class="title">购车向导</view>
            <view class="content">{{ guideContent }}</view>
        </view>
        <view class="product">
            <view class="title">已锁定定单</view>
            <view class="countDown" v-if="(detail.lock_sort > 0 || detail.sortnum > 0) && !!detail.showsortnum">
                <view>
                    恭喜成为本款车型尊贵的第<text style="color: red; font-weight: bold;">{{ detail.lock_sort || detail.sortnum }}</text>位锁单车主!
                </view>
            </view>
            <view class="deliveryDate" v-if="detail.expected_delivery_date_text" style="font-size: 25rpx; margin-top: 10rpx;">
                <view>
                    预计发货时间：<text style="color: red; font-weight: bold;">{{ detail.expected_delivery_date_text }}前</text>
                </view>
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
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { orderDetail } from "@/api/order.js"
import { sysContent } from "@/api/set.js"

const guideContent = ref('')
const detail = reactive({})
const buyCarShow = ref(false)
const deliveryInfoShow = ref(false)

// 获取购车向导内容
async function getSysContent() {
    try {
        let res = await sysContent({
            fieldid: 11
        })
        if (res.code == 200) {
            guideContent.value = res.data
        }
    } catch (error) {
        console.error(error);
    }
}
getSysContent()

// 获取订单数据
async function getData(id) {
    let res = await orderDetail({
        oid: id
    })
    if (res.code !== 200) return
    Object.assign(detail, {
        ...res.data,
        url: uni.$api + '/' + res.data.url
    })
}

// 复制订单编号
function copyOrderid(data) {
    uni.setClipboardData({
        data: String(data)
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
                display: flex;
                justify-content: space-between;
                font-weight: 600;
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
</style>