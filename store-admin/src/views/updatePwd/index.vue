<template>
    <div class="content">
        <el-card class="card">
            <div style="text-align: center;margin-bottom: 20px;font-size: 20px;font-weight: 700;">修改当前管理员密码</div>
            <el-form :model="form" :rules="rules" ref="formRef" style="width: 50%;margin: 0 auto;" label-width="auto">
                <el-form-item label="当前密码:" prop="oldPwd">
                    <el-input v-model="form.oldPwd" placeholder="请输入当前密码" clearable show-password></el-input>
                </el-form-item>
                <el-form-item label="新密码:" prop="newPwd">
                    <el-input v-model="form.newPwd" placeholder="请输入新密码" clearable show-password></el-input>
                </el-form-item>
                <el-form-item label="确认新密码:" prop="pwds">
                    <el-input v-model="form.pwds" placeholder="请确认新密码" clearable show-password></el-input>
                </el-form-item>
                <div style="display: flex;justify-content: center;">
                    <el-button :loading="loadStatus" type="primary" @click="submit">提交</el-button>
                </div>
            </el-form>
        </el-card>
    </div>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { ref, reactive } from 'vue'
import { ElMessage } from 'element-plus'
import { adminUpdatePwd } from "@/api/admin.js"

const form = reactive({
    oldPwd: '',
    newPwd: '',
    pwds: ''
})
const formRef = ref(null)
const rules = reactive({
    oldPwd: [
        { required: true, message: '请输入当前密码', trigger: 'blur' },
    ],
    newPwd: [
        { required: true, message: '请输入新密码', trigger: 'blur' },
        { min: 6, message: '长度不低于6位', trigger: 'blur' }
    ],
    pwds: [
        { required: true, message: '请确认新密码', trigger: 'blur' },
        { min: 6, message: '长度不低于6位', trigger: 'blur' }
    ],
})
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const loadStatus = ref(false)
let router = useRouter()

async function submit() {
    if (!formRef.value) return
    await formRef.value.validate(async (valid, fields) => {
        if (valid) {
            if (form.pwds != form.newPwd) return ElMessage.error('两次密码不一样')
            loadStatus.value = true
            try {
                let res = await adminUpdatePwd({
                    aid: userInfo.id,
                    oldpwd: form.oldPwd,
                    newpwd: form.newPwd,
                })
                if (res.code == 200) {
                    console.log('===>', res.data);
                    ElMessage.success('修改成功,1秒后返回登录页面')
                    sessionStorage.removeItem('userInfo')
                    setTimeout(() => {
                        router.push('/login')
                    }, 1000);
                } else {
                    ElMessage.error('修改失败')
                }
            } catch (error) {
                console.error(error);
            } finally {
                loadStatus.value = false
            }
        }
    })
}

</script>