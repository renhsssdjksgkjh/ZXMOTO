<template>
    <div>
        <el-dialog title="创建标签" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="标签名称:" prop="tag">
                            <el-input v-model="dialogForm.tag" placeholder="请输入标签名称"></el-input>
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="53">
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
import { storeTagAdd } from "@/api/store.js"

const props = defineProps({
    status: {
        type: Boolean,
        default: false
    },
});
const emits = defineEmits(['close', 'refresh']);
const dialogStatus = ref(props.status);
const dialogForm = reactive({})

const rules = reactive({
    tag: [
        { required: true, message: '请输入标签名称', trigger: 'blur' }
    ]
})
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const submitStatus = ref(false)
const dialogFormRef = ref(null)


// 提交表单
async function submit() {

    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid, fields) => {
        if (valid) {
            try {
                submitStatus.value = true
                let submitData = {
                    aid: userInfo.id,
                    ...dialogForm
                }
                let res = await storeTagAdd(submitData)
                if (res.code == 200) {
                    ElMessage.success('提交成功')
                    dialogStatus.value = false
                    emits('refresh')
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
