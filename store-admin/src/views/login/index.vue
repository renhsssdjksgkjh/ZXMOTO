SS<template>
    <div class="page" :style="{ backgroundImage: loginBgStyle }">
        <el-card class="card">
            <el-form :model="form" :rules="rules" ref="formRef">
                <el-row :gutter="10">
                    <el-col :span="10">
                        <el-form-item prop="userName">
                            <el-input v-model="form.userName" placeholder="请输入用户名" clearable></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="10">
                        <el-form-item prop="password">
                            <el-input v-model="form.password" placeholder="请输入密码" clearable show-password></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="4">
                        <el-button class="submit" type="primary" :loading="loadStatus"
                            @click="login(formRef)">登录</el-button>
                    </el-col>
                    <el-col :span="12" v-if="errorCount >= 3">
                        <el-form-item prop="verifyCode">
                            <div style="display: flex;gap: 10px;">
                                <el-input v-model="form.verifyCode" type="text" maxlength="4"
                                    placeholder="请输入验证码"></el-input>
                                <canvas ref="canvasRef" width="120" height="40" @click="refreshCaptcha"
                                    class="captcha-canvas"></canvas>
                            </div>
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <el-checkbox v-model="rememberPwd" label="记住密码" />
        </el-card>
       <div class="verify-container">
        <!-- 遮罩层 -->
        <div class="verify-mask" v-show="showVerify"></div>
        
        <!-- 验证框 -->
        <div class="verify-box" v-show="showVerify">
        <slide-verify
            ref="dragVerify"
            :imgsrc="currentImageSrc"
            :isPassing.sync="isPassing"
            :showRefresh="true"
            text="请拖动滑块到最右端"
            successText="验证通过"
            handlerIcon="el-icon-d-arrow-right"
            successIcon="el-icon-circle-check"
            @refresh="reimg"
            @passcallback="handleVerifySuccess"
        />
        </div>
    </div>
    </div>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { reactive, ref, onMounted, nextTick, watch, computed } from 'vue'
import { adminLogin } from "@/api/admin.js"
import { ElMessage } from 'element-plus';
import { getBackgroundImg } from '@/api/index.js'

//导入滑动验证拼图
import dragVerifyImgChip from "@/components/dragVerifyImgChip";
import slideVerify from '@/components/slideVerify.vue';
let showVerify = ref(false);
let isPassing = ref(false);
let currentImageSrc = ref(require('@/assets/images/poster1.png'))
const imageList = [
  require('@/assets/images/poster1.png'),
  require('@/assets/images/poster2.png'),
];
 // 验证成功后隐藏
function handleVerifySuccess() {
      showVerify.value = false;
      isPassing.value = false;
      reimg()
    //   this.$refs.dragVerify.reset();//重置
}
//重置图片
function reimg() {
      // 方法1：随机切换图片
      const randomIndex = Math.floor(Math.random() * this.imageList.length);
      this.currentImageSrc = this.imageList[randomIndex];
    }
// 记录登录点击次数
function recordLoginAttempt() {
  let attempts = localStorage.getItem('loginAttempts');
  attempts = attempts ? parseInt(attempts) + 1 : 1;
  localStorage.setItem('loginAttempts', attempts);

  return attempts;
}

// 获取当前登录尝试次数
function getLoginAttempts() {
  return parseInt(localStorage.getItem('loginAttempts')) || 0;
}

// 重置登录尝试次数（如登录成功后）
function resetLoginAttempts() {
  localStorage.removeItem('loginAttempts');
}



const form = reactive({
    userName: '',
    password: '',
    verifyCode: ''
})
const rules = reactive({
    userName: [
        { required: true, message: '请输入用户名', trigger: "blur" }
    ],
    password: [
        { required: true, message: '请输入密码', trigger: "blur" }
    ],
    verifyCode: [
        { required: true, message: '请输入验证码', trigger: "blur" }
    ]
})
const router = useRouter()
const loadStatus = ref(false)
const formRef = ref(null)
const rememberPwd = ref(false)
const showCaptcha = ref(false)
const errorCount = ref(0)
// const       captchaUrl = '/api/captcha.jpg?t=' + Date.now() // 验证码图片URL
const canvasRef = ref(null);
const captchaText = ref('');
const verifyResult = ref(false);
const urlapi = process.env.NODE_ENV == 'development' ? '/api/' : ''


// 生成随机验证码字符
const generateRandomText = () => {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // 排除易混淆字符
    let result = '';
    for (let i = 0; i < 4; i++) {
        result += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return result;
};

// 生成随机颜色
const getRandomColor = () => {
    const r = Math.floor(Math.random() * 100);
    const g = Math.floor(Math.random() * 100);
    const b = Math.floor(Math.random() * 100);
    return `rgb(${r}, ${g}, ${b})`;
};

// 生成随机浅色（用于背景）
const getRandomLightColor = () => {
    const r = 200 + Math.floor(Math.random() * 56);
    const g = 200 + Math.floor(Math.random() * 56);
    const b = 200 + Math.floor(Math.random() * 56);
    return `rgb(${r}, ${g}, ${b})`;
};

// 绘制验证码
const drawCaptcha = () => {
    const canvas = canvasRef.value;
    if (!canvas) return;

    const ctx = canvas.getContext('2d');

    // 清空画布
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // 绘制背景
    ctx.fillStyle = getRandomLightColor();
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    // 绘制干扰线
    for (let i = 0; i < 5; i++) {
        ctx.strokeStyle = getRandomColor();
        ctx.beginPath();
        ctx.moveTo(
            Math.random() * canvas.width,
            Math.random() * canvas.height
        );
        ctx.lineTo(
            Math.random() * canvas.width,
            Math.random() * canvas.height
        );
        ctx.stroke();
    }

    // 绘制干扰点
    for (let i = 0; i < 30; i++) {
        ctx.fillStyle = getRandomColor();
        ctx.beginPath();
        ctx.arc(
            Math.random() * canvas.width,
            Math.random() * canvas.height,
            1, 0, 2 * Math.PI
        );
        ctx.fill();
    }

    // 绘制验证码字符
    ctx.font = `24px Arial`;
    ctx.textBaseline = 'middle';

    for (let i = 0; i < captchaText.value.length; i++) {
        const char = captchaText.value[i];

        // 设置随机颜色
        ctx.fillStyle = getRandomColor();

        // 设置随机位置
        const x = 15 + i * (canvas.width - 30) / 4;
        const y = canvas.height / 2;

        // 设置随机旋转角度
        const rotate = (Math.random() - 0.5) * 0.4; // 随机旋转±20度

        // 应用变换
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(rotate);
        ctx.fillText(char, 0, 0);
        ctx.restore();
    }
};

// 刷新验证码
const refreshCaptcha = () => {
    captchaText.value = generateRandomText();
    drawCaptcha();
    form.verifyCode = '';
};
// // 验证用户输入
// const verify = () => {
//     if (userInput.value.toUpperCase() === captchaText.value) {
//         verifyResult.value = true;
//         // alert('验证成功');
//     } else {
//         verifyResult.value = false;
//         // alert('验证码错误');
//         refreshCaptcha();

//     }
// };

if (localStorage.getItem('rememberUserinfo')) {
    let userInfo = JSON.parse(localStorage.getItem('rememberUserinfo'))
    form.userName = userInfo.userName
    form.password = userInfo.password
    rememberPwd.value = true
}

function login(formRef) {
    if (!formRef) return

    // 验证点击登录次数是否大于3次
    recordLoginAttempt()
    if(getLoginAttempts()>5){
        showVerify.value = true;
        resetLoginAttempts()//重置次数
       return;
    }
    formRef.validate(async (valid) => {
        if (valid) {
            if (!!canvasRef.value) {
                if (form.verifyCode.toUpperCase() != captchaText.value) {
                    refreshCaptcha();
                    return ElMessage.error('验证码错误')
                }
            }
            try {
                loadStatus.value = true
                let submitData = {
                    username: form.userName,
                    pwd: form.password
                }
                let res = await adminLogin(submitData)
                if (res.code == 200) {
                        resetLoginAttempts()//重置次数
                    let powerList = Object.values(res.data.powerlist)
                    if (powerList.includes('*') || powerList.includes('1')) {
                        ElMessage.success('登录成功')
                        sessionStorage.setItem('userInfo', JSON.stringify(res.data))
                        if (rememberPwd.value) {
                            localStorage.setItem('rememberUserinfo', JSON.stringify(form))
                        } else {
                            localStorage.removeItem('rememberUserinfo')
                        }
                        formRef.resetFields()
                        if (powerList.includes('*') || powerList.includes('14')) {
                            router.push('/order/admin/list')
                        } else if (powerList.includes('17')) {
                            router.push('/order/store/list')
                        }
                        errorCount.value = 0

                    } else {
                        ElMessage.error('该管理员无权限登录')
                    }
                } else {
                    ElMessage.error('登录失败')
                    errorCount.value++
                    if (!!canvasRef.value) {
                        refreshCaptcha();
                    }
                }
            } catch (error) {
                ElMessage.error(error)
                errorCount.value++
                if (!!canvasRef.value) {
                    refreshCaptcha();
                }

            } finally {
                loadStatus.value = false
            }
        }
    })
}

watch(() => canvasRef.value, (newValue, oldValue) => {
    if (!!newValue) {
        nextTick(() => {
            refreshCaptcha();
        });
    }
})

// 登录页背景图片动态绑定
const loginBgUrl = ref('')
const loginBgStyle = computed(() => {
  if (loginBgUrl.value) {
    return `url('${loginBgUrl.value}')`;
  }
  return '';
});

onMounted(async () => {
  try {
    const res = await getBackgroundImg({ field: 'backgroundImg' })
    if (res.code === 200 && res.data && res.data.data && res.data.data.value) {
      loginBgUrl.value = process.env.VUE_APP_BASE_URL+urlapi+res.data.data.value
    }
  } catch (e) {
    // 可选：处理异常
  }
})

</script>


<style lang="less" scoped>
/* 遮罩层样式 */
.verify-mask {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5); /* 半透明黑色 */
  z-index: 9998; /* 确保在内容上层 */
  pointer-events: auto; /* 阻止点击穿透 */
}

/* 验证框容器 */
.verify-box {
  user-select: none;
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  z-index: 9999; /* 确保在最上层 */
  background: #e7e7e7;
  padding: 20px;
  border-radius: 8px;
  box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.1);
}



.page {
    width: 100vw;
    height: 100vh;
    position: relative;
    background-size: cover;
    background-position: center center;
    background-repeat: no-repeat;
    background-image: v-bind(loginBgStyle);
    .card {
        width: 700px;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);

        .submit {
            width: 100%;
        }
    }
}
</style>