<template>
    <div>
        <el-dialog title="颜色详情" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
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
                            <el-input v-model="dialogForm.price" placeholder="请输入价格,建议填写各版本（若有）中最低价"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="货物总数:">
                            <el-input v-model="dialogForm.stock" placeholder="留空表示不限库存" type="number"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="剩余库存:">
                            <el-input :model-value="leftStockDisplay" disabled></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="图片:" prop="imgsid">
                            <el-upload v-model:file-list="fileList" list-type="picture-card" accept="image/*"
                                :action="action" :data="uploadImgdata" :name="uploadImgName" :limit="1"
                                :on-preview="onPreview" :on-success="onUploadSuccess" :on-remove="onUploadRemove">
                                <el-button type="primary" size="small">选择图片</el-button>
                            </el-upload>
                        </el-form-item>
                    </el-col>
                    <el-col :span="24">
                        <el-form-item label="版本:" prop="version">
                            <el-tag style="margin: 0 5px;" v-for="(item, index) in dialogForm.version" :key="index" round
                                closable @click="versionClick(item)" @close="versionDel(index)"
                                :type="item.id ? 'primary' : 'success'" effect="plain">
                                {{ item.name }}
                            </el-tag>
                            <el-button type="primary" size="small" round @click="addVersion">新增</el-button>
                        </el-form-item>
                    </el-col>
                    <el-col :span="24">
                        <el-form-item label="添加件:" prop="addition">
                            <el-tag style="margin: 0 5px;" v-for="(item, index) in dialogForm.addition" :key="index" round
                                closable @click="additionClick(item)" @close="additionDel(index)"
                                :type="item.id ? 'primary' : 'success'" effect="plain">
                                {{ item.name }}
                            </el-tag>
                            <el-button type="primary" size="small" round @click="addAddition">新增</el-button>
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
        <addVersionDialog v-if="addVersionStatus" :status="addVersionStatus" @close="addVersionClose" @add="addVersionData">
        </addVersionDialog>
        <addAdditionDialog v-if="addAdditionStatus" :status="addAdditionStatus" @close="addAdditionClose"
            @add="addAdditionData">
        </addAdditionDialog>
        <versionDetail v-if="versionDetailStatus" :status="versionDetailStatus" :detailData="versionDetailData"
            @close="versionDetailClose" @update="versionUpdate">
        </versionDetail>
        <additionDetail v-if="additionDetailStatus" :status="additionDetailStatus" :detailData="additionDetailData"
            @close="additionDetailClose" @update="additionUpdate">
        </additionDetail>
    </div>
</template>

<script setup>
import { ref, reactive, computed, defineProps, defineEmits, watch } from 'vue';
import addVersionDialog from './addVersion.vue'
import addAdditionDialog from './addAddition.vue'
import versionDetail from './versionDetail.vue'
import additionDetail from './additionDetail.vue'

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
/** 接口 left_stock 可能为数字或文案（如「无限制」），勿用 type="number" */
const leftStockDisplay = computed(() => {
    const v = dialogForm.left_stock
    if (v === null || v === undefined || v === '') return '0'
    return v
})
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
})

const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const submitStatus = ref(false)
const dialogFormRef = ref(null)
const addVersionStatus = ref(false)
const addAdditionStatus = ref(false)
const versionDetailStatus = ref(false)
const additionDetailStatus = ref(false)
const versionDetailData = ref(reactive({}))
const additionDetailData = ref(reactive({}))

const uploadImgName = 'source'
const uploadImgdata = {
    'adminid': userInfo.id,
    'type': 1
}
const fileList = ref([])
const action = process.env.NODE_ENV == 'development' ? '/api/index/uploadSource' : process.env.VUE_APP_BASE_URL + 'index/uploadSource'
const dialogImageUrl = ref('')
const dialogVisible = ref(false)

// 获取完整路径
function getFullpath(value) {
    if (value) {
        return process.env.VUE_APP_BASE_URL + value
    }
}

function initFileListFromImg() {
    fileList.value = []
    const img = dialogForm.img
    if (img && typeof img === 'object' && !Array.isArray(img) && img.url) {
        fileList.value = [{
            uid: Date.now(),
            name: String(img.url).split('/').pop() || 'image',
            url: getFullpath(img.url),
            status: 'success'
        }]
    }
}
initFileListFromImg()

function onPreview(file) {
    dialogImageUrl.value = file.url
    dialogVisible.value = true
}

function onUploadSuccess(response) {
    dialogForm.imgsid = response.data.sid
    dialogFormRef.value?.clearValidate('imgsid')
}

function onUploadRemove() {
    dialogForm.imgsid = ''
    dialogForm.img = []
}

// 版本详情
function versionClick(value) {
    if ('id' in value) {
        versionDetailData.value = reactive(value)
        versionDetailStatus.value = true
    }
}

// 版本修改
function versionUpdate(value) {
    if ('id' in value) {
        let index = dialogForm.version.findIndex(item => item.id == value.id)
        dialogForm.version.splice(index, 1, value)
    }
}

// 版本详情关闭
function versionDetailClose() {
    versionDetailStatus.value = false
}

// 添加件详情
function additionClick(value) {
    if ('id' in value) {
        additionDetailData.value = reactive(value)
        additionDetailStatus.value = true
    }
}

// 添加件详情关闭
function additionDetailClose() {
    additionDetailStatus.value = false
}

// 添加件修改
function additionUpdate(value) {
    if ('id' in value) {
        let index = dialogForm.addition.findIndex(item => item.id == value.id)
        dialogForm.addition.splice(index, 1, value)
    }
}


// 移除版本
function versionDel(value) {
    dialogForm.version.splice(value, 1)
}

// 移除添加件
function additionDel(value) {
    dialogForm.addition.splice(value, 1)
}

// 添加版本数据
function addVersionData(value) {
    dialogForm.version.push(value)
}

// 添加添加件数据
function addAdditionData(value) {
    dialogForm.addition.push(value)
}

// 新增版本
function addVersion() {
    addVersionStatus.value = true
}
// 新增版本关闭
function addVersionClose() {
    addVersionStatus.value = false
}

// 新增添加件
function addAddition() {
    addAdditionStatus.value = true
}

// 新增添加件关闭
function addAdditionClose() {
    addAdditionStatus.value = false
}

// 提交表单
async function submit() {
    if (fileList.value.length) {
        const fromUpload = fileList.value.map(item => item.response?.data?.sid).filter(Boolean)
        if (fromUpload.length) {
            dialogForm.imgsid = fromUpload.join(',')
        }
    }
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