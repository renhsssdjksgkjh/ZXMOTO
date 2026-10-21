<template>
    <view class="learn-more">
        <!-- 型号选择 -->
        <scroll-view scroll-x class="modelScroll" v-if="sortList.length">
            <view class="models">
                <view v-for="(item, index) in sortList" :key="index" class="model"
                    :class="{ 'active': currentSort == item.id }" @tap.stop="sortChange(item)">
                    {{ item.catename }}
                </view>
            </view>
        </scroll-view>
        <!-- 机车列表 -->
        <scroll-view scroll-y class="carScroll">
            <view class="cars">
                <view v-for="(car, index) in carList" :key="index" class="car" :class="{ 'active': currentCar === car.id }"
                    @tap="carChange(car.id)">
                    <view class="name">{{ car.name }}</view>
                    <view class="image" >
                        <!-- <image mode="widthFix" :src="car.imgs[0].url"></image>
                          -->
                        <image class="imgHeight" :src="car.coverImg || '/static/images/logo.png'"></image>

                    </view>
                    <image class="icon" src="@/static/iconfont/右箭头.svg"></image>
                </view>
            </view>
        </scroll-view>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { productsList, cateList, productsDetail, panicBuy } from '@/api/products.js'
const sortList = ref([])
const currentSort = ref('')
const carList = ref([])
const currentCar = ref("")
// 存储每个商品的防刷状态
const panicBuyLoadingMap = ref({})

// 点击机车
async function carChange(id) {
    try {
        // 获取产品详情，检查是否有可选颜色和版本
        let detailRes = await productsDetail({
            pid: id
        })
        
        if (detailRes.code === 200) {
            const detail = detailRes.data
            const hasColorOptions = detail.price_info && detail.price_info.length > 0
            const hasVersionOptions = hasColorOptions && detail.price_info.some(color => 
                color.version && color.version.length > 0
            )
            
            if (detail.type === 4) {
                // 秒杀券类型：执行秒杀抢单
                await handlePanicBuy(detail.id)
            } else {
                // 无颜色且无商品描述 → 直接下单；有颜色或有描述 → 进详情页
                const hasDescription = detail.info && detail.info.trim().length > 0
                if (!hasColorOptions && !hasVersionOptions && !hasDescription) {
                    let submitData = {
                        id: id,
                        color: ''
                    }
                    uni.navigateTo({
                        url: `/pages/products/order?data=${JSON.stringify(submitData)}`
                    })
                } else {
                    uni.navigateTo({
                        url: "/pages/products/detail?id=" + id
                    })
                }
            }

        } else {
            // 获取产品详情失败，默认跳转到详情页面
            uni.navigateTo({
                url: "/pages/products/detail?id=" + id
            })
        }
    } catch (error) {
        console.error('获取产品详情失败:', error)
        // 出错时默认跳转到详情页面
        uni.navigateTo({
            url: "/pages/products/detail?id=" + id
        })
    }
}

// 处理秒杀抢单
async function handlePanicBuy(goodId) {
    if (panicBuyLoadingMap.value[goodId]) return // 该商品正在抢购，直接拦截
    panicBuyLoadingMap.value[goodId] = true

    try {
        const userInfo = uni.getStorageSync('userInfo')
        if (!userInfo) {
            uni.showModal({
                title: '提示',
                content: '请先登录后继续操作',
                confirmText: '去登录',
                success: (res) => {
                    if (res.confirm) {
                        uni.navigateTo({
                            url: '/pages/login/index'
                        })
                    }
                }
            })
            return
        }

        // 调用秒杀抢单接口
        const panicBuyRes = await panicBuy({
            userId: userInfo.id,
            cateId: currentSort.value,
            goodId: goodId
        })
        
        // 根据后端返回的 msg 判定是否可进入下单页
        if (panicBuyRes && panicBuyRes.msg === '抢购成功！') {
            // 获取panicBuy接口返回的id值，作为cId传递给其他接口
             const panicBuyId = panicBuyRes?.data?.data?.id || ''
                        
            
            let submitData = {
                id: goodId,
                color: '',
                // isPanicBuy: true, // 标识为秒杀订单
                type: 4,          // 用 type 标识秒杀订单
                cId: panicBuyId, // 将panicBuy接口返回的id作为cId传递
                remaining: panicBuyRes?.data?.remaining ?? null,
                total: panicBuyRes?.data?.total ?? null
            }
            
            
            
            uni.navigateTo({
                url: `/pages/products/order?data=${JSON.stringify(submitData)}`
            })
        } else {
            uni.showModal({
                title: '提示',
                content: panicBuyRes?.msg || '已告罄',
                showCancel: false,
                confirmText: '返回',
                success: (res) => {
                    if (res.confirm) {
                        // 用户点击返回，停留在当前页面
                    }
                }
            })
        }
    } catch (error) {
        console.error('秒杀抢单失败:', error)
        // 出错时显示后端信息或默认文案
        uni.showModal({
            title: '提示',
            content: '已告罄',
            showCancel: false,
            confirmText: '返回',
            success: (res) => {
                if (res.confirm) {
                    // 用户点击返回，停留在当前页面
                }
            }
        })
    }
}

// 切换分类
function sortChange(sort) {
    currentSort.value = sort.id
    currentCar.value = ''
    getData()
}
// 获取机车分类数据
async function getSort() {
    let cateRes = await cateList()
    if (cateRes.code == 200) {
        sortList.value = cateRes.data
    }
    if (sortList.value.length) currentSort.value = sortList.value[0].id
}
// 获取机车数据
async function getData() {
    let listRes = await productsList({
        type: 1,
        cateid: currentSort.value
    })
    if (listRes.code == 200) {   
        carList.value = listRes.data.map(item => {
            // 处理默认图片URL
            let defaultImgs = item.imgs ? item.imgs.map(img => ({
                ...img,
                url: uni.$api + '/' + img.url
            })) : []

            // 优先使用第一个颜色的图片作为封面
            let coverImg = ''
            if (item.price_info && item.price_info.length > 0 && item.price_info[0].img && item.price_info[0].img.url) {
                coverImg = uni.$api + '/' + item.price_info[0].img.url
            } else if (defaultImgs.length > 0 && defaultImgs[0].url) {
                coverImg = defaultImgs[0].url
            } else if (item.type === 4 && item.info) {
                // 秒杀券类型：从富文本中提取图片
                const imgMatch = item.info.match(/<img[^>]+src=["']([^"']+)["'][^>]*>/i)
                if (imgMatch && imgMatch[1]) {
                    coverImg = imgMatch[1]
                }
            }

            return {
                ...item,
                imgs: defaultImgs,
                coverImg: coverImg
            }
        })
    }
}

onShow(async () => {
    // 页面显示时重置所有商品的防刷状态
    panicBuyLoadingMap.value = {}
    await getSort()
    await getData()
})
</script>

<style lang="less">
.learn-more {
    padding: 30rpx;
    // min-height: calc(100vh - 60rpx);
    min-height: calc(100vh - 60rpx);
    background-color: #ececec;
    display: flex;
    flex-direction: column;

    .modelScroll {
        white-space: nowrap;
        // margin-bottom: 30rpx;

        .models {
            display: flex;
            padding: 20rpx;

            .model {
                min-width: 160rpx;
                height: 70rpx;
                line-height: 70rpx;
                text-align: center;
                margin-right: 20rpx;
                padding: 0 30rpx;
                background-color: #c6c6c6;
                border-radius: 10rpx;
                font-size: 28rpx;
                color: #333;
                transition: all 0.3s ease;

                &.active {
                    background-color: #547cb0;
                    color: #ffffff;
                    box-shadow: 0 2rpx 8rpx rgba(0, 122, 255, 0.3);
                }
            }

        }
    }

    .carScroll {
        height: calc(100vh);
        margin-bottom: 10rpx;

        .cars {
            .car {
                padding: 20rpx;
                border-radius: 20rpx;
                background-color: #fff;
                position: relative;
                margin-bottom: 10rpx;
				height: 600rpx;

                &.active {
                    border: solid 1px #547cb0;
                }

                &:last-child {
                    margin-bottom: 0;
                }

                .name {
                    width: 60%;
                    height: 40rpx;
                    line-height: 40rpx;
                    padding: 10rpx 20rpx;
                    font-size: 28rpx;
                    position: absolute;
                    top: 20rpx;
                    left: 0;
                    background: linear-gradient(to right, #547caf, #fff);
                    color: #fff;
                }

                .image {
                    margin-top: 60rpx;
					.imgHeight {
						margin-top: 10rpx;
						height: 444rpx;
						width: 600rpx;
						border-radius: 10rpx;
					}
                }
				

                .icon {
                    position: absolute;
                    right: 40rpx;
                    bottom: 40rpx;
                    width: 50rpx;
                    height: 50rpx;
                }
            }
        }
    }
}
</style>
