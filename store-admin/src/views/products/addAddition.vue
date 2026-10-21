<template>
    <div>
        <el-dialog title="新增添加件" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="名称:" prop="name">
                            <el-input v-model="dialogForm.name" placeholder="请输入名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="价格:" prop="addpay">
                            <el-input v-model="dialogForm.addpay" placeholder="请输入价格"></el-input>
                        </el-form-item>
                    </el-col>                   
                    <el-col :span="12">
                        <el-form-item label="图片:" prop="imgsid">
                            <el-upload v-model:file-list="fileList" list-type="picture-card" accept="image/*"
                                :action="action" :data="uploadImgdata" :name="uploadImgName" :limit="1"
                                :on-preview="onPreview">
                                <el-button type="primary" size="small">选择图片</el-button>
                            </el-upload>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="showDmsFields">
                        <el-form-item label="DMS名称:" prop="dmsName">
                            <el-input v-model="dialogForm.dmsName" placeholder="请输入DMS名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="类目:" prop="cateid">
                            <el-select v-model="dialogForm.cateid" placeholder="请选择类目">
                                <el-option v-for="item in catesList" :label="item.name" :value="item.id"
                                    :key="item.id"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <el-button type="primary" size="small" :loading="submitStatus" :disabled="submitStatus"
                        @click="submit">提交</el-button>
                </div>
            </template>
        </el-dialog>
        <el-dialog v-model="dialogVisible" :show-close="false">
            <el-image :src="dialogImageUrl"></el-image>
        </el-dialog>

    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, inject } from 'vue';
import { cateList } from '@/api/products.js'

const props = defineProps({
    status: {
        type: Boolean,
        default: false
    },
});
const emits = defineEmits(['close', 'add']);
const dialogStatus = ref(props.status);
const dialogForm = reactive({
    name: '',
    dmsName: '',
    sid: '',
    cateid: '',
    addpay: '',
    status: 1
})
const rules = reactive({
    name: [
        { required: true, message: '请输入名称', trigger: 'blur' }
    ],
    addpay: [
        { required: true, message: '请输入价格', trigger: 'blur' }
    ],
    dmsName: [
        { required: true, message: '请输入DMS名称', trigger: 'blur' }
    ],
    cateid: [
        { required: true, message: '请选择类目', trigger: 'change' }
    ]
})

// 注入来自 detail.vue 的 dmsState（响应式对象）
const providedDialogForm = inject('dmsState', null)

// 基于 dmsState 实时控制 DMS 相关字段显示
const showDmsFields = ref(true)
watch(
    () => providedDialogForm && providedDialogForm.dmsState,
    (val) => {
        const visible = val === 0 // 0: 上传 显示DMS
        showDmsFields.value = visible
        if (!visible) {
            dialogForm.dmsName = ''
        }
    },
    { immediate: true }
)

const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const submitStatus = ref(false)
const dialogFormRef = ref(null)
const catesList = ref([])

const uploadImgName = 'source'
const uploadImgdata = {
    'adminid': userInfo.id,
    'type': 1
}
const fileList = ref([])
const action = process.env.NODE_ENV == 'development' ? '/api/index/uploadSource' : process.env.VUE_APP_BASE_URL + 'index/uploadSource'
const dialogImageUrl = ref('')
const dialogVisible = ref(false)

// 预览图片
function onPreview(file) {
    dialogImageUrl.value = file.url
    dialogVisible.value = true
}

// 提交表单
async function submit() {
    if (fileList.value.length) {
        dialogForm.sid = fileList.value.map(item => (item.response.data.sid)).join(',')
    }
    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid, fields) => {
        if (valid) {
            emits('add', dialogForm)
            dialogStatus.value = false
        }
    })
}

async function getCates() {
    try {
        let res = await cateList({
            aid: userInfo.id
        })
        if (res.code == 200) {
            catesList.value = res.data.data
        }
    } catch (error) {
        console.error(error);
    }
}
getCates()

// 关闭弹窗
function close() {
    emits('close');
}

watch(() => props.status, (newValue) => {
    dialogStatus.value = newValue;
})

</script>


<style lang="less" scoped>
:deep(.el-upload--picture-card) {
    width: 100px;
    height: 100px;
    line-height: 100px;
}

:deep(.el-upload-list--picture-card .el-upload-list__item) {
    width: 100px;
    height: 100px;
    position: relative;
}

:deep(.el-upload-list--picture-card .el-upload-list__item-thumbnail) {
    width: 100%;
    height: 100%;
    object-fit: scale-down;
}

:deep(.el-upload-list--picture-card .el-progress) {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 50px !important;
    margin-top: 0 !important;
}

:deep(.el-upload-list--picture-card .el-progress-circle) {
    width: 50px !important;
    height: 50px !important;
}

:deep(.el-upload-list--picture-card .el-progress__text) {
    font-size: 12px !important;
    transform: translateY(-5px);
}
</style>