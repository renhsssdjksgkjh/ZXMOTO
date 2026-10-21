<template>
    <div>
        <el-dialog title="新增" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="管理员账号:" prop="username">
                            <el-input v-model="dialogForm.username" placeholder="请输入管理员账号"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="管理员密码:" prop="pwd">
                            <el-input v-model="dialogForm.pwd" placeholder="请输入管理员密码"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="角色:" prop="roleids">
                            <el-select v-model="dialogForm.roleids" multiple collapse-tags placeholder="请选择角色">
                                <el-option v-for="role in roles" :key="role.id" :label="role.role" :value="role.id" />
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="dialogForm.roleids.includes(2)">
                        <el-form-item label="门店:" prop="storeids">
                            <el-select v-model="dialogForm.storeids" multiple collapse-tags placeholder="请选择门店">
                                <el-option v-for="store in stores" :key="store.id" :label="store.name" :value="store.id" />
                            </el-select>
                        </el-form-item>
                    </el-col>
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
import { rolesList } from '@/api/admin'
import { storeList } from '@/api/store'
import { addAdmin } from '@/api/admin.js'
import permission from '@/components/permission.vue'


const props = defineProps({
    status: {
        type: Boolean,
        default: false
    },
});
const dialogStatus = ref(props.status);
const dialogForm = reactive({
    pwd: '123456',
    roleids: []
})
const dialogFormRef = ref(null)
const rules = reactive({
    username: [
        { required: true, message: '请输入管理员账号', trigger: 'blur' }
    ],
    roleids: [
        { required: true, message: '请选择角色', trigger: 'change' }
    ],
    storeids: [
        { required: true, message: '请选择门店', trigger: 'change' }
    ]
})
const emits = defineEmits(['close', 'refresh']);
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const submitStatus = ref(false)
const roles = ref([])
const stores = ref([])


// 获取门店
async function getStores() {
    try {
        let res = await storeList({
            aid: userInfo.id
        })
        if (res.code == 200) {
            let num = res.data.count
            let ress = await storeList({
                aid: userInfo.id,
                num
            })
            if (ress.code == 200) {
                stores.value = ress.data.data
            }
        }
    } catch (error) {
        console.error(error);
    }
}
getStores()

// 获取角色列表
async function getRoles() {
    try {
        let res = await rolesList({
            aid: userInfo.id,
        })
        if (res.code == 200) {
            let num = res.data.count
            let ress = await rolesList({
                aid: userInfo.id,
                num,
            })
            if (ress.code == 200) {
                roles.value = ress.data.data
            }
        }
    } catch (error) {
        console.error(error);
    }
}
getRoles()

// 提交
async function submit() {
    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid, fields) => {
        if (valid) {
            if (!dialogForm.roleids.includes(2)) delete dialogForm.storeids
            let submitData = {
                aid: userInfo.id,
                pwd: dialogForm.pwd,
                username: dialogForm.username,
                roleids: dialogForm.roleids.join(',')
            }
            if (dialogForm.storeids) submitData['storeids'] = dialogForm.storeids.join(',')
            try {
                submitStatus.value = true
                let res = await addAdmin(submitData)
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
