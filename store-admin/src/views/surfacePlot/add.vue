<template>
    <div>
        <el-dialog title="新增封面图" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="主图:" prop="sid">
                            <el-upload v-model:file-list="fileList" list-type="picture-card" accept="image/*"
                                :action="action" :data="uploadImgdata" :name="uploadImgName" :limit="1"
                                :on-preview="onPreview">
                                <el-button type="primary" size="small">选择图片</el-button>
                            </el-upload>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="跳转类型" prop="type">
                            <el-select v-model="dialogForm.type" placeholder="请选择跳转类型">
                                <el-option label="商品" :value="1"></el-option>
                                <el-option label="外链" :value="2"></el-option>
                                <el-option label="不跳转" :value="0"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="dialogForm.type == 1">
                        <el-form-item label="跳转商品" prop="pid">
                            <el-select v-model="dialogForm.pid" placeholder="请选择跳转商品" no-data-text="无可选择的商品">
                                <el-option v-for="product in productsList" :label="product.name" :value="product.id"
                                    :key="product.id"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="dialogForm.type == 2">
                        <el-form-item label="外链" prop="link">
                            <el-input v-model="dialogForm.link" placeholder="请输入外链地址"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="排序:" prop="sort">
                            <el-input-number style="width: 100%;" v-model="dialogForm.sort" :min="1" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="开始时间" prop="starttime">
                            <el-date-picker style="width: 100%;" v-model="dialogForm.starttime"
                                :disabled-date="disabledStarttime" value-format="YYYY-MM-DD HH:mm:ss" type="datetime"
                                placeholder="请选择开始时间" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="结束时间" prop="endtime">
                            <el-date-picker style="width: 100%;" v-model="dialogForm.endtime"
                                :disabled-date="disabledEndtime" value-format="YYYY-MM-DD HH:mm:ss" type="datetime"
                                placeholder="请选择开始时间" />
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="50">
                        <template #content>
                            <el-button type="primary" size="small" :loading="submitStatus" :disabled="submitStatus"
                                @click="submit">提交</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </el-dialog>
        <el-dialog v-model="dialogVisible" :show-close="false">
            <el-image :src="dialogImageUrl"></el-image>
        </el-dialog>
    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch } from 'vue';
import { ElMessage } from 'element-plus';
import { productList } from '@/api/products'
import { sufacePlotAdd } from '@/api/backstage'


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
    type: 0,
    sort: 1
})
const dialogFormRef = ref(null)
const rules = reactive({
    sid: [
        { required: true, message: '请选择图片', trigger: 'change' }
    ],
    type: [
        { required: true, message: '请选择跳转类型', trigger: 'change' }
    ],
    pid: [
        { required: true, message: '请选择跳转商品', trigger: 'change' }
    ],
    link: [
        { required: true, message: '请输入外链', trigger: 'blur' }
    ],
    sort: [
        { required: true, message: '请选择排序', trigger: 'change' }
    ],
})
const submitStatus = ref(false)
const productsList = ref([])

const uploadImgName = 'source'
const uploadImgdata = {
    'adminid': userInfo.id,
    'type': 1
}
const fileList = ref([])
const action = process.env.NODE_ENV == 'development' ? '/api/index/uploadSource' : process.env.VUE_APP_BASE_URL + 'index/uploadSource'
const dialogImageUrl = ref('')
const dialogVisible = ref(false)


function disabledStarttime(time) {
    return time.getTime() <= new Date().getTime()
}

function disabledEndtime(time) {
    if (dialogForm.starttime) {
        return time.getTime() <= new Date(dialogForm.starttime).getTime()
    } else {
        return time.getTime() <= new Date().getTime()
    }
}

// 获取产品数据
async function getProducts() {
    try {
        let res = await productList({
            aid: userInfo.id,
            type: 1
        })
        if (res.code == 200) {
            productsList.value = res.data.data
        }
    } catch (error) {
        console.error(error);
    }
}
getProducts()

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
            try {
                submitStatus.value = true
                let res = await sufacePlotAdd({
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