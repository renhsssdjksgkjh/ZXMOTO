<template>
    <div>
        <el-dialog title="新增" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="字段名称:" prop="field">
                            <el-input v-model="dialogForm.field" placeholder="请输入字段名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="字段描述信息:" prop="desc">
                            <el-input v-model="dialogForm.desc" placeholder="请输入字段描述信息"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="富文本内容:" prop="value">
                            <el-input v-model="dialogForm.value" placeholder="请输入富文本内容"></el-input>
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="61">
                        <template #content>
                            <el-button type="primary" size="small" :loading="submitStatus" :disabled="submitStatus"
                                @click="submit">提交</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </el-dialog>
    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch } from 'vue';
import { ElMessage } from 'element-plus';
import { updateSysInfo } from '@/api/backstage'

const props = defineProps({
    status: {
        type: Boolean,
        default: false
    },
});
const emits = defineEmits(['close', 'refresh']);
const dialogStatus = ref(props.status);
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const dialogForm = reactive({

})
const dialogFormRef = ref(null)
const rules = reactive({
    field: [
        { required: true, message: '请输入字段名称', trigger: 'blur' }
    ]
})
const submitStatus = ref(false)




// 提交表单
async function submit() {
    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid, fields) => {
        if (valid) {
            try {
                submitStatus.value = true
                let res = await updateSysInfo({
                    ...dialogForm,
                    aid: userInfo.id
                })
                if (res.code == 200) {
                    ElMessage.success('提交成功')
                    dialogStatus.value = false
                    emits('refresh')
                } else {
                    ElMessage.error('提交失败')
                }
            } catch (error) {
                console.error(error);
                ElMessage.error('提交失败')
            } finally {
                submitStatus.value = false
            }
        }
    })
}

// 关闭弹窗
function close() {
    emits('close');
}

watch(() => props.status, (newValue) => {
    dialogStatus.value = newValue;
})
</script>