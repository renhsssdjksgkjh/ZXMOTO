<template>
	<view>

		<view class="buttons">
			<view class="btn" @tap.stop="kefu()">
				<image class="iconfont" src="@/static/iconfont/客服.svg" alt="" />
			</view>
		</view>




		<!-- 客服 -->
		<uni-popup background-color="#eee" ref="popup" type="bottom" border-radius="10px 10px 0 0">
			<view class="popup">
				<view class="" @tap.stop="call" v-if="store.name">
					<image class="text-icon" src="@/static/images/call.png"></image>
					{{ customerServicePhone }} ( {{ store.name }} <span
						style="font-size: 20rpx;background-color:cornflowerblue;line-height: 20rpx;padding:2rpx 10rpx;height: 24rpx;border-radius: 8rpx;color: #eee;margin:0 6rpx;">{{
							store.distance }}km</span>
					)
				</view>
				<view class="" @tap.stop="call" v-else>
					<image class="text-icon" src="@/static/images/call.png"></image>
					{{ customerServicePhone }}
				</view>
				<view class="" @tap.stop="onLine">
					<image class="text-icon" src="@/static/images/chat.png"></image>
					在线客服
				</view>
			</view>
		</uni-popup>
	</view>
</template>

<script>
import { sysContentByField } from '@/api/set.js'
import { nearStore } from "@/api/store.js"
export default {
	name: "kefu",
	data() {
		return {
			longitude: '',
			latitude: '',
			posflag: false,
			store: [],
			customerServicePhone: "4008862661",
			kefuUrl: ''
		};
	},
	mounted() {
		this.getKefuUrl()
	},
	methods: {
		// 客服图标  async await
		async getPos() {
			var that = this;
			if (!that.posflag) {
				//获取位置
				const location = uni.getLocation({
					type: 'gcj02',
					success: function (res) {
						that.longitude = res.longitude
						that.latitude = res.latitude
						that.posflag = true
					},
					fail: function (err) { },
					async complete() {
						const storeRes = await nearStore({
							lon: that.longitude,
							lat: that.latitude
						});
						let store = storeRes.data.store
						that.customerServicePhone = store.phone
						that.store = store


						// uni.showModal({
						// 	title: '提示',
						// 	content: '最近门店：'+store.name+",距离为："+store.distance,
						// 	success: function (res) {
						// 		if (res.confirm) {
						// 			that.customerServicePhone = store.phone
						// 			console.log('用户点击确定');
						// 		} else if (res.cancel) {
						// 			console.log('用户点击取消');
						// 		}
						// 	}
						// });  
					}
				});
			} else {
				//已经获取了位置了

			}
		},
		delay(ms) {
			return new Promise(resolve => setTimeout(resolve, ms));
		},
		async kefu() {
			var that = this;
			await that.getPos();
			that.$refs.popup.open()
		},
		// 客服热线
		call() {
			let _this = this
			let tip_content = "";
			if (_this.store.name != "") {
				tip_content = _this.customerServicePhone + '(' + _this.store.name + ')'
			} else {
				tip_content = _this.customerServicePhone
			}

			uni.showModal({
				title: '客服热线',
				content: tip_content,
				confirmText: '拨打',
				success: (res) => {
					if (res.confirm) {
						uni.makePhoneCall({
							phoneNumber: _this.customerServicePhone
						})
					}
				}
			})
		},
		// 获取客服URL
		async getKefuUrl() {
			try {
				let res = await sysContentByField({ field: 'kefuUrl' })
				if (res.code === 200 && res.data) {
					this.kefuUrl = res.data
				}
			} catch (e) {
				console.error('获取客服URL失败:', e)
			}
		},
		// 在线客服
		onLine() {
			if (!this.kefuUrl) {
				uni.showToast({ title: '客服链接获取中，请稍后重试', icon: 'none' })
				this.getKefuUrl()
				return
			}
			uni.showModal({
				title: '在线客服',
				content: "是否进行在线聊天",
				success: (res) => {
					if (res.confirm) {
						wx.openCustomerServiceChat({
							corpId: 'wwffc5457e80fc8d6b',
							extInfo: {
								url: this.kefuUrl
							},
							success: (e) => {},
							fail: (err) => {}
						});
					}
				}
			})
		},
	}
}
</script>

<style>
.buttons {
	position: fixed;
	z-index: 2;
	bottom: calc(100rpx + env(safe-area-inset-bottom));
	right: 20rpx;
	display: flex;
	flex-direction: column;
}

.text-icon {
	width: 32rpx;
	height: 32rpx;
	margin-right: 10rpx;
}
</style>