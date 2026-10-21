<template>
    <el-dialog title="详情" v-model="dialogStatus" width="60%" :close-on-click-modal="false" destroy-on-close @close="close">
        <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
            <el-row :gutter="10">
                <el-col :span="12">
                    <el-form-item label="id:" prop="id">
                        <el-input v-model="dialogForm.id" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="订单编号:" prop="orderno">
                        <el-input v-model="dialogForm.orderno" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户id:" prop="userid">
                        <el-input v-model="dialogForm.userid" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户昵称:" prop="name">
                        <el-input v-model="dialogForm.name" placeholder="请输入用户昵称"></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户手机号:" prop="phone">
                        <el-input v-model="dialogForm.phone" placeholder="请输入手机号"></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="商品名称:" prop="goodName">
                        <el-input v-model="dialogForm.goodName" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="门店名称:" prop="storeid">
                        <el-cascader style="width: 100%;" v-model="dialogForm.storeid" :options="storesList"
                            :props="cascaderProps" :show-all-levels="false" />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="商品总价:" prop="money">
                        <el-input v-model="dialogForm.money" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="支付价格:" prop="paymoney">
                        <el-input v-model="dialogForm.paymoney" disabled></el-input>
                    </el-form-item>
                </el-col>     
                <el-col :span="12">
                    <el-form-item label="订单状态:" prop="status">
                        <el-select v-model="dialogForm.status" @change="statusChange">
                            <el-option label="待支付" :value="0" :disabled="isDisabled(initForm.status, 0)"></el-option>
                            <el-option label="待审核" :value="1" :disabled="isDisabled(initForm.status, 1)"></el-option>
                            <el-option label="已取消" :value="2" :disabled="isDisabled(initForm.status, 2)"></el-option>
                            <el-option label="未使用" :value="3" :disabled="isDisabled(initForm.status, 3)"></el-option>
                            <el-option label="已使用" :value="4" :disabled="isDisabled(initForm.status, 4)"></el-option>
                            <el-option label="退款" :value="5" :disabled="isDisabled(initForm.status, 5)"></el-option>
                            <el-option label="已退款" :value="6" :disabled="isDisabled(initForm.status, 6)"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="支付时间:" prop="paytime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.paytime" type="datetime" disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="创建时间:" prop="createtime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.createtime" type="datetime" disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="更新时间:" prop="updatetime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.updatetime" type="datetime" disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="核销码:" prop="code">
                        <el-input v-model="dialogForm.code" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="二维码地址:" prop="qrcode">
                        <el-input v-model="dialogForm.qrcode" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="身份证号:" prop="idnumber">
                        <el-input v-model="dialogForm.idnumber" placeholder="请输入身份证号"></el-input>
                    </el-form-item>
                </el-col>
            </el-row>
        </el-form>
        <template #footer>
            <div>
                <el-button type="primary" size="small" :loading="submitStatus" :disabled="submitStatus" @click="submit">提交</el-button>
                <el-button size="small" @click="close">关闭</el-button>
            </div>
        </template>
    </el-dialog>
    <el-dialog v-model="dialogVisible" :show-close="false">
        <el-image :src="dialogImageUrl"></el-image>
    </el-dialog>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { couponOrderUpdate } from '@/api/order.js'
import { storeList } from '@/api/store.js'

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
const initForm = reactive(JSON.parse(JSON.stringify(props.detailData)))
const emits = defineEmits(['close', 'refresh', 'statusChange']);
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
    idnumber: [{ validator: validateIdnumber, trigger: 'blur' }]
})
const storesList = ref([])
const cascaderProps = reactive({
    emitPath: false
})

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
        0: [2],
        1: [3, 5],
        3: [4, 5],
        4: [5],
    };
    const allowedValues = allowedValuesMap[initValue];
    if (allowedValues) {
        return !allowedValues.includes(value);
    }
    return true;
}

// 状态改变
function statusChange(value) {
    if (value == 3 && initForm.status == 1) {
        ElMessageBox.confirm('确认要将订单状态从待审核改为未使用吗？', '提示', {
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            type: 'warning'
        }).then(() => {
            dialogForm.status = value
        }).catch(() => {
            dialogForm.status = initForm.status
        })
    }
    if (value == 5) {
        ElMessageBox.confirm('确认要将订单状态改为退款吗？', '提示', {
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            type: 'warning'
        }).then(() => {
            dialogForm.status = value
        }).catch(() => {
            dialogForm.status = initForm.status
        })
    }
    if (value == 6) {
        ElMessageBox.confirm('确认要将订单状态改为已退款吗？', '提示', {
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

function close() {
    emits('close');
}

// 提交
async function submit() {
    if (!lodash.isEqual(dialogForm, initForm)) {
        if (!dialogFormRef.value) return
        await dialogFormRef.value.validate(async (valid, fields) => {
            if (valid) {
                submitStatus.value = true
                let submitData = {};
                
                // 只传递指定的字段
                const allowedFields = ['name', 'phone', 'status', 'idnumber'];
                for (const key of allowedFields) {
                    if (!lodash.isEqual(dialogForm[key], initForm?.[key] ?? null)) {
                        submitData[key] = dialogForm[key];
                    }
                }
                
                try {
                    // 根据状态设置不同的output_info
                    let outputInfo = '';
                    if (submitData.status === 4) {
                        outputInfo = '订单已使用';
                    } else if (submitData.status === 3) {
                        outputInfo = '订单未使用';
                    } else if (submitData.status === 2) {
                        outputInfo = '订单已取消';
                    } else if (submitData.status === 0) {
                        outputInfo = '订单待支付';
                    }
                    
                    let res = await couponOrderUpdate({
                        ...submitData,
                        id: dialogForm.id,
                        aid: userInfo.id,
                        output_info: outputInfo
                    })
                    if (res.code == 200) {
                        ElMessage.success('提交成功')
                        dialogStatus.value = false
                        emits('refresh')
                    } else {
                        ElMessage.error('提交失败')
                    }
                } catch (error) {
                    console.log(error);
                } finally {
                    submitStatus.value = false
                }
            }
        })
    }
}

// 获取门店
async function getStore() {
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
                let arr = ress.data.data.filter(item => item.status == 1)
                let province = [...new Set(arr.map(item => (item.province)))]
                for (let i = 0; i < province.length; i++) {
                    storesList.value.push({
                        value: province[i],
                        label: province[i],
                        children: arr.filter(item => item.province == province[i]).map(item => ({
                            value: item.id,
                            label: item.name,
                        }))
                    })
                }
            }
        }
    } catch (error) {
        console.error(error);
    }
}
getStore()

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
            width: 100px;
            height: 100px;
        }
    }
}
</style>