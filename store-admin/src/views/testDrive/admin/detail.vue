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
                        <el-form-item label="用户名称:" prop="nickname">
                            <el-input v-model="dialogForm.nickname" placeholder="请输入用户名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="联系方式:" prop="phone">
                            <el-input v-model="dialogForm.phone" placeholder="请输入联系方式"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="预约车型:" prop="carinfo">
                            <el-input v-model="dialogForm.carinfo" placeholder="请输入预约车型"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="产品:" prop="goodsid">
                            <el-select v-model="dialogForm.goodsid" placeholder="请选择产品">
                                <el-option v-for="product in productsList" :label="product.name" :value="product.id"
                                    :key="product.id"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="预约门店:" prop="storeid">
                            <el-select v-model="dialogForm.storeid" placeholder="请选择门店">
                                <el-option v-for="store in storesList" :label="store.name" :value="store.id"
                                    :key="store.id"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="预约时间:" prop="date">
                            <el-date-picker style="width: 100%;" v-model="dialogForm.date" type="date"
                                value-format="YYYY-MM-DD" placeholder="请选择日期" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="备注:" prop="otherinfo">
                            <el-input v-model="dialogForm.otherinfo" placeholder="请输入备注"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="状态:" prop="status">
                            <el-select v-model="dialogForm.status">
                                <el-option label="已预约" :value="1" :disabled="isDisabled(initForm.status, 1)"></el-option>
                                <el-option label="已完成" :value="2" :disabled="isDisabled(initForm.status, 2)"></el-option>
                                <el-option label="预约取消" :value="3" :disabled="isDisabled(initForm.status, 3)"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <!-- <el-col :span="12" v-if="initForm.status == 2">
                        <el-form-item label="凭证备注:" prop="verifyinfo">
                            <el-input v-model="dialogForm.verifyinfo" disabled></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="initForm.status == 1 && dialogForm.status == 2">
                        <el-form-item label="凭证备注:" prop="verifyinfo">
                            <el-input v-model="dialogForm.verifyinfo" placeholder="请输入凭证备注"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="24" v-if="dialogForm.treatyimgs.length">
                        <el-form-item label="凭证:" prop="treatyimgs">
                            <div class="images">
                                <div class="image" v-for="img in dialogForm.treatyimgs" :key="img.id">
                                    <el-image class="img" fit="scale-down" :preview-src-list="[img.url]"
                                        :src="img.url"></el-image>
                                </div>
                            </div>
                        </el-form-item>
                    </el-col>
                    <el-col :span="24" v-if="initForm.status == 1 && dialogForm.status == 2">
                        <el-form-item label="上传凭证:" prop="treatysids">
                            <el-upload v-model:file-list="fileList" list-type="picture-card" accept="image/*"
                                :action="action" :data="uploadImgdata" :name="uploadImgName" multiple
                                :on-preview="onPreview">
                                <el-button type="primary" size="small">选择图片</el-button>
                            </el-upload>
                        </el-form-item>
                    </el-col> -->
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="34">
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
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance } from 'vue';
import { ElMessage } from 'element-plus';
import { storeList } from '@/api/store.js'
import { productList } from '@/api/products'
import { orderUpdate } from '@/api/testDrive'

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
const emits = defineEmits(['close', 'refresh']);
const dialogStatus = ref(props.status);
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const initForm = reactive(JSON.parse(JSON.stringify(props.detailData)))
const dialogForm = reactive(JSON.parse(JSON.stringify(props.detailData)))
const dialogFormRef = ref(null)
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
    phone: [
        { validator: validatePhone, trigger: 'blur' }
    ],
})
const submitStatus = ref(false)
const lodash = getCurrentInstance().appContext.config.globalProperties.$lodash
const storesList = ref([])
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

// 预览图片
function onPreview(file) {
    dialogImageUrl.value = file.url
    dialogVisible.value = true
}

// 判断是否禁用
function isDisabled(initValue, value) {
    const allowedValuesMap = {
        1: [2, 3],
        2: [3]
    };
    const allowedValues = allowedValuesMap[initValue];
    if (allowedValues) {
        return !allowedValues.includes(value);
    }
    return true;
}

// 提交表单
async function submit() {
    if (fileList.value.length) {
        dialogForm.treatysids = fileList.value.map(item => (item.response.data.sid)).join(',')
    }
    if (!lodash.isEqual(dialogForm, initForm)) {
        if (!dialogFormRef.value) return
        await dialogFormRef.value.validate(async (valid, fields) => {
            if (valid) {
                let submitData = {
                    aid: userInfo.id,
                    doid: dialogForm.id
                };
                for (const [key, value] of Object.entries(dialogForm)) {
                    if (!lodash.isEqual(value, initForm?.[key] ?? null)) {
                        submitData[key] = value;
                    }
                }
                try {
                    submitStatus.value = true
                    let res = await orderUpdate(submitData)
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
}

// 获取产品数据
async function getProducts() {
    try {
        let res = await productList({
            aid: userInfo.id,
            type: 1
        })
        if (res.code == 200) {
            let num = res.data.count
            let ress = await productList({
                aid: userInfo.id,
                num,
                type: 1
            })
            if (ress.code == 200) {
                console.log(ress.data);
                productsList.value = ress.data.data
            }
        }
    } catch (error) {
        console.error(error);
    }
}
getProducts()

// 获取门店数据
async function getStores() {
    try {
        let res = await storeList({
            aid: userInfo.id,
        })
        if (res.code == 200) {
            let num = res.data.count
            let ress = await storeList({
                aid: userInfo.id,
                num,
            })
            storesList.value = ress.data.data
        }
    } catch (error) {
        console.error(error);
    }
}
getStores()

// 关闭弹窗
function close() {
    emits('close');
}

watch(() => props.status, (newValue) => {
    dialogStatus.value = newValue;
})
</script>