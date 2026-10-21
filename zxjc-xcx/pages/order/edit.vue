<template>
    <view class="page">
        <view class="colorList" v-if="colorList.length">
            <view class="title">颜色:</view>
            <scroll-view scroll-x class="color-select">
                <view class="colors">
                    <view v-for=" color  in  colorList " :key="color.id" class="color"
                        :class="{ 'active': initForm.priceid === color.id }" @tap="colorChange(color)">
                        <image class="image" mode="widthFix" :src="color.img.url"></image>
                        <view class="name">{{ color.name }}</view>
                    </view>
                </view>
            </scroll-view>
        </view>
        <view class="versionList" v-if="addNameList.length" v-for="(add, addIndex) in addNameList" :key="addIndex">
            <view class="title">可选{{ add }}:</view>
            <view class="versions">
                <view class="version" v-for="addItem in addList[addIndex]" :key="addItem.id"
                    :class="{ 'active': initForm.addids[addIndex] == addItem.id }"
                    @tap.stop="addChange(addItem.id, addIndex)">
                    <view class="name">{{ addItem.name }}</view>
                    <view class="price">+{{ addItem.addpay }}</view>
                </view>
            </view>
        </view>
        <view class="versionList" v-if="versionList.length">
            <view class="title">可选版本:</view>
            <view class="versions">
                <view class="version" v-for="version in versionList" :key="version.id"
                    :class="{ 'active': initForm.vid == version.id }" @tap.stop="versionChange(version)">
                    <view class="name">{{ version.name }}</view>
                    <view class="price" v-if="productData.showprice">￥{{ computePrice(version.price) }}</view>
                    <view class="price" v-else>￥ 待定</view>
                </view>
            </view>
        </view>
        <view class="item">
            <view class="label">联系方式:</view>
            <view class="value">
                <uni-easyinput v-model="initForm.phone" type="number"></uni-easyinput>
            </view>
        </view>
        <view class="item">
            <view class="label">姓名:</view>
            <view class="value">
                <uni-easyinput v-model="initForm.nickname"></uni-easyinput>
            </view>
        </view>
        <view class="item">
            <view class="label">身份证号:</view>
            <view class="value">
                <uni-easyinput v-model="initForm.idnumber"></uni-easyinput>
            </view>
        </view>
        <view class="item">
            <view class="label">门店:</view>
            <view class="value store">
                <picker mode="multiSelector" :range="range" @change="storeChange" @columnchange="columnchange">
                    <view> {{ initForm.store_name ? initForm.store_name : '选择门店' }}</view>
                </picker>
            </view>
        </view>
        <view class="item">
            <view class="label">备注:</view>
            <view class="value">
                <uni-easyinput v-model="initForm.otherinfo" type="textarea"></uni-easyinput>
            </view>
        </view>
        <view class="btn">
            <button class="submit" :loading="submitStatus" :disabled="submitStatus" @tap.stop="submit">提交</button>
        </view>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { storeList } from "@/api/store.js"
import { productsDetail, getCanBuyProductNumByIdnumber } from "@/api/products.js"
import { orderDetail, updateOrder } from "@/api/order.js"

const detail = reactive({})
const initForm = reactive({})
const productData = reactive({})
const storeData = ref([])
const provinceList = ref([])
const storesList = ref([])
const range = ref([])
const colorList = ref([])
const currentColor = ref('')
const versionList = ref([])
const currentVersion = ref('')
const addNameList = ref([])
const addList = ref([])
const currentAdd = ref([])
const submitStatus = ref(false)

// 获取产品数据
async function getProduct(pid) {
    let res = await productsDetail({
        pid
    })
    if (res.code == 200) {
        Object.assign(productData, res.data)
        // 颜色列表
        colorList.value = productData.price_info.map(item => ({
            ...item,
            img: {
                ...item.img,
                url: uni.$api + '/' + item.img.url
            }
        }))
        if (colorList.value.length) colorChange(colorList.value.filter(item => item.id == detail.priceid)[0], 'init')
    }
}

// 获取订单数据
async function getData(id) {
    let res = await orderDetail({
        oid: id
    })
    if (res.code == 200) {
        Object.assign(detail, res.data)
        let { id, userid, otherinfo, priceid, phone, nickname, idnumber, storeid, store_name, versionid, additionids } = detail
        Object.assign(initForm, { id: userid, oid: id, otherinfo, priceid, phone, nickname, idnumber, sid: storeid, store_name, vid: versionid ? versionid : '', addids: additionids ? additionids.split(',') : [] })
        getProduct(res.data.pid)
    }
}

// 获取门店数据
async function getStore() {
    let res = await storeList()
    if (res.code == 200) {
        storeData.value = res.data
        provinceList.value = [...new Set(storeData.value.map(item => (item.province)))]
        triggerStoreData(provinceList.value[0])
        range.value = [provinceList.value, storesList.value]
    }
}


// 计算版本总价
function computePrice(versionPrice) {
    let price = 0
    for (let i = 0; i < addNameList.value.length; i++) {
        price += Number(addList.value[i].filter(item => item.id == initForm.addids[i])[0].addpay)
    }
    return Number(versionPrice) + Number(price)
}

// 颜色改变
function colorChange(color, type) {
    initForm.vid = ''
    initForm.addids = []
    initForm.priceid = color.id

    versionList.value = color.version
    if (versionList.value.length) {
        if (!!type) {
            versionChange(color.version.filter(item => item.id == detail.versionid)[0])
        } else {
            versionChange(color.version[0])
        }
    }
    
    addNameList.value = [...new Set(color.addition.map(item => (item.cate)))]
    for (let i = 0; i < addNameList.value.length; i++) {
        addList.value[i] = color.addition.filter(item => item.cate == addNameList.value[i] && item.status == 1)
        addChange(addList.value[i][0].id, i)
    }
}

// 版本选择
function versionChange(version) {
    initForm.vid = version.id
    
}

// 添加件选择
function addChange(id, index) {
    initForm.addids.splice(index, 1, id)
}

// 切换门店数据
function triggerStoreData(value) {
    storesList.value = storeData.value.filter(item => item.province == value).map(item => (item.name))
    range.value[1] = storesList.value
}

// 列改变
function columnchange(e) {
    if (!e.detail.column) {
        triggerStoreData(provinceList.value[e.detail.value])
    }
}

// 门店值改变
function storeChange(e) {
    initForm.store_name = storesList.value[e.detail.value[1]]
    initForm.sid = storeData.value.filter(item => item.name == initForm.store_name)[0].id
}

// 提交
async function submit() {

    if (versionList.value.length && !initForm.vid) {
    uni.showToast({
        title: '请选择版本',
        icon: 'none'
    })
    submitStatus.value = false
    return
    }
    submitStatus.value = true
    // 验证是否可以更改数据
    let productPrice = productData.price
    let colorPrice = colorList.value.length ? Number(colorList.value.filter(item => item.id == initForm.priceid)[0].price) : 0
    let versionPrice = versionList.value.length ? Number(versionList.value.filter(item => item.id == initForm.vid)[0].price) : 0
    let addsPrice = 0

    for (let i = 0; i < addNameList.value.length; i++) {
        addsPrice += Number(addList.value[i].filter(item => item.id == initForm.addids[i])[0].addpay)
    }

    let allPrice = (versionPrice || colorPrice || productPrice) + addsPrice

    if (!!!productData.orderprice && detail.paymoney != allPrice) {
        uni.showToast({
            title: '当前配置不能更改',
            icon: 'none'
        })
        submitStatus.value = false
        return
    }

    if (!initForm.phone || !(/^1[3-9]\d{9}$/.test(initForm.phone))) {
        uni.showToast({
            title: '请输入正确的手机号码',
            icon: 'none'
        })
        submitStatus.value = false
        return
    }
    // 验证名称
    if (!initForm.nickname) {
        uni.showToast({
            title: '请输入姓名',
            icon: 'none'
        })
        submitStatus.value = false
        return
    }
    // 验证身份证
    if (!initForm.idnumber || !(/^[1-9]\d{5}(18|19|20)\d{2}((0[1-9])|(1[0-2]))(([0-2][1-9])|10|20|30|31)\d{3}[0-9Xx]$/.test(initForm.idnumber))) {
        uni.showToast({
            title: '请输入正确的身份证号',
            icon: 'none'
        })
        submitStatus.value = false
        return
    }

    // 验证是否限购
    if (String(detail.idnumber).trim() !== String(initForm.idnumber).trim()) { 
        let canbuyRes = await getCanBuyProductNumByIdnumber({
            idnumber: initForm.idnumber,
            pid: productData.id,
        });
        if (canbuyRes.code !== 200 || canbuyRes.data.can_buy == false) {
            //您暂时无法购买本产品
            uni.showToast({
                title: '限购原因，您暂时还无法购买本产品',
                icon: 'none'
            })
            submitStatus.value = false
            return
        }
    }

    let submitObj = {
        ...initForm,
        addids: initForm.addids.join(','),
        money: allPrice,
    }
    let res = await updateOrder(submitObj)
    submitStatus.value = false
    if (res.code == 200) {
        uni.showToast({
            title: '提交成功',
            icon: 'none',
            success() {
                setTimeout(() => {
                    uni.navigateBack()
                }, 200);
            }
        })
    } else {
        uni.showToast({
            title: '提交失败',
            icon: 'none',
        })
    }
}

onLoad(async (options) => {
    await getData(options.id)
    await getStore()
})
</script>

<style lang="less">
.page {
    min-height: calc(100vh - 80rpx);
    background-color: #ececec;
    padding: 20rpx;
    padding-bottom: calc(60rpx);
    padding-bottom: calc(60rpx + env(safe-area-inset-bottom));

    // 颜色选择区
    .colorList {
        padding: 20rpx;

        .title {
            font-weight: 700;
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

        .title {
            font-weight: 700;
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

    .item {
        margin: 20rpx 0;
        padding: 20rpx 0;

        .label {
            margin-bottom: 10rpx;
            font-weight: 700;
            margin-right: 20rpx;
        }

        .value {
            background-color: #fff;
        }

        .store {
            padding: 10rpx 0;
            padding-left: 20rpx;
        }

    }

    .btn {

        position: fixed;
        bottom: 0;
        left: 50%;
        transform: translate(-50%);
        width: 100%;
        z-index: 10;

        .submit {
            width: 90%;
            height: 80rpx;
            line-height: 80rpx;
            border-radius: 20rpx;
            background-color: #5881bc;
            color: #fff;
        }
    }
}
</style>