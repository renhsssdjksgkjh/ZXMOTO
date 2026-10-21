<template>
    <view class="container">
        <view class="record">
            <button size="mini" @tap.stop="record">维修保养记录</button>
        </view>
        <form @submit="handleSubmit" class="form">
            <!-- 称呼 -->
            <view class="form-item">
                <text class="label required">您的称呼</text>
                <input class="input" type="text" v-model="formData.nickname" placeholder="请输入您的称呼" />
            </view>

            <!-- 维修/保养 -->
            <view class="form-item">
                <text class="label required">维修/保养</text>
                <picker class="picker" mode="selector" :range="typeData" range-key="name" @change="typeChange">
                    <view class="picker-value">
                        {{ formData.typeId ? formData.typeName : '请选择项目' }}
                    </view>
                </picker>
            </view>

            <!-- 维修保养问题内容 -->
            <view class="form-item">
                <text class="label">问题内容</text>
                <input class="input" v-model="formData.question" placeholder="请输入问题内容" />
            </view>

            <!-- 门店选择 -->
            <view class="form-item">
                <text class="label required">门店选择</text>
                <picker class="picker" :range="range" mode="multiSelector" @change="storeChange" @columnchange="columnchange">
                    <view class="picker-value">
                        {{ formData.storeId ? formData.storeName : '请选择门店' }}
                    </view>
                </picker>
            </view>

            <!-- 意向时间 -->
            <view class="form-item">
                <text class="label required">意向时间</text>
                <picker class="picker" mode="date" :start="startDate" :end="endDate" @change="dateChange">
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
            <button class="submit-btn" form-type="submit">提交</button>
        </form>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { addOrder } from "@/api/services.js"
import { storeList, nearStore } from "@/api/store.js"

const userInfo = reactive(uni.getStorageSync('userInfo'))
const formData = reactive({
    nickname: userInfo.nickname || '',
    typeId: '',
    typeName: "",
    storeId: '',
    storeName: "",
    phone: userInfo.phone || '',
    date: "",
    question: "",
})
const typeData = ref([
    {
        id: 1,
        name: "维修"
    },
    {
        id: 2,
        name: "保养"
    }
])
const storeData = ref([])
const provinceList = ref([])
const storesList = ref([])
const range = ref([[], []])
const startDate = ref('')
const endDate = ref('')
const passedStoreId = ref('')
const passedStoreName = ref('')

// 跳转到记录
function record() {
    uni.navigateTo({
        url: `/pages/services/list`
    })
}

// 提交表单
async function handleSubmit() {
    if (!formData.nickname.trim()) {
        uni.showToast({
            title: '请输入您的称呼',
            icon: 'none'
        })
        return
    }
    if (!formData.typeId || !formData.typeName) {
        uni.showToast({
            title: '请选择项目',
            icon: 'none'
        })
        return
    }
    if (!formData.storeId || !formData.storeName) {
        uni.showToast({
            title: '请选择门店',
            icon: 'none'
        })
        return
    }
    if (!formData.date) {
        uni.showToast({
            title: '请选择意向时间',
            icon: 'none'
        })
        return
    }
    if (!formData.phone && !(/^1[3-9]\d{9}$/.test(formData.phone))) {
        uni.showToast({
            title: '请输入正确的联系方式',
            icon: 'none'
        })
        return
    }
    let res = await addOrder({
        id: userInfo.id,
        nickname: formData.nickname,
        phone: formData.phone,
        storeid: formData.storeId,
        type: formData.type,
        question: formData.question,
        date: formData.date,
    })
    if (res.code !== 200) {
        uni.showToast({
            title: '提交失败',
            icon: 'none'
        })
        return
    }
    uni.navigateTo({
        url: `/pages/services/list`
    })
}

// 切换门店数据
function triggerStoreData(value) {
    storesList.value = storeData.value.filter(item => item.province == value).map(item => item.name)
    range.value[1] = storesList.value
}

// 省份列切换
function columnchange(e) {
    if (!e.detail.column) {
        triggerStoreData(provinceList.value[e.detail.value])
    }
}

// 获取门店
async function getStore() {
    let res = await storeList()
    if (res.code !== 200) return
    storeData.value = res.data
    provinceList.value = [...new Set(storeData.value.map(item => item.province))]
    if (provinceList.value.length > 0) {
        triggerStoreData(provinceList.value[0])
        range.value = [provinceList.value, storesList.value]
    }
    // 如果从门店页传入了门店，直接使用
    if (passedStoreId.value) {
        formData.storeId = passedStoreId.value
        formData.storeName = passedStoreName.value
        return
    }
    // 获取最近门店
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
                    formData.storeId = store.id
                    formData.storeName = store.name
                }
            } catch (error) {
                console.error('获取最近门店失败:', error)
            }
        }
    });
}

// 格式化日期
function formatDate(date) {
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
}

// 类型改变
function typeChange(e) {
    const index = e.detail.value
    formData.typeId = typeData.value[index].id
    formData.typeName = typeData.value[index].name
}

// 门店改变
function storeChange(e) {
    formData.storeName = storesList.value[e.detail.value[1]]
    const matchedStore = storeData.value.filter(item => item.name == formData.storeName)[0]
    if (matchedStore) {
        formData.storeId = matchedStore.id
    }
}

// 日期改变
function dateChange(e) {
    formData.date = e.detail.value
}


onLoad((options) => {
    // 接收门店页传入的门店参数
    if (options && options.storeId) {
        passedStoreId.value = options.storeId
        passedStoreName.value = decodeURIComponent(options.storeName || '')
    }
    // 获取门店列表
    getStore()
    // 设置日期范围
    const now = new Date()
    startDate.value = formatDate(now)
    const maxDate = new Date()
    maxDate.setMonth(maxDate.getMonth() + 3)
    endDate.value = formatDate(maxDate)
})
</script>

<style lang="less">
.container {
    padding: 30rpx;

    .record {
        text-align: end;
        margin-bottom: 20rpx;
        font-size: 30rpx;
    }

    .form {
        margin-top: 20rpx;

        .form-item {
            margin-bottom: 30rpx;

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

                .picker-value {
                    height: 80rpx;
                    line-height: 80rpx;
                    padding: 0 20rpx;
                    font-size: 32rpx;
                    color: #333;
                }
            }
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

            &:active {
                opacity: 0.8;
            }
        }
    }
}
</style>
