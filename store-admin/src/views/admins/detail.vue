<template>
    <div>
        <el-dialog title="详情" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="id:" prop="id">
                            <el-input v-model="dialogForm.id" disabled></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="管理员名称:" prop="username">
                            <el-input v-model="dialogForm.username" disabled></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="角色:" prop="roleids">
                            <el-select v-model="dialogForm.roleids" multiple>
                                <el-option v-for="role in roleList" :key="role.id" :label="role.role" :value="role.id" />
                            </el-select>
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="65">
                        <template #content>
                            <el-button v-if="!dialogForm.issystem" type="primary" size="small" :loading="submitStatus"
                                :disabled="submitStatus" @click="submit">提交</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </el-dialog>
    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance } from 'vue';
import { ElMessage } from 'element-plus';
import { rolesList, setRole } from '@/api/admin.js'
import permission from '@/components/permission.vue'


const props = defineProps({
    status: {
        type: Boolean,
        default: false
    },
    detailData: {
        type: Object,
        default: {}
    }
});
const dialogStatus = ref(props.status);
const initForm = reactive({
    ...JSON.parse(JSON.stringify(props.detailData)),
    roleids: JSON.parse(JSON.stringify(props.detailData)).roleids.split(',').map(Number)
})
const dialogForm = reactive({
    ...JSON.parse(JSON.stringify(props.detailData)),
    roleids: JSON.parse(JSON.stringify(props.detailData)).roleids.split(',').map(Number)
})
console.log(dialogForm);
const dialogFormRef = ref(null)
const rules = reactive({})
const emits = defineEmits(['close', 'refresh']);
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const roleList = ref([])
const submitStatus = ref(false)
const lodash = getCurrentInstance().appContext.config.globalProperties.$lodash


// 获取角色列表
async function getRoles() {
    try {
        let res = await rolesList({
            aid: userInfo.id
        })
        if (res.code == 200) {
            let num = res.data.count
            let ress = await rolesList({
                aid: userInfo.id,
                num
            })
            if (ress.code == 200) {
                console.log(ress.data.data);
                roleList.value = ress.data.data
            }
        }
    } catch (error) {
        console.error(error);
    }
}
getRoles()

// 提交
async function submit() {
    if (!lodash.isEqual(dialogForm, initForm)) {
        if (!dialogFormRef.value) return
        await dialogFormRef.value.validate(async (valid, fields) => {
            if (valid) {
                let submitData = {
                    aid: userInfo.id,
                    opaid: dialogForm.id
                };
                for (const [key, value] of Object.entries(dialogForm)) {
                    if (!lodash.isEqual(value, initForm?.[key] ?? null)) {
                        submitData[key] = value;
                    }
                }
                if ('roleids' in submitData) {
                    submitData.roleids = submitData.roleids.join(',')
                }
                try {
                    submitStatus.value = true
                    let res = await setRole(submitData)
                    if (res.code == 200) {
                        ElMessage.success('提交成功')
                        dialogStatus.value = false
                        emits('refresh')
                    } else {
                        ElMessage.error('提交失败')
                    }
                } catch (error) {
                    ElMessage.error('提交失败')
                } finally {
                    submitStatus.value = false
                }
            }
        })
    }
}

// 关闭弹窗
function close() {
    emits('close');
}

watch(() => props.status, (newValue) => {
    dialogStatus.value = newValue;
})

</script>
