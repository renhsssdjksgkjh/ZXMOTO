<template>
	<view class="content">
		<view class="pointCard">
			<view class="pointCard-left">
				<view class="">
					可用积分
					<view class="canPoint">
						{{ userInfo.score }}
					</view>
				</view>
				<view class="">
					<text @tap.stop="myPoint">积分明细</text>
					<text class="line"></text>
					<text @tap.stop="exchange">兑换记录</text>
				</view>
			</view>
			<view class="logo">
				<image src="@/static/images/logo.png" mode=""></image>
			</view>
		</view>
		<view class="main">
			<view class="search-bar">
				<view class="search-input-wrap">
					<text class="iconfont icon-search"></text>
					<input type="text" class="search-input" v-model="searchContent" placeholder="搜索商品"
						@confirm="handleSearch" />
				</view>
			</view>
			<scroll-view class="tab-list" :scroll-x="true" :show-scrollbar="false">
				<view :class="currentTab == item.id ? 'tab-item current' : 'tab-item'" v-for="item in tabList"
					:key="item.id" @tap.stop="triggerTab(item)">
					{{ item.catename }}
				</view>
			</scroll-view>
			<view class="productList">
				<uni-card class="productItem" v-for="item in productList" :key="item.id">
					<image class="product-image" v-if="item.img" :src="item.img.thumbnail" mode=""></image>
					<image class="product-image" v-else src="/static/images/logo.png" mode=""></image>
					<view class="">
						{{ item.name }}
					</view>
					<view class="product-point">
						{{ item.score }}<text>积分</text>
					</view>
					<button class="btn" size="mini" @tap.stop="navigateTo(item)">
						<text style="font-size: 20rpx;">兑换</text>
					</button>
				</uni-card>
			</view>
			<image v-if="!productList.length" style="margin: 0 auto;display: block;" src="/static/iconfont/空订单.svg"></image>
		</view>
	</view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad, onReachBottom } from '@dcloudio/uni-app'
import { cateList, productsList } from "@/api/point.js"
import { getInfo } from "@/api/user.js"

const userInfo = reactive({})
const tabList = ref([])
const currentTab = ref(1)
const productList = ref([])
const searchContent = ref('')
const noreadid = ref([])
const loadStatus = ref("nomore")

function handleSearch() {
	getData()
}
// 切换tab
function triggerTab(value) {
	currentTab.value = value.id
	noreadid.value = []
	getData()
}
function loadMore() {
	loadStatus.value = "loading"
	setTimeout(() => {
		loadStatus.value = "nomore"
	}, 1000)
}
// 积分明细
function myPoint() {
	uni.navigateTo({
		url: `/pages/point/myPoint`
	})
}
// 兑换记录
function exchange() {
	uni.navigateTo({
		url: `/pages/point/exchange/index`
	})
}

// 去兑换
function navigateTo(value) {
	let str = JSON.stringify(value)
	uni.navigateTo({
		url: `/pages/point/detail?detail=` + str
	})
}
// 获取用户信息
async function getUserInfo() {
	let userInfoData = uni.getStorageSync('userInfo')
	try {
		let res = await getInfo({
			id: userInfoData.id
		})
		if (res.code !== 200) return
		Object.assign(userInfo, res.data)
	} catch (error) {
		Object.assign(userInfo, userInfoData)
	}
}
// 获取分类信息
async function getCateData() {
	let res = await cateList()
	if (res.code !== 200) return
	tabList.value = res.data
}
// 获取产品
async function getData() {
	let res = await productsList({
		cateid: currentTab.value,
		noreadid: noreadid.value.join(','),
		keyword: searchContent.value
	})
	if (res.code !== 200) return
	for (let i = 0; i < res.data.length; i++) {
		noreadid.value.push(res.data[i].id)
	}
	productList.value = productList.value.concat(res.data.map(item => ({
		...item,
		img: item.img && item.img.thumbnail ? {
			...item.img,
			thumbnail: uni.$api + '/' + item.img.thumbnail
		} : item.img || {}
	})))
}

onReachBottom(() => {
	loadMore()
})

onLoad(async () => {
	await getUserInfo()
	await getCateData()
	await getData()
})
</script>

<style lang="less">
.content {
	min-height: 100vh;
	background-color: #ececec;

	.pointCard {
		display: flex;
		justify-content: space-between;
		padding: 20rpx;
		background-color: white;

		.pointCard-left {
			display: flex;
			flex-direction: column;
			justify-content: space-between;

			.canPoint {
				font-weight: 700;
				font-size: 40rpx;
			}

			.line {
				margin: 0 20rpx;
				border: solid 1rpx #c6c6c6;
			}
		}

		.logo {

			image {
				width: 200rpx;
				height: 200rpx;
			}
		}
	}

	.main {
		margin-top: 20rpx;
		padding: 20rpx;
		background-color: white;

		.search-bar {
			padding: 20rpx;
			background-color: #ffffff;
			position: sticky;
			top: 0;
			z-index: 100;

			.search-input-wrap {
				display: flex;
				align-items: center;
				background-color: #ececec;
				padding: 10rpx 20rpx;
				border-radius: 30rpx;

				.icon-search {
					font-size: 28rpx;
					color: #c6c6c6;
					margin-right: 10rpx;
				}

				.search-input {
					flex: 1;
					height: 60rpx;
					font-size: 28rpx;
				}
			}
		}

		.tab-list {
			flex-direction: row;
			white-space: nowrap;
			margin: 20rpx 0;
			text-align: center;

			.tab-item {
				width: calc(100% / 3);
				display: inline-block;

				&.current {
					color: #5881bc;
				}
			}
		}

		.productList {
			display: flex;
			flex-wrap: wrap;

			.productItem {
				width: 50%;
				border-radius: 20rpx;
				margin-bottom: 20rpx;
				position: relative;

				.product-image {
					width: 200rpx;
					height: 200rpx;
				}

				.product-point {
					color: orange;

					text {
						color: #ccc;
						font-size: 24rpx;
						margin-left: 10rpx;
					}
				}

				.btn {
					position: absolute;
					right: 10rpx;
					bottom: 10rpx;
					border-radius: 40rpx;
					background-color: blue;
					color: white;
				}
			}
		}
	}
}
</style>