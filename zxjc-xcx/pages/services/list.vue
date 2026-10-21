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
            <view class="orderItem" v-if="orderData.length" v-for="item in orderData" :key="item.id">
                <view class="orderId">
                    订单号：{{ item.id }}
                </view>
                <view>
                    问题内容：<text>{{ item.question }}</text>
                </view>
                <view>
                    下单门店：<text>{{ item.store_name }}</text>
                </view>
                <view>
                    预约时间：<text>{{ item.date }}</text>
                </view>
                <view>
                    下单时间：<text>{{ item.createtime }}</text>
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
import { userOrderList } from '@/api/services.js'
import { storeList } from "@/api/store.js"

const current = ref(1)
const tabList = ref([
    {
        id: 1,
        name: "维修",
    },
    {
        id: 2,
        name: "保养"
    }
])
const orderData = ref([])
const loadStatus = ref('nomore')
const refreshStatus = ref(false)
const userInfo = reactive(uni.getStorageSync('userInfo'))

// 切换tab
function triggerTab(value) {
    if (current.value !== value.id) {
        current.value = value.id
        refreshStatus.value = true
    }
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
        type: current.value
    })
    if (res.code !== 200) return
    orderData.value = res.data
    refreshStatus.value = false
}
// 跳转详情
function navigateTo(id) {
    uni.navigateTo({
        url: `/pages/services/detail?id=` + id
    })
}
// 根据id获取门店
async function getStore(storeId) {
    let res = await storeList({
        sid: storeId
    })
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
            width: calc(100% / 2);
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

            view {
                display: flex;
                justify-content: space-between;
                margin-bottom: 10rpx;
            }

            .orderId {
                padding-bottom: 20rpx;
                border-bottom: solid 1rpx #ececec;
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
