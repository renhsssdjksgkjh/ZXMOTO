<template>
    <div>
        <el-dialog title="新增产品" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="产品名称:" prop="name">
                            <el-input v-model="dialogForm.name" placeholder="请输入产品名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="类型:" prop="type">
                            <el-select v-model="dialogForm.type" placeholder="请选择类型">
                                <el-option label="机车" :value="1"></el-option>
                                <!-- <el-option label="配件" :value="2"></el-option>
                                <el-option label="其他" :value="3"></el-option> -->
                                <el-option label="券" :value="4"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="价格:" prop="price">
                            <el-input v-model="dialogForm.price" type="number"
                                placeholder="请输入价格,建议填写各颜色款式（若有）中最低价"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="定金:" prop="orderprice">
                            <el-input v-model="dialogForm.orderprice" type="number" placeholder="请输入定金"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="是否展示价格:" prop="showprice">
                            <el-select v-model="dialogForm.showprice" placeholder="请选择是否展示价格">
                                <el-option label="展示价格" :value="1"></el-option>
                                <el-option label="隐藏待定" :value="0"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="是否显示锁车排序:" prop="showsortnum">
                            <el-select v-model="dialogForm.showsortnum" placeholder="请选择是否显示锁车排序">
                                <el-option label="显示" :value="1"></el-option>
                                <el-option label="隐藏" :value="0"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="限购数量" prop="limitnum">
                            <el-input-number style="width: 100%;" v-model="dialogForm.limitnum" :min="0" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="联合限购分组">
                            <el-input v-model="dialogForm.limit_group" placeholder="同组产品填相同标识，留空则独立限购"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="状态:" prop="status">
                            <el-select v-model="dialogForm.status" placeholder="请选择状态">
                                <el-option label="正常" :value="1"></el-option>
                                <el-option label="下架" :value="2"></el-option>
                                <el-option label="删除" :value="0"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <!-- 机车类型 -->
                  <el-col :span="12">
                        <el-form-item label="机车类型" prop="cateid">
                            <el-select v-model="dialogForm.cateid" placeholder="" >
                                <el-option :label="item.catename" :value="item.id" v-for="(item, index) in cartTypeDataList" :key="index"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="isWriteoffType">
                        <el-form-item label="数量:" prop="num">
                            <el-input-number style="width: 100%;" v-model="dialogForm.num" :min="0" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="DMS上传:" prop="dmsState">
                            <el-radio-group v-model="dialogForm.dmsState" :text-color="'#fff'" :fill="'var(--el-color-primary)'"><el-radio-button :value="0">上传</el-radio-button><el-radio-button :value="1">不上传</el-radio-button></el-radio-group>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="支付成功弹窗:" prop="show_popup">
                            <el-select v-model="dialogForm.show_popup" placeholder="">
                                <el-option label="开启" :value="1"></el-option>
                                <el-option label="关闭" :value="0"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="24">
                        <el-form-item label="颜色:" prop="catepriceinfo">
                            <el-tag style="margin: 0 5px;" v-for="(color, index) in dialogForm.catepriceinfo" :key="index"
                                round closable @click="colorClick(color)" @close="colorDel(index)" type="success"
                                effect="plain">
                                {{ color.name }}
                            </el-tag>
                            <el-button type="primary" size="small" round @click="addColor">新增</el-button>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="dialogForm.show_popup == 1">
                        <el-form-item label="下单弹窗文案:">
                            <el-button type="primary" @click="openPopupContentDialog">
                                {{ dialogForm.popup_content ? '编辑弹窗文案' : '添加弹窗文案' }}
                            </el-button>
                            <el-tag v-if="dialogForm.popup_content" type="success" style="margin-left: 10px;">已设置</el-tag>
                            <el-tag v-else type="info" style="margin-left: 10px;">未设置（使用默认）</el-tag>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="购车须知:">
                            <el-button type="primary" @click="openNoticeDialog">
                                {{ dialogForm.purchase_notice ? '编辑购车须知' : '添加购车须知' }}
                            </el-button>
                            <el-tag v-if="dialogForm.purchase_notice" type="success" style="margin-left: 10px;">已设置</el-tag>
                            <el-tag v-else type="info" style="margin-left: 10px;">未设置（使用默认）</el-tag>
                        </el-form-item>
                    </el-col>
                    <el-col :span="24">
                        <el-form-item label="描述:" prop="info">
                            <customEditor ref="customEditorRef" style="width: 100%;height: 100%;" :data="dialogForm.info"
                                @change="customEditorChange">
                            </customEditor>
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="9">
                        <template #content>
                            <el-button type="primary" size="small" :loading="submitStatus" :disabled="submitStatus"
                                @click="submit">提交</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </el-dialog>
        <!-- 购车须知编辑弹窗 -->
        <el-dialog title="编辑购车须知" v-model="noticeDialogVisible" width="70%" :close-on-click-modal="false" destroy-on-close>
            <customEditor
                ref="noticeEditorRef"
                style="width: 100%; height: 400px"
                :data="dialogForm.purchase_notice || ''"
                @change="noticeEditorChange"
            />
            <template #footer>
                <el-button @click="noticeDialogVisible = false">取消</el-button>
                <el-button type="danger" @click="dialogForm.purchase_notice = ''; noticeDialogVisible = false">清除购车须知</el-button>
                <el-button type="primary" @click="saveNotice">保存</el-button>
            </template>
        </el-dialog>
        <!-- 下单弹窗文案编辑弹窗 -->
        <el-dialog title="编辑下单弹窗文案" v-model="popupContentDialogVisible" width="70%" :close-on-click-modal="false" destroy-on-close>
            <customEditor
                ref="popupContentEditorRef"
                style="width: 100%; height: 400px"
                :data="dialogForm.popup_content || ''"
                @change="popupContentEditorChange"
            />
            <template #footer>
                <el-button @click="popupContentDialogVisible = false">取消</el-button>
                <el-button type="danger" @click="dialogForm.popup_content = ''; popupContentDialogVisible = false">清除文案</el-button>
                <el-button type="primary" @click="savePopupContent">保存</el-button>
            </template>
        </el-dialog>
        <addColorDialog v-if="addColorStatus" :status="addColorStatus" @close="addColorClose" @add="addColorData">
        </addColorDialog>
    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch , computed, provide} from 'vue';
import { ElMessage } from 'element-plus';
import { productAdd } from '@/api/products'
import customEditor from '@/components/editor.vue'
import addColorDialog from './addColor.vue'
import { getProductCateList } from '@/api/products.js'

const props = defineProps({
    status: {
        type: Boolean,
        default: false
    },
});
const emits = defineEmits(['close', 'add']);
const dialogStatus = ref(props.status);
const dialogForm = reactive({
    type: 1,
    orderprice: '1000',
    showprice: 1,
    status: 1,
    catepriceinfo: [],
    dmsState: 1,
    num: 0,
    show_popup: 0,
    popup_content: ''
})
// 对外 provide 一个响应式的 dmsState，供子组件实时订阅
provide('dmsState', dialogForm)
const rules = reactive({
    name: [
        { required: true, message: '请输入产品名称', trigger: 'blur' }
    ],
    type: [
        { required: true, message: '请选择类型', trigger: 'change' }
    ],
    price: [
        { required: true, message: '请输入价格', trigger: 'blur' }
    ],
    orderprice: [
        { required: true, message: '请输入定金', trigger: 'blur' }
    ],
    showprice: [
        { required: true, message: '请选择是否展示价格', trigger: 'change' }
    ],
    status: [
        { required: true, message: '请选择状态', trigger: 'change' }
    ],
    cateid: [
        { required: true, message: '请选择机车类型', trigger: 'change' }
    ]
})

const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const submitStatus = ref(false)
const dialogFormRef = ref(null)
const addColorStatus = ref(false)
const cartTypeDataList = ref([]) 

// 计算属性：判断当前选择的类型是否为券
const isWriteoffType = computed(() => {
    return dialogForm.type === 4;
})

// 新增颜色数据
function addColorData(value) {
    dialogForm.catepriceinfo.push(value)
}

// 新增颜色关闭
function addColorClose() {
    addColorStatus.value = false
}


// 新增颜色
function addColor() {
    addColorStatus.value = true
}


// 颜色删除
function colorDel(value) {
    dialogForm.catepriceinfo.splice(value, 1)
}

// 颜色详情
function colorClick(value) {
    colorDetailData.value = reactive(value)
    colorDetailStatus.value = true
}


// 下单弹窗文案弹窗
const popupContentDialogVisible = ref(false)
const popupContentEditorRef = ref(null)
let popupContentEditorContent = ''

function openPopupContentDialog() {
    popupContentEditorContent = dialogForm.popup_content || ''
    popupContentDialogVisible.value = true
}

function popupContentEditorChange(value) {
    popupContentEditorContent = value
}

function savePopupContent() {
    dialogForm.popup_content = popupContentEditorContent
    popupContentDialogVisible.value = false
}

// 购车须知弹窗
const noticeDialogVisible = ref(false)
const noticeEditorRef = ref(null)
let noticeEditorContent = ''

function openNoticeDialog() {
    noticeEditorContent = dialogForm.purchase_notice || ''
    noticeDialogVisible.value = true
}

function noticeEditorChange(value) {
    noticeEditorContent = value
}

function saveNotice() {
    dialogForm.purchase_notice = noticeEditorContent
    noticeDialogVisible.value = false
}

// 富文本内容改变
function customEditorChange(value) {
    dialogForm.info = value
}


// 机车类型
(async function() {
    let data = await getProductCateList()
    cartTypeDataList.value = data.data
})();

// DMS编码校验
function validateDmsCode() {
    if (dialogForm.dmsState !== 0) return true // 不上传DMS，跳过校验

    const colors = dialogForm.catepriceinfo
    if (!colors || colors.length === 0) {
        ElMessage.error('已选择上传DMS，请先添加颜色及版本')
        return false
    }

    for (let i = 0; i < colors.length; i++) {
        const color = colors[i]
        if (!color.version || color.version.length === 0) {
            ElMessage.error(`颜色【${color.name}】未创建版本，请先添加版本并填写DMS编码`)
            return false
        }
        for (let j = 0; j < color.version.length; j++) {
            const ver = color.version[j]
            if (!ver.dmsCode || ver.dmsCode.trim() === '') {
                ElMessage.error(`颜色【${color.name}】的版本【${ver.name}】未填写DMS编码`)
                return false
            }
        }
    }
    return true
}

// 提交表单
async function submit() {
    if (submitStatus.value) return // 防止重复提交
    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid, fields) => {
        if (valid) {
            // DMS编码校验
            if (!validateDmsCode()) return

            try {
                submitStatus.value = true
                let submitData = {
                    aid: userInfo.id,
                    ...dialogForm,
                }
                if (dialogForm.catepriceinfo.length) {
                    submitData['catepriceinfo'] = JSON.stringify(dialogForm.catepriceinfo)
                } else {
                    delete submitData.catepriceinfo
                }

                let res = await productAdd(submitData)
                if (res.code == 200) {
                    ElMessage.success('提交成功')
                    dialogStatus.value = false
                    emits('refresh')
                } else {
                    ElMessage.error(res.msg || '提交失败')
                }
            } catch (error) {
                ElMessage.error(error || '提交失败')
                console.error(error);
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
::deep(.el-upload--picture-card) {
    width: 100px;
    height: 100px;
    line-height: 100px;
}

::deep(.el-upload-list--picture-card .el-upload-list__item) {
    width: 100px;
    height: 100px;
    position: relative;
}

::deep(.el-upload-list--picture-card .el-upload-list__item-thumbnail) {
    width: 100%;
    height: 100%;
    object-fit: scale-down;
}

::deep(.el-upload-list--picture-card .el-progress) {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 50px !important;
    margin-top: 0 !important;
}

::deep(.el-upload-list--picture-card .el-progress-circle) {
    width: 50px !important;
    height: 50px !important;
}

::deep(.el-upload-list--picture-card .el-progress__text) {
    font-size: 12px !important;
    transform: translateY(-5px);
}
</style>