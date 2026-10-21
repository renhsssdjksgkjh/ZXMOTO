<template>
    <view class="detail">
        <!-- 轮播图 -->
        <!-- goodsData：轮播图数据  @setShowVideo：视频按钮点击事件 -->
        <!-- <cc-videoSwiper :goodsData="goodsData" @setShowVideo="setShowVideo"></cc-videoSwiper> -->

        <!-- 预览视频弹窗  @touchmove.stop.prevent="ondefault"-->
        <!-- <view class="mask" v-if="showVideo == true" @click="hideShow">
			<view class="close">
				<image src="@/static/images/close.png"></image>
			</view>
		</view> -->
        <!-- <view class="previewvideo" v-if="showVideo == true">
			<view class="videos">
				<video class="nowvideos" id="nowVideo" v-if="showVideo == true" :src="goodsData.videos"
					:autoplay="showVideo" :show-center-play-btn="true" :show-mute-btn="true"
					:show-fullscreen-btn="false"></video>
			</view>
		</view> -->
        <!-- 用来承载H5预览视频的 -->
        <!-- <view style="position: absolute;top: -999upx;left: -999upx;">
			<video ref="newVideo" id="newVideo" :src="goodsData.videos" :autoplay="showVideo" :show-center-play-btn="false"
				:show-mute-btn="true" :show-fullscreen-btn="false" @fullscreenchange="hideShow"></video>
		</view> -->

        <!-- 大图显示 -->
        <view class="imageBox" v-if="currentImage">
            <image mode="widthFix" style="width: 100%;" :src="currentImage"></image>
        </view>

        <!-- 颜色选择 -->
        <view class="colorList" v-if="colorList.length">
            <view class="title">可选颜色:</view>
            <scroll-view scroll-x class="color-select">
                <view class="colors">
                    <view v-for="color in colorList" :key="color.id" class="color"
                        :class="{ 'active': currentColor === color.id, 'sold-out': isColorSoldOut(color) }"
                        @tap="!isColorSoldOut(color) && colorChange(color)">
                        <image class="image" mode="widthFix" :src="color.img.url"></image>
                        <view class="name">
                            {{ color.name }}<text v-if="getColorTagText(color)">{{ getColorTagText(color) }}</text>
                        </view>
                    </view>
                </view>
            </scroll-view>
        </view>

        <!-- 添加件 -->
        <view class="versionList" v-if="addNameList.length" v-for="(add, addIndex) in addNameList" :key="addIndex">
            <view class="title">可选{{ add }}:</view>
            <view class="versions">
                <view class="version" v-for="addItem in addList[addIndex]" :key="addItem.id"
                    :class="{ 'active': currentAdd[addIndex] == addItem.id }"
                    @tap.stop="addChange(addItem.id, addIndex)">
                    <view class="name">{{ addItem.name }}</view>
                    <view class="price">+￥{{ Number(addItem.addpay).toFixed(2) }}</view>
                </view>
            </view>
        </view>

        <!-- 版本选择 -->
        <view class="versionList" v-if="versionList.length">
            <view class="title">可选版本:</view>
            <view class="versions">
                <view class="version" v-for="version in versionList" :key="version.id"
                    :class="{ 'active': currentVersion == version.id }" @tap.stop="versionChange(version)">
                    <view class="name">{{ version.name }}</view>
                    <view class="price" v-if="detail.showprice">￥{{ computePrice(version.price) }}</view>
                    <view class="price" v-else>￥ 待定</view>
                </view>
            </view>
        </view>


        <view class="info" v-if="detail.info">
            <view class="title">产品特性:</view>
            <u-parse :content="detail.info"></u-parse>
        </view>

        <!-- <view class="btn">
            <button class="submit" @tap.stop="submit">立即下单</button>
        </view> -->
        <!-- 下单按钮 -->
        <view class="btn">
            <button class="submit" :disabled="btnDisabled || isSoldOut" :class="{ 'sold-out': isSoldOut }"
                @tap.stop="submit">
                {{ isSoldOut ? '已售罄' : (btnDisabled ? '处理中...' : '立即下单') }}
            </button>
        </view>

    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad, onShow } from '@dcloudio/uni-app'
import { productsDetail, panicBuy, cateList } from "@/api/products.js"
import {
    judgeStoreStatus,
    checkParameter
} from "@/api/order.js";
import uParse from '@/components/u-parse/u-parse.vue'


const pageTitle = ref('')
const detail = reactive({})
const id = ref('')
const colorList = ref([])
const currentImage = ref('')
const currentColor = ref('')
const addNameList = ref([])
const addList = ref([])
const currentAdd = ref([])
const currentVersion = ref('')
const versionList = ref([])
const currentPrice = ref('')
const couponCateId = ref('')
const btnDisabled = ref(false)
const isSoldOut = ref(false)

function getLeftStockNumber(color) {
    const raw = color?.left_stock
    if (raw === '无限制') return Infinity
    const str = (raw ?? '').toString().trim()
    const num = Number(str)
    return Number.isFinite(num) ? num : NaN
}

function getColorTagText(color) {
    const left = getLeftStockNumber(color)
    if (!Number.isFinite(left)) return ''
    if (left <= 0) return '（售罄）'
    return ''
}

function isColorSoldOut(color) {
    return getColorTagText(color) !== ''
}

// 通过分类列表识别“核销券”的 cateid
async function getCouponCateId() {
    try {
        const res = await cateList()
        if (res && res.code === 200 && Array.isArray(res.data)) {
            const coupon = res.data.find(item => item.catename === '核销券')
            couponCateId.value = coupon ? coupon.id : ''
        }
    } catch (e) {
        couponCateId.value = ''
    }
}

// 下单（支持核销券-秒杀）
async function submit() {
    if (btnDisabled.value) return  // 已禁用就直接 return
    if (isSoldOut.value) return
    if (versionList.value.length && !currentVersion.value) {
        currentVersion.value = versionList.value[0].id;
    }

    btnDisabled.value = true  // 禁用按钮，防止二次点击

    try {
        const userInfo = uni.getStorageSync('userInfo')
        if (!userInfo) {
            return uni.showModal({
                title: '提示',
                content: '请先登录或注册后继续操作',
                confirmText: '去登录',
                cancelText: '取消',
                success: (res) => {
                    if (res.confirm) {
                        uni.navigateTo({
                            url: '/pages/login/index'
                        })
                    }
                }
            })
        }
        let versionObj = {}
        if (versionList.value.length) {
            if (!currentVersion.value) {
                return uni.showToast({
                    title: '请选择版本',
                    icon: 'none',
                })
            }
            versionObj = versionList.value.filter(item => item.id == currentVersion.value)[0]
        }
        let addArr = []
        if (addNameList.value.length) {
            for (let i = 0; i < addNameList.value.length; i++) {
                if (!currentAdd.value[i]) {
                    return uni.showToast({
                        title: `请选择${addNameList.value[i]}`,
                        icon: 'none'
                    })
                }
                addArr.push(addList.value[i].filter(item => item.id == currentAdd.value[i])[0])
            }

        }


        // 通过 type 判断是否核销券
        if (detail.type === 4) {
            try {
                const panicBuyRes = await panicBuy({
                    userId: userInfo.id,
                    cateId: detail.cateid,
                    goodId: id.value
                })
                if (panicBuyRes.msg === '抢购成功！') {
                    const submitData = {
                        id: id.value,
                        color: currentColor.value || '',
                        isPanicBuy: true, // 手动传一个标记
                        cId: panicBuyRes?.data?.data?.id || '',
                        remaining: panicBuyRes?.data?.remaining ?? null,
                        total: panicBuyRes?.data?.total ?? null,
                        ...(Object.keys(versionObj).length ? { versionData: versionObj } : {}),
                        ...(addArr.length ? { addData: addArr } : {})
                    }
                    return uni.navigateTo({
                        url: `/pages/products/order?data=${JSON.stringify(submitData)}`
                    })
                } else {
                    btnDisabled.value = false
                    return uni.showModal({
                        title: '提示',
                        content: panicBuyRes?.msg || '已告罄',
                        showCancel: false,
                        confirmText: '返回'
                    })
                }
            } catch (error) {
                btnDisabled.value = false
                return uni.showModal({
                    title: '提示',
                    content: '已告罄',
                    showCancel: false,
                    confirmText: '返回'
                })
            }
        }

        // 普通下单
        const submitData = {
            id: id.value,
            color: currentColor.value || ''
        }
        //校验参数是否合法
        const checkRes = await checkParameter({
            goodsId: submitData.id,
            priceId: submitData.color,
            Versionids: currentVersion.value
        })
        ////参数是否合法
        if (checkRes.code != 200) {
            uni.showToast({
                title: checkRes.msg || "参数不合法",
                icon: 'none',
            })
            btnDisabled.value = false
            return;
        }
        //判断库存
        const storeStatusRes = await judgeStoreStatus({
            goodsId: submitData.id,
            priceId: submitData.color,
            Versionids: currentVersion.value
        })


        //判断库存
        if (storeStatusRes.code != 200) {
            uni.showToast({
                title: storeStatusRes.msg || "库存不足",
                icon: 'none',
            })
            btnDisabled.value = false
            return;
        }

        if (Object.keys(versionObj).length) submitData['versionData'] = versionObj
        if (addArr.length) submitData['addData'] = addArr
        uni.navigateTo({
            url: `/pages/products/order?data=${JSON.stringify(submitData)}`
        })
        // 最终 navigateTo 时不需要立刻恢复按钮，因为已经跳转了
        // 如果需要在本页操作失败时恢复按钮，就 catch 里恢复
    } catch (error) {
        btnDisabled.value = false
    }
}

// 添加件改变
function addChange(id, index) {
    currentAdd.value.splice(index, 1, id)
}

// 版本选择
function versionChange(version) {
    currentVersion.value = version.id
    if (version?.img?.url) currentImage.value = uni.$api + '/' + version.img.url
}

// 计算总价
function computePrice(versionPrice) {
    let price = 0
    for (let i = 0; i < addNameList.value.length; i++) {
        const matched = addList.value[i]?.filter(item => item.id == currentAdd.value[i])?.[0]
        if (matched) {
            price += Number(matched.addpay)
        }
    }
    return (Number(versionPrice) + Number(price)).toFixed(2)
}

// 颜色改变
function colorChange(color) {
    currentColor.value = color.id
    currentVersion.value = ''
    currentAdd.value = []
    currentPrice.value = color.price
    // 基于 left_stock 判断售罄（'无限制' 表示不限库存）
    isSoldOut.value = isColorSoldOut(color)
    // console.log(color.version)
    versionList.value = color.version
    if (versionList.value.length) {
        // 只选中第一个版本，不更新图片
        currentVersion.value = color.version[0].id
    }
    addNameList.value = [...new Set(color.addition.map(item => (item.cate)))]
    for (let i = 0; i < addNameList.value.length; i++) {
        addList.value[i] = color.addition.filter(item => item.cate == addNameList.value[i] && item.status == 1)
        if (addList.value[i].length > 0) {
            addChange(addList.value[i][0].id, i)
        }
    }
    // 颜色图片优先，切换颜色时始终显示颜色的图片
    if (color?.img?.url) currentImage.value = color.img.url
}

// 获取数据
async function getData(id) {
    try {
        let res = await productsDetail({
            pid: id
        })
        if (res.code == 200) {
            Object.assign(detail, res.data)
            colorList.value = detail.price_info.map(item => ({
                ...item,
                img: (item.img && item.img.url) ? {
                    ...item.img,
                    url: uni.$api + '/' + item.img.url
                } : item.img
            }))
            if (colorList.value.length) {
                const firstAvailable = colorList.value.find(c => !isColorSoldOut(c))
                if (firstAvailable) {
                    colorChange(firstAvailable)
                } else {
                    // 全部售罄：不默认选择颜色，按钮置为“已售罄”
                    currentColor.value = ''
                    isSoldOut.value = true
                }
            } else if (detail.imgs && detail.imgs.length > 0) {
                currentImage.value = uni.$api + '/' + detail.imgs[0].url
            }
            pageTitle.value = detail.name
        }
    } catch (error) { }
}

// 页面加载
onLoad(async (options) => {
    if (options) {
        id.value = options.id
        await Promise.all([getData(options.id), getCouponCateId()])
    }
    uni.setNavigationBarTitle({
        title: pageTitle.value
    })
})

// 页面重新显示时（比如从订单页返回）
onShow(() => {
    btnDisabled.value = false  // 每次回到页面都解锁按钮
})

</script>

<style lang="less">
@import url("@/components/u-parse/u-parse.css");

.detail {
    background-color: #ececec;
    min-height: calc(100vh - (150rpx + env(safe-area-inset-bottom)));
    padding-bottom: calc(120rpx);
    padding-bottom: calc(120rpx + env(safe-area-inset-bottom));

    /* 预览视频弹窗 */
    .mask {
        width: 100%;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        background-color: rgba(0, 0, 0, .8);
        z-index: 200;

        .close {
            display: flex;
            align-content: center;
            align-items: flex-end;
            position: absolute;
            top: 140upx;
            right: 20upx;
            z-index: 900;

            image {
                width: 50upx;
                height: 50upx;
                display: block;
                justify-content: center;
                margin-left: 30upx;
                margin-bottom: 20upx;
                border-radius: 50%;
                padding: 10upx;
                background-color: rgba(0, 0, 0, 0.2);
            }
        }

    }

    .previewvideo {
        width: 100vw;
        height: 100vw;
        position: fixed;
        top: 50%;
        left: 0;
        transform: translateY(-50%);
        background-color: #000;
        z-index: 900;
        opacity: 1;

        .videos {
            height: 100vw;
            width: 100vw;
            z-index: 10;
            position: relative;

            video {
                width: 100%;
                height: 100%;
            }

            .nowvideos {
                width: 100%;
                height: 100%;
                margin: 0 auto;
            }
        }
    }

    // 颜色选择区
    .colorList {
        padding: 20rpx;
        padding-left: 40rpx;

        .title {
            font-size: 25rpx;
        }

        .color-select {
            margin-top: 20rpx;

            .colors {
                display: flex;
                padding-bottom: 20rpx;

                .color {
                    box-sizing: border-box;
                    width: 220rpx;
                    margin: 0 10rpx;
                    padding: 20rpx;
                    background-color: #fff;
                    border-radius: 20rpx;
                    box-shadow: 10rpx 10rpx 10rpx #ccc;

                    &.active {
                        border: solid 1px #547cb0;
                    }

                    &.sold-out {
                        background-color: #f3f3f3;
                        opacity: 0.55;
                    }

                    .image {
                        display: block;
                        width: 180rpx;
                        font-size: 0;
                    }

                    .name {
                        font-size: 25rpx;
                        text-align: center;
                    }
                }
            }
        }

    }

    // 版本选择
    .versionList {
        padding: 20rpx;
        padding-left: 40rpx;

        .title {
            font-size: 25rpx;
        }

        .versions {
            margin-top: 20rpx;

            .version {
                display: flex;
                justify-content: space-between;
                background-color: #fff;
                box-sizing: border-box;
                font-size: 30rpx;
                padding: 20rpx;
                margin: 20rpx 0;
                border-radius: 20rpx;
                box-shadow: 10rpx 10rpx 10rpx #ccc;

                &.active {
                    border: solid 1px #547cb0;
                }
            }
        }
    }

    // 产品特性
    .info {
        border: solid 0px black;

        .wxParse .p {
            padding: 0 40rpx;
        }

        .title {
            margin: 0 30rpx;
        }

        .wxParse .img {
            line-height: 0;
        }
    }

    // 下单按钮
    .btn {
        width: 100vw;
        position: fixed;
        bottom: 0;
        // background-color: #ececec;
        padding-bottom: 10rpx;
        padding-bottom: calc(10rpx + env(safe-area-inset-bottom));

        .submit {
            width: calc(100vw - 40rpx);
            height: 100rpx;
            line-height: 100rpx;
            margin: 0 auto;
            background-color: #537baf;
            color: #fff;

            &.sold-out {
                background-color: #ccc;
                color: #999;
            }
        }
    }


    .buttons {
        position: fixed;
        z-index: 2;
        bottom: calc(100rpx + env(safe-area-inset-bottom));
        right: 20rpx;
        display: flex;
        flex-direction: column;

        .btn {
            width: 60rpx;
            height: 60rpx;
            margin: 20rpx;
            padding: 20rpx;
            border-radius: 50%;
            background-color: white;
            box-shadow: 5rpx 5rpx 5rpx 5rpx #eee;

            .iconfont {
                width: 60rpx;
                height: 60rpx;
            }
        }
    }

    .popup {
        padding: 20rpx;
        display: flex;
        flex-direction: column;

        view {
            height: 80rpx;
            line-height: 80rpx;
            background-color: white;
            margin: 20rpx 0;
            padding-left: 20rpx;
            font-size: 24rpx;
        }
    }
}
</style>
