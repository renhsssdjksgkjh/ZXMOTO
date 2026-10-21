<template>
    <view class="detail">
        <view class="card">
            <view class="title">
                秒杀订单详情
            </view>
            <view class="orderId">
                订单编号：<text>{{ detail.orderCode }}</text>
            </view>
            <!-- <view class="img">
                <image :src="detail.url" mode=""></image>
            </view> -->
            <!-- <view class="item name"> -->
                <!-- <text class="label">名称：</text> -->
                <!-- <view class="input"> -->
                    <!-- <text>{{ detail.name + (detail.additionnames || '') }}</text> -->
                    <!-- <text>
                        {{ detail.name }}
                        <text style="margin-left: 10rpx;" v-if="detail.additionnames">{{ detail.additionnames }}</text>
                    </text> -->
                <!-- </view> -->
            <!-- </view> -->
            <!-- <view class="item color" v-if="detail.colorname">
                <text class="label">颜色：</text>
                <view class="input">
                    <text>{{ detail.colorname }}</text>
                </view>
            </view> -->
            <!-- <view class="item version" v-if="detail.versionname">
                <text class="label">版本：</text>
                <view class="input">
                    <text>{{ detail.versionname }}</text>
                </view>
            </view> -->
            <view class="item store">
                <text class="label">门店：</text>
                <view class="input">
                    {{ detail.storeName || '' }}
                </view>
            </view>
            <view class="item orderPrice">
                <text class="label">总价：</text>
                <view class="input">
                    <text>￥{{ detail.payMoney || '' }}</text>
                </view>
            </view>
            <view class="item date">
                <text class="label">下单时间：</text>
                <view class="input">
                    <text>{{ detail.createtime }}</text>
                </view>
            </view>
            <view class="item status" >
                <view v-if="detail.status == 0">待支付</view>
                <view v-if="detail.status == 1">待审核</view>
                <view v-if="detail.status == 2">已取消</view>
                <view v-if="detail.status == 3">未使用</view>
                <view v-if="detail.status == 4">已使用</view>
                <view v-if="detail.status == 5">退款</view>
                <view v-if="detail.status == 6">已退款</view>
            </view>
            <view class="order-image" >
                <image class="productImage" :src="detail.url" mode=""></image>
            </view>
        </view>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { getCouponListById } from "@/api/order.js"

const detail = reactive({})
const userInfo = reactive(uni.getStorageSync("userInfo"));

// 获取订单数据
async function getData(id) {
    let res = await getCouponListById({
        userId: userInfo.id,
        id: id
    })

    if (res.code !== 200 || !res.data || res.data.length === 0) return
    Object.assign(detail, {
        ...res.data[0],
        url: res.data[0].url ? uni.$api + '/' + res.data[0].url : ''
    })
}


onLoad((options) => {
    getData(options.id)
})
</script>

<style lang="less">
.detail {
    min-height: calc(100vh - 40rpx);
    background-color: #ececec;
    padding: 20rpx;

    .card {
        background-color: white;
        padding: 20rpx;
        position: relative;
        border-radius: 20rpx;

        .item {
            margin: 10rpx 0;
            position: relative;

            .label {
                display: block;
                color: #333;
                margin-bottom: 10rpx;
            }

            .input {
                width: calc(100% - 20rpx);
                height: 60rpx;
                line-height: 60rpx;
                background-color: #f8f8f8;
                border-radius: 8rpx;
                padding-left: 20rpx;
                font-size: 28rpx;
            }

        }

        .order-image {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: auto;
            margin: 20rpx auto; /* 保证容器上下间距 */
        }

        .productImage {
            max-width: 400rpx; /* 限制最大宽度 */
            max-height: 400rpx; /* 限制最大高度 */
            object-fit: contain; /* 保证二维码按比例显示 */
        }

        // 标题
        .title {
            height: 60rpx;
            font-weight: 700;
            border-bottom: 1rpx solid #c6c6c6;
        }

        // 图片
        .img {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10rpx;

            image {
                width: 300rpx;
                height: 300rpx;
                margin: 0 auto;
            }
        }

        // 定金
        .orderPrice {
            text {
                color: red;
            }
        }

        // 总价
        .allPrice {
            text {
                color: red;
            }
        }

        // 状态
        .status {
            position: absolute;
            top: 10rpx;
            right: 30rpx;
            padding: 10rpx 20rpx;
            border-radius: 30rpx;
            font-size: 25rpx;
            color: royalblue;
            border: solid 1rpx royalblue;
        }
    }

    .bom {
        margin-top: 10rpx;

        .btn {
            border-radius: 20rpx;
            color: #fff;
        }

        .edit {
            background-color: #5881bc;
        }

        .lockOrder {
            margin-top: 10rpx;
            background-color: #1aad19;
        }
    }

    .storeListPopup {
        padding: 20rpx;
        background-color: #fff;

        .btnList {
            display: grid;
            justify-content: space-between;
            grid-template-columns: auto auto;

            .confirm {
                color: #fff;
                background-color: #1aad19;
            }
        }

        .storeList {
            .storePicker {
                height: 600rpx;

                /deep/ .storeItem {
                    height: 100rpx;
                    line-height: 100rpx;
                    text-align: center;
                }
            }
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