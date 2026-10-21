<template>
    <div>
        <el-dialog title="创建门店" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="门店名称:" prop="name">
                            <el-input v-model="dialogForm.name" placeholder="请输入门店名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="经销商公司名称:" prop="company">
                            <el-input v-model="dialogForm.company" placeholder="请输入经销商公司名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="省份:" prop="province">
                            <el-select v-model="dialogForm.province" placeholder="请选择省份" @change="provinceChange">
                                <el-option v-for="province in provinceList" :label="province.name" :value="province.name"
                                    :key="province.code"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="城市:" prop="city">
                            <el-select v-model="dialogForm.city" placeholder="请选择城市">
                                <el-option v-for="city in cityList" :label="city.name" :value="city.name"
                                    :key="city.code"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="经度:" prop="lon">
                            <el-input v-model="dialogForm.lon" placeholder="请输入经度"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="纬度:" prop="lat">
                            <el-input v-model="dialogForm.lat" placeholder="请输入纬度"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="位置描述:" prop="posname">
                            <el-input v-model="dialogForm.posname" placeholder="请输入位置描述"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="门店负责人:" prop="uname">
                            <el-input v-model="dialogForm.uname" placeholder="请输入门店负责人名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="门店联系方式:" prop="phone">
                            <el-input v-model="dialogForm.phone" placeholder="请输入门店联系方式"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="门店标签:" prop="tags">
                            <el-select v-model="dialogForm.tagList" multiple collapse-tags placeholder="请选择门店标签"
                                no-data-text="无可选择的门店标签" @change="tagChange">
                                <el-option v-for="tag in tagsList" :label="tag.tag" :value="tag.tag"
                                    :key="tag.id"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="门店等级:" prop="level">
                            <el-select v-model="dialogForm.level" placeholder="请选择门店等级">
                                <el-option label="A级店" value="A"></el-option>
                                <el-option label="B级店" value="B"></el-option>
                                <el-option label="C级店" value="C"></el-option>
                                <el-option label="D级店" value="D"></el-option>
                                <el-option label="E级店" value="E"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="是否是虚拟门店:" prop="isvirtual">
                            <el-select v-model="dialogForm.isvirtual" placeholder="请选择是否是虚拟门店">
                                <el-option label="正常" :value="0"></el-option>
                                <el-option label="虚拟" :value="1"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="排序:" prop="sort">
                            <el-input-number style="width: 100%;" v-model="dialogForm.sort" :min="0" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="状态:" prop="status">
                            <el-select v-model="dialogForm.status" placeholder="请选择门店状态">
                                <el-option label="正常" :value="1"></el-option>
                                <el-option label="歇业" :value="2"></el-option>
                                <el-option label="删除" :value="0"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="24">
                        <el-form-item label="门店图:" prop="imgsid">
                            <el-upload v-model:file-list="fileList" list-type="picture-card" accept="image/*"
                                :action="action" :data="uploadImgdata" :name="uploadImgName" :limit="1"
                                :on-preview="onPreview">
                                <el-button type="primary" size="small">选择图片</el-button>
                            </el-upload>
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
import { h, ref, reactive, defineProps, defineEmits, watch } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { storeTagList, storeAdd } from '@/api/store'
import { cityData } from "@/utils/city.js"

const props = defineProps({
    status: {
        type: Boolean,
        default: false
    },
});
const emits = defineEmits(['close', 'refresh']);
const dialogStatus = ref(props.status);
const dialogForm = reactive({
    isvirtual: 0,
    sort: 0
})
const validatePhone = (rule, value, callback) => {
    if (value === '') {
        callback(new Error('请输入手机号'))
    } else {
        if (!/^1[3-9]\d{9}$/.test(value)) {
            callback(new Error('请输入正确的手机号'))
        } else {
            callback()
        }
    }
}
const rules = reactive({
    name: [
        { required: true, message: '请输入门店名称', trigger: 'blur' }
    ],
    province: [
        { required: true, message: '请选择省份', trigger: 'change' }
    ],
    city: [
        { required: true, message: '请选择城市', trigger: 'change' }
    ],
    company: [
        { required: true, message: '请输入经销商公司', trigger: 'blur' }
    ],
    lon: [
        { required: true, message: "请输入经度", trigger: 'blur' }
    ],
    lat: [
        { required: true, message: "请输入纬度", trigger: 'blur' }
    ],
    uname: [
        { required: true, message: "请输入门店负责人", trigger: 'blur' }
    ],
    phone: [
        { required: true, validator: validatePhone, trigger: 'blur' }
    ],
    status: [
        { required: true, message: "请选择门店状态", trigger: 'change' }
    ]
})

const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const submitStatus = ref(false)
const powerList = ref(Object.values(userInfo.powerlist))
const dialogFormRef = ref(null)
const tagsList = ref([])
const provinceList = ref([])
const cityList = ref([])

const uploadImgName = 'source'
const uploadImgdata = {
    'adminid': userInfo.id,
    'type': 1
}
const fileList = ref([])
const action = process.env.NODE_ENV == 'development' ? '/api/index/uploadSource' : process.env.VUE_APP_BASE_URL + 'index/uploadSource'
const dialogImageUrl = ref('')
const dialogVisible = ref(false)

// 省份改变
function provinceChange(e) {
    // 重置城市
    if (dialogFormRef.value) {
        dialogFormRef.value.resetFields('city')
    }
    // 获取当前省份信息
    let provinceCode = cityData.filter((item) => item.name == e && item.type == 0)[0].code
    // 设置城市列表
    cityList.value = cityData.filter((item) => item.type == 1 && item.parent_code == provinceCode)
}

// 获取省份列表
function getProvinceList() {
    // 设置省份列表
    provinceList.value = cityData.filter((item) => item.type == 0)
}
getProvinceList()

// 标签改变
function tagChange(value) {
    dialogForm.tags = value.join(',')
}

// 预览图片
function onPreview(file) {
    dialogImageUrl.value = file.url
    dialogVisible.value = true
}

// 提交表单
async function submit() {
    if (fileList.value.length) {
        dialogForm.imgsid = fileList.value.map(item => (item.response.data.sid)).join(',')
    }
    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid, fields) => {
        if (valid) {
            let submitData = {
                aid: userInfo.id,
                tags: "",
                ...dialogForm,
            }
            delete submitData.tagList
            try {
                submitStatus.value = true
                let res = await storeAdd(submitData)
                if (res.code == 200) {
                    ElMessage.success('提交成功')
                    ElMessageBox.alert(h('div', null, [
                        h('div', { style: 'margin-bottom: 10px' }, [
                            h('span', { style: 'margin-right: 10px' }, '账户名:'),
                            h('span', null, res?.data?.username)
                        ]),
                        h('div', null, [
                            h('span', { style: 'margin-right: 10px' }, '密码:'),
                            h('span', null, res?.data?.pwd)
                        ]),
                    ]), '信息', {
                        confirmButtonText: '确认',
                        callback: (action) => {
                            if (action == 'confirm') { }
                            if (action == 'cancel') { }
                            dialogStatus.value = false
                            emits('refresh')
                        }
                    })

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

// 获取门店可供选择的标签
async function getStoreTagList() {
    if (powerList.value.includes('*') || powerList.value.includes('50')) {
        try {
            let res = await storeTagList({
                aid: userInfo.id
            })
            if (res.code == 200) {
                tagsList.value = res.data.filter(item => item.status)
            }
        } catch (error) {

        }
    }
}
getStoreTagList()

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