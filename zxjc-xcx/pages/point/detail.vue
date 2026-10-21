<template>
	<view class="detail">
		<view class="">
			<image class="detail-image" :src="getFullPath(detail.img.thumbnail)" mode=""></image>
			<view class="detail-info">
				<view class="detail-name">
					{{ detail.name }}
				</view>
				<view class="detail-point">
					{{ detail.score }}<text>积分</text>
				</view>
			</view>
		</view>
		<view class="shop-detail">
			<view class="title">
				商品详情
			</view>
			<view v-html="detail.info"></view>
		</view>
		<button class="btn" :disabled="buttonStatus" :loading="buttonLoading" @tap.stop="exchange()">立即兑换</button>
	</view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { exchangeProduct } from "@/api/point.js"

const detail = reactive({})
const buttonLoading = ref(false)
const buttonStatus = ref(false)

// 兑换按钮
function exchange() {
	const userInfo = uni.getStorageSync('userInfo')
	if (!userInfo) {
		uni.showModal({
			title: '提示',
			content: '请先登录或注册后继续操作',
			confirmText: '去登录',
			cancelText: '取消',
			success: (res) => {
				if (res.confirm) {
					uni.navigateTo({
						url: '/pages/login/login'
					})
				}
			}
		})
	} else {
		let res = exchangeProduct({
			id: userInfo.id,
			spid: detail.id
		})
		if (res.code == 200) {
			uni.showToast({
				title: "兑换成功",
				icon: 'noen',
				success() {
					uni.navigateBack()
				}
			})
		} else {
			uni.showToast({
				title: '兑换失败',
				icon: 'none'
			})
		}
	}
}

onLoad((options) => {
	Object.assign(detail, JSON.parse(options.detail))
})
</script>

<style lang="less">
.detail {
	min-height: 100vh;
	background-color: #ececec;

	.detail-image {
		width: 100%;
	}

	.detail-info {
		background-color: white;
		padding: 20rpx;
		position: relative;

		.detail-name {
			margin-bottom: 20rpx;
			font-weight: 700;
		}

		.detail-point {
			color: yellow;

			text {
				color: #c6c6c6;
				font-size: 30rpx;
				margin-left: 10rpx;
			}
		}
	}

	.shop-detail {
		padding: 20rpx;
		margin: 20rpx 0;
		background-color: white;

		.title {
			margin-bottom: 20rpx;
			font-size: 40rpx;
			font-weight: 700;
		}
	}

	.btn {
		position: fixed;
		bottom: 20rpx;
		left: 50%;
		transform: translateX(-50%);
		width: 80%;
		height: 80rpx;
		line-height: 80rpx;
		border-radius: 80rpx;
		background-color: yellow;
		color: white;
	}
}
</style>