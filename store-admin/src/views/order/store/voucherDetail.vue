<template>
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
                    <el-form-item label="订单编号:" prop="orderno">
                        <el-input v-model="dialogForm.orderMsg[0].orderno" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户id:" prop="userid">
                        <el-input v-model="dialogForm.orderMsg[0].userid" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户昵称:" prop="nickname">
                        <el-input v-model="dialogForm.orderMsg[0].nickname" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="身份证号:" prop="idnumber">
                        <el-input v-model="dialogForm.orderMsg[0].idnumber" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户手机号:" prop="phone">
                        <el-input v-model="dialogForm.orderMsg[0].phone" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="获得积分:" prop="have_get_score">
                        <el-input v-model="dialogForm.orderMsg[0].have_get_score" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="订单生成方式:" prop="createtype">
                        <el-select v-model="dialogForm.orderMsg[0].createtype" disabled>
                            <el-option label="小程序内正常订单" :value="1"></el-option>
                            <el-option label="非正常类型导入订单" :value="2"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="商品名称:" prop="name">
                        <el-input v-model="dialogForm.orderMsg[0].name" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="商品颜色:" prop="priceid">
                        <el-select v-model="dialogForm.orderMsg[0].priceid" disabled @change="colorChange">
                            <el-option v-for="color in colorList" :label="color.name" :value="color.id"
                                :key="color.id"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12" v-if="versionList.length">
                    <el-form-item label="版本:" prop="versionid">
                        <el-select v-model="dialogForm.orderMsg[0].versionid" disabled @change="versionChange"
                            placeholder="选择版本">
                            <el-option v-for="version in versionList" :label="version.name" :value="version.id"
                                :key="version.id"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12" v-if="addList.length">
                    <el-form-item label="添加件:" prop="additionids">
                        <el-cascader style="width: 100%;" v-model="dialogForm.orderMsg[0].additionids" disabled
                            placeholder="选择添加件" :options="addList" :props="addListProps" collapse-tags clearable
                            @change="addChange" />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="商品总价:" prop="money">
                        <el-input v-model="dialogForm.orderMsg[0].money" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="支付价格:" prop="paymoney">
                        <el-input v-model="dialogForm.orderMsg[0].paymoney" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12"
                    v-if="initForm.status == 2 || initForm.status == 3 || initForm.status == 4 || initForm.status == 6 || initForm.status == 8">
                    <el-form-item label="退款金额:" prop="refundmoney">
                        <el-input v-model="dialogForm.orderMsg[0].refundmoney" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="订单排序:" prop="sortnum">
                        <el-input v-model="dialogForm.orderMsg[0].sortnum" disabled></el-input>
                    </el-form-item>
                </el-col>

                <el-col :span="12">
                    <el-form-item label="经销商:" prop="store_company">
                        <el-input v-model="dialogForm.orderMsg[0].store_company" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="门店名称:" prop="storeid">
                        <el-cascader style="width: 100%;" v-model="dialogForm.orderMsg[0].storeid" disabled
                            :options="storesList" :props="cascaderProps" :show-all-levels="false" />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="门店电话:" prop="store_phone">
                        <el-input v-model="dialogForm.orderMsg[0].store_phone" disabled></el-input>
                    </el-form-item>
                </el-col>
                <!-- <el-col :span="12">
                    <el-form-item label="备注:" prop="otherinfo">
                        <el-input v-model="dialogForm.orderMsg[0].otherinfo" disabled></el-input>
                    </el-form-item>
                </el-col> -->
                <el-col :span="12">
                    <el-form-item label="支付时间:" prop="paytime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.orderMsg[0].paytime" type="datetime"
                            disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="锁单时间:" prop="locktime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.orderMsg[0].locktime" type="datetime"
                            disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="创建时间:" prop="createtime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.createtime" type="datetime" disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="更新时间:" prop="updatetime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.orderMsg[0].updatetime" type="datetime"
                            disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="订单状态:" prop="status">
                        <el-select v-model="dialogForm.orderMsg[0].status" @change="statusChange"
                            :disabled="initForm.status == 3 && dialogForm.orderMsg[0].status == 4">
                            <el-option label="待付款" :value="1" :disabled="isDisabled(initForm.status, 1)"></el-option>
                            <el-option label="已付款" :value="2" :disabled="isDisabled(initForm.status, 2)"></el-option>
                            <el-option label="已锁车" :value="3" :disabled="isDisabled(initForm.status, 3)"></el-option>
                            <el-option label="已完成" :value="4" :disabled="isDisabled(initForm.status, 4)"></el-option>
                            <el-option label="订单关闭" :value="5" :disabled="isDisabled(initForm.status, 5)"></el-option>
                            <el-option label="申请退款" :value="6" :disabled="isDisabled(initForm.status, 6)"></el-option>
                            <el-option label="退款通过" :value="7" :disabled="isDisabled(initForm.status, 7)"></el-option>
                            <el-option label="退款拒绝" :value="8" :disabled="isDisabled(initForm.status, 8)"></el-option>
                            <el-option label="退款到账" :value="9" :disabled="isDisabled(initForm.status, 9)"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="凭证状态:" prop="status">
                        <el-select v-model="dialogForm.type" @change="statusChange"
                            :disabled="initForm.status == 3 && dialogForm.orderMsg[0].status == 4">
                            <el-option label="已驳回" :value="0" :disabled="isDisabled(initForm.status, 0)"></el-option>
                            <el-option label="已通过" :value="1" :disabled="isDisabled(initForm.status, 1)"></el-option>
                            <el-option label="待审核" :value="2" :disabled="isDisabled(initForm.status, 2)"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12" :gutter="2" v-if="dialogForm.orderMsg[0].treatyimgs">
                    <el-form-item label="凭证:" prop="image">
                        <div v-for="treaty in dialogForm.orderMsg[0].treatyimgs" :key="treaty.id || treaty.url">
                            <el-image :src="urlapi + treaty.url" :preview-src-list="srcList" fit="cover" lazy
                                style="width: 95%; height: 100px;">
                                <template #placeholder>
                                    <div class="image-loading">加载中...</div> <!-- 加载中状态 -->
                                </template>
                                <template #error>
                                    <div class="image-error">加载失败</div>
                                </template>
                            </el-image>
                        </div>
                    </el-form-item>
                </el-col>



                <el-col :span="24" v-if="dialogForm.reUpload">
                    <el-form-item label="上传凭证:" prop="treatysids">
                        <el-upload v-model:file-list="fileList" list-type="picture-card" accept="image/*"
                            :action="action" :data="uploadImgdata" :name="uploadImgName" multiple
                            :on-preview="onPreview" :on-change="handleFileChange">
                            <el-button type="primary" size="small">选择图片</el-button>
                        </el-upload>
                    </el-form-item>
                </el-col>
            </el-row>
        </el-form>
        <template #footer>
            <div>
                <permission permissionId="19">
                    <template #content v-if="dialogForm.reUpload">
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
</template>

<script setup>
const activities = [
    {
        content: 'Event start',
        timestamp: '2018-04-15',
    },
    {
        content: 'Approved',
        timestamp: '2018-04-13',
    },
    {
        content: 'Success',
        timestamp: '2018-04-11',
    },
]

// 
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { orderUpdate } from "@/api/order.js"
import { productDetail } from '@/api/products.js'
import { storeList } from '@/api/store.js'
import { upOrderverifyInvoice } from "@/api/voucheraudit"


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
const dialogForm = reactive(JSON.parse(JSON.stringify(props.detailData)))
// console.log(dialogForm)
const initForm = reactive(JSON.parse(JSON.stringify(props.detailData)))
const emits = defineEmits(['close', 'refresh', 'submit']);
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const submitStatus = ref(false)
const lodash = getCurrentInstance().appContext.config.globalProperties.$lodash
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
const validateIdnumber = (rule, value, callback) => {
    if (value === '') {
        callback(new Error('请输入身份证号'))
    } else {
        let pattern = /(^[1-9]\d{5}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])\d{3}$)|(^[1-9]\d{5}(18|19|20)\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])\d{3}[0-9Xx]$)/
        if (!pattern.test(value)) {
            callback(new Error('请输入正确的身份证号'))
        } else {
            callback()
        }
    }
}
const rules = reactive({
    phone: [{ validator: validatePhone, trigger: 'blur' }],
    idnumber: [{ validator: validateIdnumber, trigger: 'blur' }],
    treatysids: [{ required: true, message: '请上传凭证', trigger: 'change' }]
})
const colorList = ref([])
const versionList = ref([])
const addList = ref([])
const storesList = ref([])
const addListProps = reactive({ multiple: true, emitPath: false })
const cascaderProps = reactive({
    emitPath: false
})
const srcList = ref([])//图像预览

//选择图片变化
const handleFileChange = (file, fileList) => {
    // 只保留有效的图片文件
    source.value = fileList
        .filter(item => item.raw && item.raw.type.startsWith('image/'))
        .map(item => item.raw); // 保存原始File对象
};

const uploadImgName = 'source'
const uploadImgdata = {
    'aid': userInfo.id,
    'id': dialogForm.id
}
const fileList = ref([])
const source = ref([])
const action = process.env.NODE_ENV == 'development' ? '/api/admin.orderverify/upOrderverifyInvoice' : process.env.VUE_APP_BASE_URL + 'admin.orderverify/upOrderverifyInvoice'
const urlapi = process.env.NODE_ENV == 'development' ? '/api/' : ''

const dialogImageUrl = ref('')
const dialogVisible = ref(false)
const reUpload = ref(false)
// 预览图片
function onPreview(file) {
    dialogImageUrl.value = file.url
    dialogVisible.value = true
}

// 提交
const submit = async () => {
    try {
        // 验证是否有文件
        if (source.value.length === 0) {
            ElMessage.warning('请先选择图片');
            return;
        }

        // 创建FormData对象
        const formData = new FormData();

        // 添加固定参数
        formData.append('aid', userInfo.id);
        formData.append('id', dialogForm.id);

        // 添加图片文件 (使用source[]作为字段名)
        source.value.forEach((file, index) => {
            formData.append(`source[]`, file);
        });

        // 调用上传接口
        const res = await upOrderverifyInvoice(formData);

        if (res.code === 200) {
            ElMessage.success('上传成功');
            // 清空已上传文件
            source.value = [];
            fileList.value = [];

            emits('submit');

        } else {
            ElMessage.error(res.message || '上传失败');
        }
    } catch (error) {
        console.error('上传出错:', error);
        ElMessage.error('上传过程中出错');
    }

};

// 判断是否禁用
function isDisabled(initValue, value) {
    const allowedValuesMap = {
        3: [4]
    };
    const allowedValues = allowedValuesMap[initValue];
    if (allowedValues) {
        return !allowedValues.includes(value);
    }
    return true;
}

// 状态改变
function statusChange(value) {
    if (value == 7) {
        ElMessageBox.confirm('订单若退款（含部分退款）将收回全部已发放给用户的积分奖励，且订单将永久关闭，请谨慎操作', '提示', {
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            type: 'warning'
        }).then(() => {
            dialogForm.status = value
        }).catch(() => {
            dialogForm.status = initForm.status
        })
    }
    if (initForm.status == 3 && value == 2) {
        ElMessageBox.confirm('已锁车回退到已付款时，将清空排名。重置创建订单时间为现在的时间（由此将在三天后自动锁车）', '提示', {
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            type: 'warning'
        }).then(() => {
            dialogForm.status = value
        }).catch(() => {
            dialogForm.status = initForm.status
        })
    }
}

// 颜色改变
function colorChange(value) {
    let currentColor = colorList.value.filter(color => color.id == value).length ? colorList.value.filter(color => color.id == value)[0] : {}
    if (initForm.additionids) dialogForm.additionids = initForm.additionids.split(',')
    if (currentColor?.id) {
        versionList.value = currentColor.version
        let addition = currentColor.addition
        let addNameList = [...new Set(addition.map(item => (item.cate)))]
        for (let i = 0; i < addNameList.length; i++) {
            let obj = {
                value: i,
                label: addNameList[i],
                children: addition.filter(item => item.cate == addNameList[i]).map(item => ({ value: item.id, label: item.name }))
            }
            addList.value.push(obj)
            obj = {}
        }
        // addList.value =
        // console.log('versionList===>', versionList.value);
        console.log('addList===>', addList);
    }
}

//  版本改变
function versionChange(value) {
    console.log('版本', value);
}

// 添加件改变
function addChange(value) {
    console.log('===>', dialogForm);
    console.log('添加件', value.join(','));
}

// // 获取门店
// async function getStore() {
//     try {
//         let res = await storeList({
//             aid: userInfo.id
//         })
//         if (res.code == 200) {
//             let num = res.data.count
//             let ress = await storeList({
//                 aid: userInfo.id,
//                 num
//             })
//             if (ress.code == 200) {
//                 let arr = ress.data.data.filter(item => item.status == 1)
//                 let province = [...new Set(arr.map(item => (item.province)))]
//                 for (let i = 0; i < province.length; i++) {
//                     storesList.value.push({
//                         value: province[i],
//                         label: province[i],
//                         children: arr.filter(item => item.province == province[i]).map(item => ({
//                             value: item.id,
//                             label: item.name,

//                         }))
//                     })
//                 }
//             }
//         }
//     } catch (error) {
//         console.error(error);
//     }
// }
// getStore()

// 关闭弹窗
function close() {
    emits('close');
}

watch(() => props.status, (newValue) => {
    dialogStatus.value = newValue;
})

//处理预览图片路劲
srcList.value = dialogForm.orderMsg[0].treatyimgs.map(img => `${urlapi}${img.url}`)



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

.images {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;

    .image {
        width: 100px;
        height: 100px;
        border-radius: 4px;
        border: dashed 1px #dcdfe6;

        .img {
            width: 100%;
            height: 100%;
        }
    }
}
</style>