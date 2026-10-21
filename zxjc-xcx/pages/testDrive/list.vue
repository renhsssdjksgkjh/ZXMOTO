<template>
    <view class="content">
        <view class="tabList">
            <view :class="item.id == current ? 'tabItem current' : 'tabItem'" v-for="(item) in tabList" :key="item.id"
                @tap.stop="triggerTab(item)">
                <text>{{ item.name }}</text>
            </view>
        </view>

        <scroll-view scroll-y class="orderList" @scrolltolower="loadMore" refresher-enabled
            :refresher-triggered="refreshStatus" @refresherrefresh="refresh">
            <view class="orderItem" v-for="item in orderData" :key="item.id">
                <view class="orderId">
                    订单号：{{ item.id }}
                </view>
                <view class="orderItem-main">
                    <view>
                        预约车型：{{ item.carinfo }}
                    </view>
                    <view>
                        预约时间：{{ item.date }}
                    </view>
                    <view>
                        下单时间：{{ item.createtime }}
                    </view>
                </view>
                <view class="tips">
                    <text class="tipsItem pay" v-if="item.status == 1" @tap.stop="cancle(item)">取消</text>
                </view>
                <view class="order-status">
                    <text v-if="item.status == 1">已预约</text>
                    <text v-if="item.status == 2">已完成</text>
                    <text v-if="item.status == 3">已取消</text>
                </view>
            </view>
            <view class="noData" v-if="!orderData.length">
                <image class="noDataImage" src="/static/iconfont/空订单.svg" mode=""></image>
            </view>
            <uni-load-more v-if="orderData.length && !refreshStatus" :status="loadStatus"></uni-load-more>
        </scroll-view>

    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { userOrderList, cancelOrder } from "@/api/testDrive.js"

const current = ref(0)
const tabList = ref([
    {
        id: 0,
        name: "全部"
    },
    {
        id: 1,
        name: "已预约",
    },
    {
        id: 2,
        name: "已完成"
    },
    {
        id: 3,
        name: "预约取消"
    }
])
const orderData = ref([])
const loadStatus = ref('nomore')
const refreshStatus = ref(false)
const userInfo = reactive(uni.getStorageSync('userInfo'))

// 切换tab
function triggerTab(value) {
    current.value = value.id
    // currentName = value.name
    getData()
}

// 加载数据
function loadMore() {
    // loadStatus.value = "loading"
}

// 下拉刷新
function refresh() {
    getData()
}

// 获取数据
async function getData() {
    refreshStatus.value = true
    let res = await userOrderList({
        id: userInfo.id,
    })
    if (res.code !== 200) return

    if (current.value) {
        orderData.value = res.data.filter(item => item.status == current.value)
    } else {
        orderData.value = res.data
    }
    refreshStatus.value = false
}

//  取消预约
async function cancle(value) {
    let res = await cancelOrder({
        id: userInfo.id,
        did: value.id
    })
    if (res.code !== 200) {
        uni.showToast({
            title: '取消失败',
            icon: 'none'
        })
        return
    }
    getData()
}

refreshStatus.value = true
</script>

<style lang="less">
.content {
    min-height: 100vh;
    background-color: #eee;

    .tabList {
        display: flex;
        background-color: white;

        .tabItem {
            width: calc(100% / 3);
            text-align: center;
            height: 80rpx;
            line-height: 80rpx;
            font-size: 30rpx;

            &.current {
                border-bottom: solid 1rpx royalblue;
            }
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

            .orderId {
                padding-bottom: 20rpx;
                border-bottom: solid 1rpx #ececec;
            }

            .orderItem-main {
                view {
                    margin: 10rpx 0;
                }
            }

            .order-status {
                position: absolute;
                top: 10rpx;
                right: 30rpx;
                padding: 10rpx 20rpx;
                border-radius: 30rpx;
                font-size: 25rpx;
                color: royalblue;
                border: solid 1rpx royalblue;
            }

            .tips {
                width: 100%;
                padding: 20rpx 0;
                margin: 0;
                border-top: solid 1rpx #eee;
                text-align: end;

                .tipsItem {
                    height: 40rpx;
                    display: inline-block;
                    font-size: 30rpx;
                    padding: 10rpx 30rpx;
                    border-radius: 40rpx;
                    border: solid 1rpx #eee;
                    margin: 0 20rpx;
                    text-align: center;
                }

                .pay {
                    background-color: #5881bc;
                    color: white;
                }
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
</style>
