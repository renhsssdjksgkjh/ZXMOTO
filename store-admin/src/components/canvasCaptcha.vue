<template>
    <div class="captcha-container">
        <canvas ref="canvasRef" :width="width" :height="height" @click="refreshCaptcha" class="captcha-canvas"></canvas>
        <input v-model="userInput" type="text" placeholder="请输入验证码" maxlength="4" class="captcha-input">
        <button @click="verify" class="captcha-button">验证</button>
    </div>
</template>

<script setup>
import { ref, onMounted, nextTick } from 'vue';

// 组件props
const props = defineProps({
    width: {
        type: Number,
        default: 120
    },
    height: {
        type: Number,
        default: 40
    },
    charLength: {
        type: Number,
        default: 4
    },
    fontSize: {
        type: Number,
        default: 24
    }
});

// 组件状态
const canvasRef = ref(null);
const userInput = ref('');
const captchaText = ref('');
const verifyResult = ref(false);

// 生成随机验证码字符
const generateRandomText = () => {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // 排除易混淆字符
    let result = '';
    for (let i = 0; i < props.charLength; i++) {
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
    ctx.font = `${props.fontSize}px Arial`;
    ctx.textBaseline = 'middle';

    for (let i = 0; i < captchaText.value.length; i++) {
        const char = captchaText.value[i];

        // 设置随机颜色
        ctx.fillStyle = getRandomColor();

        // 设置随机位置
        const x = 15 + i * (canvas.width - 30) / props.charLength;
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
    userInput.value = '';
    verifyResult.value = false;
};

// 验证用户输入
const verify = () => {
    if (userInput.value.toUpperCase() === captchaText.value) {
        verifyResult.value = true;
        alert('验证成功');
    } else {
        verifyResult.value = false;
        alert('验证码错误');
        refreshCaptcha();
    }
};

// 组件挂载后初始化
onMounted(() => {
    nextTick(() => {
        refreshCaptcha();
    });
});
</script>

<style scoped>
.captcha-container {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 20px 0;
}

.captcha-canvas {
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.captcha-input {
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    width: 120px;
}

.captcha-button {
    padding: 8px 16px;
    background-color: #409eff;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.captcha-button:hover {
    background-color: #368ee0;
}
</style>  