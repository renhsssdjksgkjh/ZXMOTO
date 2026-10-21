<template>
	<view class="content">
		<view class="tabList">
			<view :class="item.id == current ? 'tabItem current' : 'tabItem'" v-for="(item) in tabList" :key="item.id"
				@tap.stop="triggerTab(item)">
				<text>{{ item.name }}</text>
			</view>
		</view>
		<scroll-view scroll-y class="orderList" refresher-enabled :refresher-triggered="refreshStatus"
			@refresherrefresh="refresh">
			<view class="orderItem" v-for="item in orderData" :key="item.id">
				<view class="orderId">
					订单编号：{{ item.orderno }}
				</view>
				<view class="orderItem-main">
					<view class="order-title">
						<view class="">
							花费积分：{{ item.score }}
						</view>
						<view class="">
							兑换时间：{{ item.createtime }}
						</view>
					</view>
				</view>
				<view class="order-status">
					<view v-if="item.status === 1">待确认</view>
					<view v-if="item.status === 2">已兑换</view>
					<view v-if="item.status === 3">兑换关闭</view>
				</view>
			</view>
			<view class="noData" v-if="!orderData.length">
				<image class="noDataImage" src="/static/iconfont/空订单.svg" mode=""></image>
			</view>
		</scroll-view>
	</view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { orderList } from "@/api/point.js"

const userInfo = reactive(uni.getStorageSync('userInfo'))
const current = ref(0)
const tabList = ref([
	{
		id: 0,
		name: "全部"
	},
	{
		id: 1,
		name: "待确认",
	},
	{
		id: 2,
		name: "已兑换",
	},
	{
		id: 3,
		name: "兑换关闭",
	},
])
const orderData = ref([])
const refreshStatus = ref(false)

// 取消
function cancel(value) {
	value.status = "已取消"
}
// 支付
function pay(value) {
	value.status = "已支付"
}
// 切换tab
function triggerTab(value) {
	current.value = value.id
	getData()
}
// 下拉刷新
function refresh() {
	getData()
}
// 获取数据
async function getData() {
	try {
		let res = await orderList({
			id: userInfo.id
		})
		if (res.code == 200) {
			if (current.value) {
				orderData.value = res.data.filter(item => item.status == current.value)
			} else {
				orderData.value = res.data
			}
		}
	} catch (error) {
		console.error(error);
	} finally {
		refreshStatus.value = false
	}

}
refreshStatus.value = true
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
				border-bottom: solid 1rpx #eee;
			}

			.orderItem-main {
				display: flex;
				padding: 20rpx 0;

				.order-title {

					view {
						font-size: 30rpx;
						margin: 10rpx 0;
					}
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
