<template>
    <view class="login-container">
        <view class="login-header">
            <image class="logo" src="@/static/images/logo.png" mode="aspectFit"></image>
            <text class="title">张雪机车</text>
        </view>

        <!-- 登录方式切换 -->
        <view class="login-type">
            <view class="type-item" :class="{ 'active': loginType === 'password' }" @tap="switchType('password')">密码登录
            </view>
            <view class="type-item" :class="{ 'active': loginType === 'sms' }" @tap="switchType('sms')">验证码登录</view>
        </view>

        <!-- 登录表单 -->
        <view class="login-form">
            <!-- 手机号输入 -->
            <view style="margin-bottom: 20rpx;">
                <uni-easyinput trim="all" maxlength="11" v-model="phone" placeholder="请输入手机号"></uni-easyinput>
            </view>

            <!-- 密码登录 -->
            <view v-if="loginType == 'password'">
                <uni-easyinput type="password" maxlength="20" v-model="password" placeholder="请输入密码"></uni-easyinput>
            </view>

            <!-- 验证码登录 -->
            <view class="input" v-else>
                <uni-easyinput trim="all" maxlength="4" v-model="smsCode" placeholder="请输入验证码"></uni-easyinput>
                <button style="background-color: #5881bc;color: white;" size="mini" @tap="sendCode"> {{ counting
                    ? `${countdown}s后重新获取` : '获取验证码' }}
                </button>
            </view>

            <!-- 登录按钮 -->
            <button class="login-btn" :disabled="loginLoading" @tap.stop="handleLogin">
                登录
            </button>

            <button class="login-btn-fast active" :disabled="loginLoading" open-type="getPhoneNumber" @getphonenumber="handGetPhoneNumber">
                一键获取手机号登录
            </button>


            <!-- 注册入口 -->
            <view class="register-link">
                还没有账号？
                <text class="link" @tap="goRegister">立即注册</text>
            </view>
        </view>
    </view>
</template>

<script setup>
import { msgVerify, getAccessToken, bindPhone, loginByPwd, getOpenId, checkCode, getPhoneByCode } from '@/api/user.js'
import { ref, onMounted, computed } from 'vue'

const loginType = ref('password')
const phone = ref('')
const password = ref('')
const smsCode = ref('')
const showPassword = ref(false)
const counting = ref(false)
const countdown = ref(60)
const loginLoading = ref(false)

// 切换登录方式
function switchType(type) {
    loginType.value = type
    password.value = ''
    smsCode.value = ''
}

// 切换显示隐藏密码
function togglePassword() {
    // console.log(showPassword.value);
    showPassword.value = !showPassword.value
}

// 发送验证码
async function sendCode() {
    if (counting.value) return
    // 验证手机号
    const phoneValid = /^1[3-9]\d{9}$/.test(phone.value)
    if (!phone.value || !phoneValid) {
        uni.showToast({
            title: '请输入正确的手机号',
            icon: 'none'
        });
        return;
    }

    // TODO: 调用发送验证码接口
    let verifyCode = await msgVerify({
        phone: phone.value,
        type: 2
    })
    if ((verifyCode.code == 200 || verifyCode.code == 1) && verifyCode.data && verifyCode.data.body && verifyCode.data.body.Code == "OK") {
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
        uni.showToast({
            title: '发送成功',
            icon: 'success'
        })
    } else {
        uni.showToast({
            title: verifyCode.msg || '发送失败',
            icon: 'none'
        })
    }
}

// 登录
async function handleLogin() {
    if (loginLoading.value) return;
    // 判断手机号
    const phoneValid = /^1[3-9]\d{9}$/.test(phone.value)
    if (!phone.value || !phoneValid) {
        uni.showToast({
            title: '请输入正确的手机号',
            icon: 'none',
        })
        return
    }
    // 判断密码
    if (loginType.value == 'password' && !(password.value.length >= 6)) {
        uni.showToast({
            title: '请输入正确的密码格式',
            icon: 'none',
        })
        return
    }

    //判断验证码
    if (loginType.value != 'password' && !(smsCode.value.length >= 4)) {
        uni.showToast({
            title: '请输入正确的验证码',
            icon: 'none',
        })
        return
    }

    loginLoading.value = true;
    if (loginType.value === 'password') {
        wx.login({
            success: async (res) => {
                if (res.code) {
                    // 获取openId
                    let openIdRes = await getOpenId({
                        code: res.code
                    })
                    if (openIdRes.code !== 200) { loginLoading.value = false; return }

                    let loginRes = await loginByPwd({
                        phone: phone.value,
                        pwd: password.value,
                        openid: openIdRes.data.openid,
                        // session_key: openIdRes.data.session_key
                    });


                    if (loginRes.code == 200) {
                        if (loginRes.data.length !== 0) {
                            //成功
                            uni.showToast({
                                title: '登录成功',
                                icon: 'success',
                                duration: 1500,
                                success: () => {
                                    uni.setStorageSync('userInfo', loginRes.data)
                                    setTimeout(() => {
                                        uni.navigateBack()
                                    }, 1500)
                                }
                            })
                        } else {
                            //失败
                            loginLoading.value = false;
                            uni.showToast({
                                title: loginRes.msg,
                                icon: 'none'
                            })
                        }
                    } else {
                        //失败
                        loginLoading.value = false;
                        uni.showToast({
                            title: '登录失败！',
                            icon: 'none'
                        })
                    }
                }
            },
            fail(err) {
                loginLoading.value = false;
                uni.showToast({
                    title: '获取openid失败:' + err.errMsg,
                    icon: 'none'
                })
                return
            }
        })

    } else {
        //验证码
        // 判断验证码是否匹配
        wx.login({
            success: async (res) => {
                if (res.code) {
                    // 获取openId
                    let openIdRes = await getOpenId({
                        code: res.code
                    })
                    if (openIdRes.code !== 200) { loginLoading.value = false; return }
                    let codeRes = await checkCode({
                        phone: phone.value,
                        type: 2,
                        code: smsCode.value,
                        reset: 1,
                        openid: openIdRes.data.openid,
                        // session_key: openIdRes.data.session_key
                    });

                    if (codeRes.code == 200 && codeRes.data !== false) {
                        //验证成功，进行用户登录
                        uni.setStorageSync('userInfo', codeRes.data)
                        uni.showToast({
                            title: '登录成功',
                            icon: 'success'
                        })
                        uni.navigateBack()
                    } else {
                        //验证失败
                        loginLoading.value = false;
                        uni.showToast({
                            title: '验证失败:' + codeRes.msg,
                            icon: 'none'
                        })
                        return
                    }
                }
            },
            fail(err) {
                loginLoading.value = false;
                uni.showToast({
                    title: '获取openid失败:' + err.errMsg,
                    icon: 'none'
                })
                return
            }
        })
    }
}

// 一键登录
async function handGetPhoneNumber(e) {
    if (!e.detail.iv) { uni.showToast({ title: '获取手机号失败', icon: 'none' }); return; }
    if (loginLoading.value) return;
    loginLoading.value = true;
    let encryptedData = e.detail.encryptedData;
    let iv = e.detail.iv;
    uni.login({
        provider: 'weixin',
        async success(res) {
            let code = res.code;
            var obj = { code, iv: e.detail.iv, encryptedData: e.detail.encryptedData }
            try {
                let userData = await getPhoneByCode(obj);
                //直接后端用获得的手机号，绑定openid从而直接完成登录 并返回了手机号在内的用户信息
                if (userData.code === 200) {
                    uni.setStorageSync('userInfo', userData.data)
                    uni.showToast({
                        title: '登录成功',
                        icon: 'none'
                    })
                    uni.navigateBack()
                } else {
                    uni.showToast({
                        title: '登录失败',
                        icon: 'none'
                    })
                }
            } catch (error) { }
            finally {
                loginLoading.value = false;
            }
        },
        fail() {
            loginLoading.value = false;
        }
    })
}

// 注册
function goRegister() {
    uni.navigateTo({
        url: '/pages/login/register'
    })
}
</script>

<style lang="less">
.login-container {
    padding: 60rpx 40rpx;
    min-height: 100vh;
    background-color: #fff;

    .login-header {
        display: flex;
        flex-direction: column;
        align-items: center;
        margin-bottom: 80rpx;

        .logo {
            width: 160rpx;
            height: 160rpx;
            margin-bottom: 20rpx;
        }

        .title {
            font-size: 36rpx;
            font-weight: bold;
            color: #333;
        }
    }

    .login-type {
        display: flex;
        justify-content: center;
        margin-bottom: 50rpx;

        .type-item {
            position: relative;
            padding: 20rpx 40rpx;
            font-size: 28rpx;
            color: #666;
        }

        .active {
            color: #5881bc;
            font-weight: 500;

            &::after {
                content: '';
                position: absolute;
                bottom: 0;
                left: 50%;
                transform: translateX(-50%);
                width: 40rpx;
                height: 4rpx;
                background-color: #5881bc;
                border-radius: 2rpx;
            }
        }
    }

    .login-form {
        .input {
            display: flex;
            gap: 20rpx;
            align-items: center;

            .send-code {
                vertical-align: middle;
            }
        }

        .login-btn {
            width: 100%;
            height: 90rpx;
            line-height: 90rpx;
            margin-top: 60rpx;
            background-color: transparent;
            color: #5881bc;
            font-size: 32rpx;
        }

        .login-btn-fast {
            width: 100%;
            height: 90rpx;
            line-height: 90rpx;
            margin-top: 60rpx;
            background-color: #e6e6e6;
            color: #999;
            font-size: 32rpx;
            background-color: #5881bc;
            color: #fff;

            &.active {
                background-color: transparent;
                border: 3rpx #5881bc;
                color: #5881bc;
            }
        }

        .register-link {
            margin-top: 30rpx;
            text-align: center;
            font-size: 26rpx;
            color: #666;

            .link {
                color: #5881bc;
                margin-left: 10rpx;
            }
        }
    }
}
</style>