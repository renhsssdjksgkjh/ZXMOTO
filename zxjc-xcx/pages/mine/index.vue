<template>
    <view class="me-container">
        <view class="user-section">
            <view class="avatar-wrap">
                <image v-if="userInfo.img && userInfo.img.length != 0" class="avatar" :src="userInfo.img.thumbnail"></image>
                <image v-else class="avatar" src="/static/images/headimg.png"></image>
            </view>
            <view v-if="userInfo.phone" class="user-info">
                <text class="username">{{ userInfo.nickname || userInfo.realname || userInfo.phone }}</text>
                <text class="points">积分: {{ userInfo.score || 0 }}</text>
            </view>
            <view v-else class="login-btn-wrap">
                <button class="login-btn" @tap="goLogin">登录/注册</button>
            </view>
        </view>
        <view class="functionList">
            <view class="functionCard">
                <view class="functionItem" @tap.stop="navigateTo('/pages/order/list')">
                    <image class="icon" src="/static/images/购车订单.png" mode=""></image>
                    <text class="functionName">购车订单</text>
                </view>
                <view class="functionItem" @tap.stop="navigateTo('/pages/testDrive/testDrive')">
                    <image class="icon" src="/static/images/预约试驾.png" mode=""></image>
                    <text class="functionName">试驾预约</text>
                </view>
                <view class="functionItem" @tap.stop="navigateTo('/pages/services/index')">
                    <image class="icon" src="/static/images/维修保养.png" mode=""></image>
                    <text class="functionName">维修保养</text>
                </view>
                <view class="functionItem" @tap.stop="navigateTo('/pages/completeProfile/index')">
                    <image class="icon" src="/static/images/完善资料.png" mode=""></image>
                    <text class="functionName">完善资料</text>
                </view>
                <view class="functionItem" @tap.stop="navigateTo('/pages/point/index')">
                    <image class="icon" src="/static/images/积分中心.png" mode=""></image>
                    <text class="functionName">积分中心</text>
                </view>
                <view v-if="status" class="functionItem" @tap.stop="weixinChat()">
                    <image class="icon" src="/static/images/联系客服.png" mode=""></image>
                    <text class="functionName">联系客服</text>
                </view>
            </view>
        </view>
        <view class="function-list">
            <view class="section-card">
                <view class="list-item" @tap="showCustomerService">
                    <text>客服热线</text>
                    <text class="arrow">{{ '>' }}</text>
                </view>
            </view>
        </view>
        <view class="logout-wrap" v-if="userInfo.phone">
            <button class="logout-btn" @tap="logout">退出登录</button>
        </view>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { officialTel, sysContent } from '@/api/set.js'
import { getInfo } from "@/api/user.js"

const userInfo = ref(reactive({}))
const customerServicePhone = ref('400-888-8888')
const status = ref(null)

// 获取是否显示客服聊天功能
async function getStatus() {
    try {
        let res = await sysContent({
            fieldid: 14
        })
        if (res.code == 200) {
            status.value = Number(res.data)
        }
    } catch (error) {
        console.error(error);
    }
}
getStatus()

// 跳转页面
function navigateTo(url) {
    if (!userInfo.value.phone) {
        uni.showModal({
            title: '提示',
            content: '请先登录后继续操作',
            confirmText: '去登录',
            success: (res) => {
                if (res.confirm) {
                    goLogin()
                }
            }
        })
        return
    }
    uni.navigateTo({
        url: url
    })
}

// 联系客服
function weixinChat() {
    uni.showModal({
        title: '在线客服',
        content: "是否进行在线聊天",
        success: (res) => {
            if (res.confirm) {
                wx.openCustomerServiceChat({
                    corpId: 'wwffc5457e80fc8d6b',
                    extInfo: {
                        url: 'https://work.weixin.qq.com/kfid/kfce221d8b74699f07f'
                    },
                    success: (e) => {
                        console.log('e', e);
                    },
                    fail: (err) => {
                        console.log('err', err);
                    }
                });
            }
        },
        fail(err) {
            console.log('error', err);
        }
    })
}

// 客服热线
async function showCustomerService() {
    let res = await officialTel({
        type: 1,
    })
    if (res.code !== 200) {
        uni.showToast({
            title: '获取客服电话失败',
            icon: 'none'
        })
        return
    }
    customerServicePhone.value = res.data
    uni.showModal({
        title: '平台热线',
        content: customerServicePhone.value,
        confirmText: '拨打',
        success: (res) => {
            if (res.confirm) {
                uni.makePhoneCall({
                    phoneNumber: customerServicePhone.value
                })
            }
        }
    })
}

// 登录
function goLogin() {
    uni.navigateTo({
        url: '/pages/login/index'
    })
}

// 退出登录
function logout() {
    uni.showModal({
        title: '提示',
        content: '确定要退出登录吗？',
        success: (res) => {
            if (res.confirm) {
                uni.removeStorageSync('userInfo')
                uni.showToast({
                    title: '已退出登录',
                    icon: 'success',
                })
                userInfo.value = reactive({})
            }
        }
    })
}

// 获取用户数据
async function getUserInfo() {
    let userData = uni.getStorageSync('userInfo')
    if (userData) {
        try {
            let userInfoRes = await getInfo({
                id: userData.id
            })
            if (userInfoRes.code == 200) {
                const resData = userInfoRes.data
                const imgObj = resData.img && resData.img.thumbnail
                    ? { ...resData.img, thumbnail: uni.$api + '/' + resData.img.thumbnail }
                    : resData.img || {}
                Object.assign(userInfo.value, {
                    ...resData,
                    img: imgObj
                })
                uni.setStorageSync('userInfo', resData)
            } else {
                const imgObj = userData.img && userData.img.thumbnail
                    ? { ...userData.img, thumbnail: uni.$api + '/' + userData.img.thumbnail }
                    : userData.img || {}
                Object.assign(userInfo.value, {
                    ...userData,
                    img: imgObj
                })
            }
        } catch (error) { }
    }
}
onShow(async () => {
    await getUserInfo()
})
</script>

<style lang="less">
.me-container {
    min-height: 100vh;
    background-color: #ececec;
    padding-bottom: 30rpx;

    .user-section {
        background-color: #5881bc;
        padding: 40rpx 30rpx;
        display: flex;
        align-items: center;

        .avatar-wrap {
            width: 120rpx;
            height: 120rpx;
            border-radius: 60rpx;
            overflow: hidden;
            margin-right: 30rpx;
            border: 4rpx solid rgba(255, 255, 255, 0.3);

            .avatar {
                width: 100%;
                height: 100%;
            }
        }

        .user-info {
            color: #ffffff;

            .username {
                font-size: 32rpx;
                font-weight: 500;
                margin-bottom: 10rpx;
                display: block;
            }

            .points {
                font-size: 24rpx;
                opacity: 0.9;
            }
        }

        .login-btn {
            background: none;
            border: 2rpx solid #ffffff;
            color: #ffffff;
            font-size: 28rpx;
            padding: 10rpx 40rpx;
            border-radius: 30rpx;
        }
    }

    .functionList {
        background-color: #fff;
        border-radius: 12rpx;
        margin: 20rpx;
        padding: 20rpx;

        .functionCard {
            display: flex;
            flex-wrap: wrap;

            .functionItem {
                width: calc(100% / 3);
                text-align: center;
                margin-bottom: 20rpx;

                .icon {
                    width: 60rpx;
                    height: 60rpx;
                    display: block;
                    margin: 0 auto 10rpx;
                }

                .functionIcon {
                    display: block;
                    margin-bottom: 20rpx;
                }
            }
        }
    }

    .function-list {

        .section-card {
            background-color: #ffffff;
            border-radius: 12rpx;
            margin: 20rpx;
            padding: 20rpx;

            .list-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 20rpx 0;
                font-size: 28rpx;

                .arrow {
                    color: #c6c6c6;
                    margin-left: 10rpx;
                }
            }
        }
    }

    .logout-wrap {
        margin: 60rpx 20rpx;

        .logout-btn {
            padding: 10rpx 0;
            background-color: #ffffff;
            color: #ff4d4f;
            font-size: 28rpx;
        }
    }
}
</style>