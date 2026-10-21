<template>
    <view class="profile-container">
        <form>
            <!-- 昵称 -->
            <view class="form-item">
                <text class="label required">昵称</text>
                <input class="input" type="text" v-model="formData.nickname" placeholder="请输入昵称" />
            </view>

            <!-- 真实姓名 -->
            <view class="form-item">
                <text class="label required">真实姓名</text>
                <input class="input" type="text" v-model="formData.realname" placeholder="请输入真实姓名" />
            </view>

            <!-- 头像 -->
            <view class="form-item">
                <text class="label required">头像</text>
                <view v-if="!formData.headimg" @tap.stop="updateImg"
                    style="background-color: #f8f8f8;width: 200rpx;height: 200rpx;text-align: center;position: relative;">
                    <uni-icons style="position: absolute;top: 50%;left: 50%;transform: translate(-50%,-50%);"
                        type="plusempty" color="#808080" size="80"></uni-icons>
                </view>
                <image @tap.stop="updateImg" v-else :src="formData.headimg" style="width: 200rpx;height: 200rpx;"></image>
            </view>

            <!-- 身份证号 -->
            <view class="form-item">
                <text class="label required">身份证号</text>
                <input class="input" type="idcard" v-model="formData.idnumber" placeholder="请输入身份证号" maxlength="18" />
            </view>

            <!-- 性别 -->
            <view class="form-item">
                <text class="label required">性别</text>
                <uni-data-checkbox v-model="formData.sex" :localdata="sexList"></uni-data-checkbox>
            </view>

            <!-- 联系方式 -->
            <view class="form-item">
                <text class="label required">联系方式</text>
                <input class="input" type="number" v-model="formData.phone" placeholder="请输入手机号码" maxlength="11" />
            </view>

            <!-- 提交按钮 -->
            <button class="submit-btn" @tap.stop="submit">保存</button>
        </form>
    </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { updateInfo, getInfo } from "@/api/user.js"

const formData = reactive({
    id: "",
    nickname: "",
    realname: "",
    headimg: '',
    idnumber: '',
    sex: '',
    phone: '',
})
const sexList = ref([
    {
        text: '男',
        value: 1
    },
    {
        text: '女',
        value: 2
    },
    {
        text: '未填写',
        value: 0
    },
])
const sourceId = ref('')

// 上传图片
function updateImg() {
    uni.chooseImage({
        count: 1,
        success(res) {
            const tempFilePaths = res.tempFilePaths;
            formData.headimg = res.tempFiles[0].path
            uni.uploadFile({
                url: 'https://jcxcx.cqzxmoto.com/index/uploadSource', // 你的上传接口地址
                filePath: tempFilePaths[0],
                name: 'source', // 这里根据后端需要的字段来定义
                formData: {
                    'id': formData.id, // 其他要传的参数
                    'type': 1
                },
                success: (uploadFileRes) => {
                    let obj = JSON.parse(uploadFileRes.data)
                    if (obj.code == 200) {
                        sourceId.value = obj.data.sid
                    }
                    // 处理上传成功的结果
                },
                fail: (uploadFileErr) => {
                    // 处理上传失败的情况
                }
            });
        }
    });
}

// 提交
async function submit() {
    // 验证表单
    if (!formData.nickname.trim()) {
        uni.showToast({
            title: '请输入昵称',
            icon: 'none'
        })
        return
    }
    if (!formData.realname.trim()) {
        uni.showToast({
            title: '请输入真实姓名',
            icon: 'none'
        })
        return
    }
    if (!formData.headimg) {
        uni.showToast({
            title: '请上传头像',
            icon: 'none'
        })
        return
    }
    if (!/(^\d{15}$)|(^\d{18}$)|(^\d{17}(\d|X|x)$)/.test(formData.idnumber)) {
        uni.showToast({
            title: '请输入正确的身份证号',
            icon: 'none'
        })
        return
    }
    if (!formData.sex) {
        uni.showToast({
            title: '请选择性别',
            icon: 'none'
        })
        return
    }
    if (!/^1[3-9]\d{9}$/.test(formData.phone)) {
        uni.showToast({
            title: '请输入正确的联系方式',
            icon: 'none'
        })
        return
    }

    let info = await updateInfo({
        id: formData.id,
        nickname: formData.nickname,
        realname: formData.realname,
        idnumber: formData.idnumber,
        sex: formData.sex,
        imgsid: sourceId.value,
        phone: formData.phone,
    })
    if (info.code == 200) {
        // 设置本地用户信息（合并写回，避免丢失 openid 等关键字段）
        const oldUserInfo = uni.getStorageSync('userInfo') || {}
        const mergedUserInfo = {
            ...oldUserInfo,
            ...formData,
            openid: oldUserInfo.openid || '',
        }
        uni.setStorageSync('userInfo', mergedUserInfo)
        uni.showToast({
            title: '保存成功',
            icon: 'success',
            success: () => {
                setTimeout(() => {
                    uni.navigateBack()
                }, 1500)
            }
        })
    } else {
        uni.showToast({
            title: '保存失败',
            icon: 'error',
        })
    }
}

// 获取用户基本信息
async function getUserInfo() {
    let userInfo = uni.getStorageSync('userInfo')
    let res = await getInfo(userInfo.id)
    if (res.code !== 200) return
    formData.id = userInfo.id
    formData.nickname = res.data.nickname ? res.data.nickname : ''
    formData.realname = res.data.realname ? res.data.realname : ''
    if (res.data?.img?.url) formData.headimg = uni.$api + '/' + res.data.img.url
    formData.idnumber = res.data.idnumber ? res.data.idnumber : ''
    formData.sex = res.data.sex ? res.data.sex : 0
    formData.phone = res.data.phone ? res.data.phone : ''
}

onLoad(() => {
    getUserInfo()
})
</script>

<style lang="less">
.profile-container {
    padding: 30rpx;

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
            width: 90%;
            height: 80rpx;
            background-color: #f8f8f8;
            border-radius: 8rpx;
            padding: 0 20rpx;
            font-size: 28rpx;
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