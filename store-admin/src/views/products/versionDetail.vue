<template>
    <div>
        <el-dialog title="版本详情" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="名称:" prop="name">
                            <el-input v-model="dialogForm.name" placeholder="请输入名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="价格:" prop="price">
                            <el-input v-model="dialogForm.price" placeholder="请输入价格"></el-input>
                        </el-form-item>
                    </el-col>
                   
                    <el-col :span="12" v-if="dialogForm?.img?.url">
                        <el-form-item label="图片:" prop="imgsid">
                            <el-image :preview-src-list="[getFullpath(dialogForm.img.url)]"
                                :src="getFullpath(dialogForm.img.url)"></el-image>
                        </el-form-item>
                    </el-col>
                     <el-col :span="12" v-if="showDmsFields">
                        <el-form-item label="DMS编码:" prop="dmsCode">
                            <el-input v-model="dialogForm.dmsCode" placeholder="请输入DMS编码"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="排序" prop="sort">
                            <el-input-number v-model="dialogForm.sort" :min="1" />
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
    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, inject } from 'vue';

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
const emits = defineEmits(['close', 'update']);
const dialogStatus = ref(props.status);
const dialogForm = reactive({
    ...JSON.parse(JSON.stringify(props.detailData)),
})

// 注入来自父级 detail.vue/add.vue 的 dmsState，并控制 DMS 字段显示
const providedDialogForm = inject('dmsState', null)
const showDmsFields = ref(true)
watch(
    () => providedDialogForm && providedDialogForm.dmsState,
    (val) => {
        const visible = val === 0
        showDmsFields.value = visible
        if (!visible) {
            dialogForm.dmsCode = ''
        }
    },
    { immediate: true }
)

const rules = reactive({
    name: [
        { required: true, message: '请输入名称', trigger: 'blur' }
    ],
    price: [
        { required: true, message: '请输入价格', trigger: 'blur' }
    ],
    imgsid: [
        { required: true, message: '请上传图片', trigger: 'change' }
    ],
    dmsCode: [
        { validator: (_r, v, cb) => {
            const need = (providedDialogForm && providedDialogForm.dmsState === 0)
            if (need && !v) return cb(new Error('请输入DMS编码'))
            return cb()
        }, trigger: 'blur' }
    ],
})
const submitStatus = ref(false)
const dialogFormRef = ref(null)

// 获取完整路径
function getFullpath(value) {
    if (value) {
        return process.env.VUE_APP_BASE_URL + value
    }
}

// 提交表单
async function submit() {
    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid, fields) => {
        if (valid) {
            emits('update', dialogForm)
            dialogStatus.value = false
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