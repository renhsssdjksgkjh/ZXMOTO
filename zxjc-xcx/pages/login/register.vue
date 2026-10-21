<template>
    <view class="register-container">
        <form @submit="handleSubmit">
            <!-- 手机号 -->
            <view class="form-item">
                <text class="label required">手机号</text>
                <input class="input" type="number" v-model="formData.phone" placeholder="请输入手机号码" maxlength="11" />
            </view>

            <!-- 验证码 -->
            <view class="form-item code-item">
                <text class="label required">验证码</text>
                <view class="code-input-wrap">
                    <input class="input code-input" type="number" v-model="formData.code" placeholder="请输入验证码"
                        maxlength="6" />
                    <button class="code-btn" :disabled="counting" @tap="handleSendCode">
                        {{ counting ? `${countdown}s后重新获取` : '获取验证码' }}
                    </button>
                </view>
            </view>

            <!-- 密码 -->
            <view class="form-item">
                <text class="label required">密码</text>
                <input class="input" type="password" v-model="formData.password" placeholder="请输入密码" />
            </view>

            <!-- 确认密码 -->
            <view class="form-item">
                <text class="label required">确认密码</text>
                <input class="input" type="password" v-model="formData.confirmPassword" placeholder="请再次输入密码" />
            </view>

            <!-- 注册按钮 -->
            <button class="submit-btn" :disabled="submitLoading" form-type="submit">{{ submitLoading ? '注册中...' : '注册' }}</button>
        </form>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { msgVerify, getOpenId, checkCode } from '@/api/user.js'

const formData = reactive({
    phone: '',
    code: '',
    password: '',
    confirmPassword: ''
})
const counting = ref(false)
const countdown = ref(60)
const submitLoading = ref(false)

// 发送验证码
async function handleSendCode() {
    if (!/^1[3-9]\d{9}$/.test(formData.phone)) {
        uni.showToast({
            title: '请输入正确的手机号码',
            icon: 'none'
        })
        return
    }
    // 开始倒计时
    counting.value = true
    countdown.value = 60

    const timer = setInterval(() => {
        countdown.value--
        if (countdown.value <= 0) {
            clearInterval(timer)
            counting.value = false
        }
    }, 1000)

    //调用发送验证码接口
    // console.log('发送验证码到：', formData.phone)
    let verifyCode = await msgVerify({
        phone: formData.phone,
        type: 1
    })

    if (verifyCode.code == 200) {
        if (verifyCode.data === false) {
            uni.showToast({
                title: "发送失败：" + verifyCode.msg,
                icon: 'none'
            })
        } else {
            if (verifyCode.data.body.Code == "OK") {
                uni.showToast({
                    title: '验证码已发送',
                    icon: 'success'
                })
            } else {
                uni.showToast({
                    title: verifyCode.msg,
                    icon: 'none'
                })
            }
        }
    } else {
        uni.showToast({
            title: '发送失败',
            icon: 'none'
        })
    }
}

// 提交注册
async function handleSubmit() {
    // 表单验证
    if (!/^1[3-9]\d{9}$/.test(formData.phone)) {
        uni.showToast({
            title: '请输入正确的手机号码',
            icon: 'none'
        })
        return
    }

    if (!/^\d{6}$/.test(formData.code)) {
        uni.showToast({
            title: '请输入6位验证码',
            icon: 'none'
        })
        return
    }

    if (formData.password.length < 6) {
        uni.showToast({
            title: '密码不能少于6位',
            icon: 'none'
        })
        return
    }

    if (formData.password !== formData.confirmPassword) {
        uni.showToast({
            title: '两次输入的密码不一致',
            icon: 'none'
        })
        return
    }
    if (submitLoading.value) return;
    submitLoading.value = true;
    // 判断验证码是否匹配
    wx.login({
        success: async (res) => {
            if (res.code) {
                // 获取openId
                let openIdRes = await getOpenId({
                    code: res.code
                })
                if (openIdRes.code !== 200) { submitLoading.value = false; return }
                let codeRes = await checkCode({
                    phone: formData.phone,
                    type: 1,
                    code: formData.code,
                    reset: 1,
                    openid: openIdRes.data.openid,
                    // session_key: openIdRes.data.session_key,
                    pwd: formData.password
                });

                if (codeRes.code == 200 && codeRes.data !== false) {
                    //验证成功
                    uni.setStorageSync('userInfo', codeRes.data)
                    uni.showToast({
                        title: '注册成功',
                        icon: 'success',
                        success: () => {
                            // 注册成功后延迟跳转到登录页
                            setTimeout(() => {
                                uni.navigateBack()
                            }, 1000)
                        }
                    })
                } else {
                    //验证失败
                    submitLoading.value = false;
                    uni.showToast({
                        title: '注册失败:' + codeRes.msg,
                        icon: 'none'
                    })
                    return
                }
            }
        },
        fail(err) {
            submitLoading.value = false;
            uni.showToast({
                title: '获取openid失败:' + err.errMsg,
                icon: 'none'
            })
            return
        }
    })
}
</script>

<style lang="less">
.register-container {
    padding: 30rpx;

    .form-item {
        margin-bottom: 30rpx;

        .label {
            display: block;
            font-size: 28rpx;
            color: #333;
            margin-bottom: 10rpx;
        }

        .input {
            width: 100%;
            height: 80rpx;
            background-color: #f8f8f8;
            border-radius: 8rpx;
            padding: 0 20rpx;
            font-size: 28rpx;
        }

        .required::before {
            content: '*';
            color: #ff4d4f;
            margin-right: 4rpx;
        }
    }

    .code-item {
        .code-input-wrap {
            display: flex;
            align-items: center;
            gap: 20rpx;

            .code-input {
                flex: 1;
            }

            .code-btn {
                width: 200rpx;
                height: 80rpx;
                line-height: 80rpx;
                font-size: 26rpx;
                color: #5881bc;
                background-color: #f8f8f8;
                border-radius: 8rpx;
                padding: 0;
            }

            .code-btn[disabled] {
                color: #999;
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
</style>
