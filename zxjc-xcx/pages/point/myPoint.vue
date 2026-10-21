<template>
	<view class="content">
		<view class="card">
			<view class="currentPoint">
				当前积分
			</view>
			<view class="point">
				{{ userInfo.score }}
			</view>
			<view class="point-rule">
				<text @tap.stop="pointRule()">
					<uni-icons type="compose"></uni-icons>
					积分规则
				</text>

			</view>
		</view>
		<view class="point-list">
			<view class="title">
				积分记录
			</view>
			<scroll-view scroll-y class="list" refresher-enabled :refresher-triggered="refreshStatus"
				@refresherrefresh="refresh">
				<view class="item" v-for="item in list" :key="item.id">
					<view class="left">
						<view class="product-name">
							{{ item.otherinfo }}
						</view>
						<view class="date">
							{{ item.createtime }}
						</view>
					</view>
					<view class="right">
						<view class="product-point">
							<text v-if="item.item === 1">+</text>
							<text v-if="item.item === 2">-</text>
							<text v-if="item.item === 3">变更</text>
							{{ item.score }}
						</view>
						<view class="surplusPoint">
							积分剩余{{ item.lastscore }}
						</view>
					</view>
				</view>
				<view class="noData" v-if="!list.length">
					<image class="noDataImage" src="/static/iconfont/空订单.svg" mode=""></image>
				</view>
			</scroll-view>
		</view>
	</view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { scoreList } from "@/api/point.js"
import { getInfo } from "@/api/user.js"

const userInfo = reactive({})
const list = ref([])
const refreshStatus = ref(false)

// 下拉刷新
function refresh() {
	getData()
}
// 获取数据
async function getData() {
	refreshStatus.value = true
	let res = await scoreList({
		id: userInfo.id
	})
	if (res.code !== 200) return
	list.value = res.data
	refreshStatus.value = false
}
// 跳转到积分规则
function pointRule() {
	uni.navigateTo({
		url: `/pages/point/pointRule`
	})
}
// 获取用户信息
async function getUserInfo() {
	const userInfoData = uni.getStorageSync('userInfo')
	try {
		let res = await getInfo({
			id: userInfoData.id
		})
		if (res.code == 200) {
			Object.assign(userInfo, res.data)
		} else {
			Object.assign(userInfo, userInfoData)
		}
	} catch (error) {
		Object.assign(userInfo, userInfoData)
	}
	// console.log(userInfo);
}
getUserInfo()
// getData()
</script>

<style lang="less">
.content {
	min-height: 100vh;
	background-color: #eee;

	.card {
		background-color: white;
		padding: 20rpx;
		height: 200rpx;

		.currentPoint {
			text-align: center;
			margin-top: 20rpx;
		}

		.point {
			text-align: center;
			font-weight: 700;
			margin: 30rpx;
			color: orange;
		}

		.point-rule {
			text-align: end;
		}
	}

	.point-list {
		margin-top: 20rpx;

		.title {
			padding: 20rpx;
			height: 40rpx;
			line-height: 40rpx;
			font-weight: 700;
			background-color: white;
			border-bottom: solid 1rpx #eee;
		}

		.list {
			height: calc(100vh - 340rpx);

			.item {
				display: flex;
				padding: 20rpx;
				justify-content: space-between;
				background-color: white;
				border-bottom: solid #eee 1rpx;

				.left {
					width: 350rpx;

					.product-name {
						margin-bottom: 20rpx;
					}

					.date {
						font-size: 25rpx;
					}
				}

				.right {
					vertical-align: top;

					.product-point {
						text-align: end;
						margin-bottom: 20rpx;
					}
				}


			}

			.noData {
				width: calc(100%);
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
}
</style>
