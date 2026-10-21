<template>
	<view class="content">
		<swiper class="outerSwiper" :vertical="true" :disable-touch="!indexbottombox">
			<swiper-item class="outerSwiperItem">
				<swiper class="intimalSwiper" circular indicator-dots autoplay :interval="3000">
					<swiper-item class="intimalSwiperItem" v-for="item in swipers" :key="item.id">
						<image class="intimalSwiperImage" :src="item.headimgurl" @tap.stop="detail(item)">
						</image>
					</swiper-item>
				</swiper>
				<view class="learn_more" @tap.stop="goLearnMore">
					<text style="color: #fff; font-weight: 500;">{{'立即订购 >'}}</text>
				</view>
			</swiper-item>
			<swiper-item v-if="indexbottombox">
				<scroll-view scroll-y="true" style="height: 100vh;margin: 0;padding: 0;font-size: 0;">
					<u-parse :content="indexbottombox"></u-parse>
				</scroll-view>
			</swiper-item>
		</swiper>
		<privacy-popup ref="privacyComponent" position="center"></privacy-popup>
	</view>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { onShow, onShareAppMessage, onShareTimeline } from '@dcloudio/uni-app'
import { indexImgList, sysContentByField } from '@/api/set'
import uParse from '@/components/u-parse/u-parse.vue'

const swipers = ref([])
const indexbottombox = ref('')
// 缓存上次接口返回的原始数据，用于对比是否有变化
let lastImgRaw = ''
let lastBottomRaw = ''

// 跳转到商品详情
function detail(item) {
	if (item.gid) {
		uni.navigateTo({
			url: "/pages/products/detail?id=" + item.gid
		})
	}
}

// 获取数据（对比缓存，有变化才更新视图）
async function getData() {
	try {
		let res = await indexImgList()
		if (res.code === 200) {
			const raw = JSON.stringify(res.data.data)
			if (raw !== lastImgRaw) {
				lastImgRaw = raw
				swipers.value = res.data.data.map(item => ({
					...item,
					headimgurl: uni.$api + '/' + item.headimgurl
				}))
			}
		}
		let res2 = await sysContentByField({ field: 'indexbottombox' })
		if ((res2.code == 200 || res2.code == 1) && res2.data) {
			// 判断是否有实际内容（含图片或文字）
			const hasImg = /<img\s/i.test(res2.data)
			const plainText = res2.data.replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, '').trim()
			const raw2 = JSON.stringify(res2.data)
			if (raw2 !== lastBottomRaw) {
				lastBottomRaw = raw2
				indexbottombox.value = (plainText || hasImg) ? res2.data : ''
			}
		}
	} catch (error) {

	}
}

// 跳转到产品更多页面
function goLearnMore() {
	uni.navigateTo({
		url: "/pages/products/list"
	})
}

// 分享给朋友
onShareAppMessage(() => {
	return {
		title: '张雪机车',
		path: '/pages/index/index'
	}
})

// 分享到朋友圈
onShareTimeline(() => {
	return {
		title: '张雪机车',
		path: '/pages/index/index'
	}
})

onShow(() => {
	getData()
})

</script>

<style lang="less">
.content {
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;

	// 轮播图
	.outerSwiper {
		width: 100vw;
		// height: 100vh;
		min-height: 100vh;

		.outerSwiperItem {
			.intimalSwiper {
				width: 100vw;
				height: 100vh;

				.intimalSwiperItem {
					.intimalSwiperImage {
						width: 100%;
						height: 100%;
					}
				}
			}
		}

		// 立即订购
		.learn_more {
			position: absolute;
			bottom: 15vh;
			width: 50%;
			height: 50px;
			background-color: rgba(54, 54, 54, 0.4);
			border-radius: 10px;
			box-shadow: 1px;
			display: flex;
			justify-content: center;
			align-items: center;
			transform: translateX(50%);
		}
	}



	// 隐私政策
	.privacyPolicy {
		padding: 20rpx;

		view {
			font-size: 24rpx;
		}

		.title {
			color: blue;
		}

		.line {
			margin: 20rpx 0;
		}

		.buttonList {
			display: flex;
		}
	}
}
</style>
