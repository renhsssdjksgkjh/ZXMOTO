<template>
    <view class="notice">
        <view class="main">
            <view class="content" v-html="notice"></view>
        </view>
    </view>
</template>

<script setup>
import { ref } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { privacyPolicyData } from '@/api/set.js'
import { productsDetail } from '@/api/products.js'

const notice = ref('')

onLoad((options) => {
    getData(options.pid || '')
})

async function getData(pid) {
    // 如果有产品ID，先尝试获取产品自己的购车须知
    if (pid) {
        try {
            let res = await productsDetail({ pid: pid })
            if (res.code === 200 && res.data && res.data.purchase_notice) {
                notice.value = res.data.purchase_notice
                return
            }
        } catch (e) {}
    }
    // 没有产品专属购车须知，使用默认
    try {
        let res = await privacyPolicyData({ type: 4 })
        if (res.code === 200) {
            notice.value = res.data
        } else {
            uni.showToast({ title: '获取内容失败', icon: 'none' })
        }
    } catch (e) {
        uni.showToast({ title: '获取内容失败', icon: 'none' })
    }
}
</script>

<style lang="less">
.notice {
    min-height: 100vh;
    background-color: #eee;

    .main {
        padding: 30rpx;
        background-color: #fff;
    }
}
</style>
