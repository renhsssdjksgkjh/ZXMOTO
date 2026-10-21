<template>
    <div>
        <el-dialog title="详情" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="角色名称:" prop="role">
                            <el-input v-model="dialogForm.role" placeholder="请输入角色名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <template v-for="power in powers">
                        <el-col :span="12">
                            <el-form-item :label="`${power.powerdesc}:`">
                                <el-switch v-model="powersObj[power.power]" @change="powerChange" />
                            </el-form-item>
                        </el-col>
                    </template>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="3">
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
import { ref, reactive, defineProps, defineEmits, watch } from 'vue';
import { ElMessage } from 'element-plus';
import { powersList, addRole } from '@/api/admin.js'

const props = defineProps({
    status: {
        type: Boolean,
        default: false
    },
});
const dialogStatus = ref(props.status);
const dialogForm = reactive({})
const dialogFormRef = ref(null)
const rules = reactive({
    role: [
        { required: true, message: '请输入角色名称', trigger: 'blur' }
    ],
})
const emits = defineEmits(['close', 'refresh']);
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const powers = ref([])
const powersObj = reactive({})
const submitStatus = ref(false)

// 获取权限列表
async function getPowerList() {
    try {
        let res = await powersList({
            aid: userInfo.id,
            showtype: 2
        })
        if (res.code == 200) {
            powers.value = res.data
            getInitPower()
        }
    } catch (error) {
        console.error(error);
    }
}
getPowerList()

// 获得初始已有权限
function getInitPower() {
    for (let i = 0; i < powers.value.length; i++) {
        if (powers.value[i].iscommon) {
            powersObj[powers.value[i].power] = true
        }
    }
    powerChange()
}

// 权限改变
function powerChange() {
    dialogForm.powerlist = powers.value.filter(item => powersObj[item.power]).map(item => (item.id)).join(',')
}

// 提交
async function submit() {
    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid, fields) => {
        if (valid) {
            try {
                submitStatus.value = true
                let res = await addRole({
                    aid: userInfo.id,
                    ...dialogForm
                })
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

// 关闭弹窗
function close() {
    emits('close');
}

watch(() => props.status, (newValue) => {
    dialogStatus.value = newValue;
})

</script>
