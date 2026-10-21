<template>
	<view class="test-drive-container">
		<view class="record">
			<button size="mini" @tap.stop="record">预约试驾记录</button>
		</view>
		<form @submit="handleSubmit">
			<!-- 预约车型 -->
			<!-- <view class="form-item">
				<text class="label required">预约车名</text>
				<input class="input" type="text" v-model="formData.carName" disabled />
			</view> -->
			<!-- 门店选择 -->
			<view class="form-item">
				<text class="label required">预约车名</text>
				<picker class="picker" mode="selector" :range="carList" range-key="name" @change="handleCarChange">
					<view class="picker-value">
						{{ formData.carName || '请选择车辆' }}
					</view>
				</picker>
			</view>
			<!-- 预约颜色 -->
			<!-- <view class="form-item">
				<text class="label required">预约配置</text>
				<input class="input" type="text" v-model="formData.versionName" disabled />
			</view> -->
						<view class="form-item">
				<text class="label required">预约配置</text>
				<picker class="picker" mode="selector" :range="carConfigList" range-key="name" @change="handleCarConfigChange">
					<view class="picker-value">
						{{ formData.versionName || '请选择配置' }}
					</view>
				</picker>
			</view>

			<!-- 称呼 -->
			<view class="form-item">
				<text class="label required">您的姓名</text>
				<input class="input" type="text" v-model="formData.userName" placeholder="请输入您的姓名" />
			</view>

			<!-- 城市选择 -->
			<!-- <view class="form-item">
				<text class="label required">您的城市</text>
				<picker class="picker" mode="selector" :range="cityList" range-key="name" @change="handleCityChange">
					<view class="picker-value">
						{{ formData.city ? formData.city.name : '请选择城市' }}
					</view>
				</picker>
			</view> -->

			<!-- 门店选择 -->
			<view class="form-item">
				<text class="label required">门店选择</text>
				<picker class="picker" :range="range" mode="multiSelector" @change="handleStoreChange" @columnchange="columnchange">
					<view class="picker-value">
						{{ formData.storeId ? formData.storeName : '请选择门店' }}
					</view>
				</picker>
			</view>

			<!-- 意向时间 -->
			<view class="form-item">
				<text class="label required">意向时间</text>
				<picker class="picker" mode="date" :start="startDate" :end="endDate" @change="handleDateChange">
					<view class="picker-value">
						{{ formData.date || '请选择意向时间' }}
					</view>
				</picker>
			</view>

			<!-- 联系方式 -->
			<view class="form-item">
				<text class="label required">联系方式</text>
				<input class="input" type="number" v-model="formData.phone" placeholder="请输入手机号码" maxlength="11" />
			</view>

			<!-- 提交按钮 -->
			<button class="submit-btn" form-type="submit">提交预约</button>
		</form>
	</view>
</template>

<script>
import { productsDetail,getAllProductLsit } from "@/api/products.js"
import { addOrder } from "@/api/testDrive.js"
import { storeList,nearStore } from "@/api/store.js" 
export default {
	data() {
		return {
			formData: {
				id: "",
				carName: '',
				versionName: "",
				userName: '',
				storeName: '',
				storeId: '',
				date: '',
				phone: ''
			},
			carList:[],
			carNameList:[],//车名列表
			carConfigLsit:[],//车配置列表
			
			userInfo: {},
			storeData: [],
			provinceList: [],
			storesList: [],
			range: [[], []],
			// startDate: '',
			// endDate: ''
		}
	},
	onLoad(options) {
		// 设置预约车型
		if (options) {
			this.getData(options.id, options.versionId)
		}

		this.userInfo = uni.getStorageSync('userInfo')

		// 提前获取门店列表
		this.getStoreData()

		// 设置日期范围
		const now = new Date()
		this.startDate = this.formatDate(now)

		const maxDate = new Date()
		maxDate.setMonth(maxDate.getMonth() + 3)
		this.endDate = this.formatDate(maxDate)
	},
	methods: {
		// 跳转到记录
		record() {
			uni.navigateTo({
				url: `/pages/testDrive/list`
			})
		},

		// 获取数据
		async getData(id, versionId) {
			// 获取表单数据
			let res = await getAllProductLsit()

			if (res.code !== 200) {
				uni.showToast({
					title: '获取详情失败',
					icon: 'none'
				})
			}
			// this.carList = res.data.map((item)=>{
			// 	if(item.allowdrive==1) return item
			// })
			this.carList = res.data.filter(item=>item.allowdrive==1)
			console.log(this.carList)
			this.carNameList = this.carList.map((item)=>item.name)
			console.log(this.carNameList)
			// let detail = detailRes.data
			// this.formData.carName = detail.name
			// detail.price_info.forEach(item => {
			// 	if (item.id == versionId) {
			// 		this.formData.versionName = item.name
			// 	}
			// });
			// this.formData.id = id
			// this.formData.userName = this.userInfo.realname ? this.userInfo.realname : ""
			// this.formData.phone = this.userInfo.phone

			},

		// 获取门店列表（独立方法，提前调用）
		async getStoreData() {
			let storeRes = await storeList({})
			if (storeRes.code !== 200) {
				uni.showToast({
					title: '获取门店列表失败',
					icon: 'none'
				})
				return
			}
			this.storeData = storeRes.data
			this.provinceList = [...new Set(this.storeData.map(item => item.province))]
			if (this.provinceList.length > 0) {
				this.triggerStoreData(this.provinceList[0])
				this.range = [this.provinceList, this.storesList]
			}

			let that = this
			uni.getLocation({
				type: 'gcj02',
				success: async function (res) {
					try {
						const storeRes = await nearStore({
							lon: res.longitude,
							lat: res.latitude
						});
						if (storeRes.code === 200 && storeRes.data.store) {
							let store = storeRes.data.store
							that.formData.storeId = store.id
							that.formData.storeName = store.name
						}
					} catch (error) {
						console.error('获取最近门店失败:', error)
					}
				}
			});
		},

		// 根据索引去修改选中信息，以及配置选择carConfigList
		handleCarChange(e){
			this.formData.id = this.carList[e.detail.value].id
			this.carConfigList = this.carList[e.detail.value].price_info
			this.formData.carName = this.carList[e.detail.value].name
		},
		//配置改变
		handleCarConfigChange(e){
			this.formData.versionName = this.carConfigList[e.detail.value].name
		},

		handleCityChange(e) {
			const index = e.detail.value
			this.formData.city = this.cityList[index]
			this.formData.store = null
			// 更新门店列表
			this.storeList = this.storeListMap[this.formData.city.id] || []
		},

		// 切换门店数据
		triggerStoreData(value) {
			this.storesList = this.storeData.filter(item => item.province == value).map(item => item.name)
			this.range[1] = this.storesList
		},

		// 省份列切换
		columnchange(e) {
			if (!e.detail.column) {
				this.triggerStoreData(this.provinceList[e.detail.value])
			}
		},

		handleStoreChange(e) {
			this.formData.storeName = this.storesList[e.detail.value[1]]
			const matchedStore = this.storeData.filter(item => item.name == this.formData.storeName)[0]
			if (matchedStore) {
				this.formData.storeId = matchedStore.id
			}
		},

		handleDateChange(e) {
			this.formData.date = e.detail.value
		},

		formatDate(date) {
			const year = date.getFullYear()
			const month = String(date.getMonth() + 1).padStart(2, '0')
			const day = String(date.getDate()).padStart(2, '0')
			return `${year}-${month}-${day}`
		},

		async handleSubmit() {
			// 表单验证
			console.log(this.formData);
			if (!this.formData.userName.trim()) {
				uni.showToast({
					title: '请输入您的称呼',
					icon: 'none'
				})
				return
			}
			// if (!this.formData.city) {
			// 	uni.showToast({
			// 		title: '请选择城市',
			// 		icon: 'none'
			// 	})
			// 	return
			// }
			if (!this.formData.storeId || !this.formData.storeName) {
				uni.showToast({
					title: '请选择门店',
					icon: 'none'
				})
				return
			}
			if (!this.formData.date) {
				uni.showToast({
					title: '请选择意向时间',
					icon: 'none'
				})
				return
			}
			if (!/^1[3-9]\d{9}$/.test(this.formData.phone)) {
				uni.showToast({
					title: '请输入正确的手机号码',
					icon: 'none'
				})
				return
			}

			// TODO: 提交预约信息到服务器
			console.log('预约信息：', this.formData)

			if (this.userInfo) {
				let res = await addOrder({
					id: this.userInfo.id,
					nickname: this.formData.userName,
					phone: this.formData.phone,
					storeid: this.formData.storeId,
					carinfo: this.formData.carName + this.formData.versionName,
					goodsid: this.formData.id,
					date: this.formData.date,
				})
				if (res.code === 200) {
					uni.navigateTo({
						url: `/pages/testDrive/list`
					})
				} else {
					uni.showToast({
						title: '预约失败',
						icon: 'none'
					})
					return
				}
			}
		}
	}
}
</script>

<style>
.record {
	text-align: end;
	margin-bottom: 20rpx;
	font-size: 30rpx;
}
.test-drive-container {
	padding: 30rpx;
}

.form-item {
	margin-bottom: 30rpx;

}

.label {
	display: block;
	font-size: 28rpx;
	color: #333;
	margin-bottom: 10rpx;
}

.required::before {
	content: '*';
	color: #ff4d4f;
	margin-right: 4rpx;
}

.input {
	width: calc(100% - 20rpx);
	height: 80rpx;
	background-color: #f8f8f8;
	border-radius: 8rpx;
	padding-left: 20rpx;
	font-size: 28rpx;
}

.picker {
	width: 100%;
	height: 80rpx;
	background-color: #f8f8f8;
	border-radius: 8rpx;
}

.picker-value {
	height: 80rpx;
	line-height: 80rpx;
	padding: 0 20rpx;
	font-size: 32rpx;
	color: #333;
}

.submit-btn {
	width: 100%;
	height: 88rpx;
	line-height: 88rpx;
	background-color: #5881bc;
	color: #ffffff;
	font-size: 32rpx;
	border-radius: 44rpx;
	margin-top: 60rpx;
}

.submit-btn:active {
	opacity: 0.8;
}
</style>
