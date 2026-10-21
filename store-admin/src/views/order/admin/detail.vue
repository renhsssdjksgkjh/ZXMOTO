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
                        <el-input v-model="dialogForm.orderno" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户id:" prop="userid">
                        <el-input v-model="dialogForm.userid" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户昵称:" prop="nickname">
                        <el-input v-model="dialogForm.nickname"></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="身份证号:" prop="idnumber">
                        <el-input v-model="dialogForm.idnumber"></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="用户手机号:" prop="phone">
                        <el-input v-model="dialogForm.phone"></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="获得积分:" prop="have_get_score">
                        <el-input v-model="dialogForm.have_get_score" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="订单生成方式:" prop="createtype">
                        <el-select v-model="dialogForm.createtype" disabled>
                            <el-option label="小程序内正常订单" :value="1"></el-option>
                            <el-option label="非正常类型导入订单" :value="2"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="商品名称:" prop="name">
                        <el-input v-model="dialogForm.name" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="商品颜色:" prop="priceid">
                        <el-select v-model="dialogForm.priceid" @change="colorChange">
                            <el-option v-for="color in colorList" :label="color.name" :value="color.id"
                                :key="color.id"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12" v-if="versionList.length">
                    <el-form-item label="版本:" prop="versionid">
                        <el-select v-model="dialogForm.versionid" @change="versionChange" placeholder="选择版本">
                            <el-option v-for="version in versionList" :label="version.name" :value="version.id"
                                :key="version.id"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
                <el-col :span="12" v-if="addList.length">
                    <el-form-item label="添加件:" prop="additionids">
                        <el-cascader style="width: 100%;" v-model="dialogForm.additionids" placeholder="选择添加件"
                            :options="addList" :props="addListProps" collapse-tags clearable @change="addChange" />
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
                <el-col :span="12"
                    v-if="initForm.status == 2 || initForm.status == 3 || initForm.status == 4 || initForm.status == 6 || initForm.status == 8">
                    <el-form-item label="退款金额:" prop="refundmoney">
                        <el-input v-model="dialogForm.refundmoney"
                            :disabled="![2, 3, 4, 6, 8].includes(initForm.status)"></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="订单排序:" prop="sortnum">
                        <el-input v-model="dialogForm.sortnum" disabled></el-input>
                    </el-form-item>
                </el-col>

                <el-col :span="12">
                    <el-form-item label="经销商:" prop="store_company">
                        <el-input v-model="dialogForm.store_company" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="门店名称:" prop="storeid">
                        <el-cascader style="width: 100%;" v-model="dialogForm.storeid" :options="storesList"
                            :props="cascaderProps" :show-all-levels="false" />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="门店电话:" prop="store_phone">
                        <el-input v-model="dialogForm.store_phone" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="备注:" prop="otherinfo">
                        <el-input v-model="dialogForm.otherinfo"></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="支付时间:" prop="paytime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.paytime" type="datetime" disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="锁单时间:" prop="locktime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.locktime" type="datetime" disabled />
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
                    <el-form-item label="状态:" prop="status">
                        <!-- 👇 关键：设置 flex 布局，让选择器和按钮同行 -->
                        <div style="display: flex; align-items: center; gap: 10px; width: 100%;">
                            <el-select v-model="dialogForm.status" @change="statusChange" style="flex: 1;">
                                <el-option label="待付款" :value="1"
                                    :disabled="isDisabled(initForm.status, 1)"></el-option>
                                <el-option label="已付款" :value="2"
                                    :disabled="isDisabled(initForm.status, 2)"></el-option>
                                <el-option label="已锁车" :value="3"
                                    :disabled="isDisabled(initForm.status, 3)"></el-option>
                                <el-option label="已完成" :value="4"
                                    :disabled="isDisabled(initForm.status, 4)"></el-option>
                                <el-option label="订单关闭" :value="5"
                                    :disabled="isDisabled(initForm.status, 5)"></el-option>
                                <el-option label="申请退款" :value="6"
                                    :disabled="isDisabled(initForm.status, 6)"></el-option>
                                <el-option label="退款通过" :value="7"
                                    :disabled="isDisabled(initForm.status, 7)"></el-option>
                                <el-option label="退款到账" :value="9"
                                    :disabled="isDisabled(initForm.status, 9)"></el-option>
                            </el-select>

                            <!-- 按钮现在会和选择器在同一行显示 -->
                            <div v-if="initForm.status == 4">
                                <permission permissionId="88">
                                    <template #content>
                                        <el-button type="primary" size="small" :loading="rebackStatus"
                                            :disabled="rebackStatus" @click="rebackStatusFunc"
                                            style="padding: 5px 10px;">
                                            回退状态
                                        </el-button>
                                    </template>
                                </permission>
                            </div>
                        </div>
                    </el-form-item>
                </el-col>

                <el-col :span="12" v-if="initForm.status == 4">
                    <el-form-item label="凭证备注:" prop="verifyinfo">
                        <el-input v-model="dialogForm.verifyinfo" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12" v-if="initForm.status == 3 && dialogForm.status == 4">
                    <el-form-item label="凭证备注:" prop="verifyinfo">
                        <el-input v-model="dialogForm.verifyinfo" placeholder="请输入凭证备注"></el-input>
                    </el-form-item>
                </el-col>
                <!-- <el-col :span="24" v-if="initForm.status == 4 && dialogForm.treatyimgs.length">
                    <el-form-item label="凭证:" prop="treatyimgs">
                        <div class="images">
                            <div class="image" v-for="img in dialogForm.treatyimgs" :key="img.id">
                                <el-image class="img" fit="scale-down" :preview-src-list="[img.url]"
                                    :src="img.url"></el-image>
                            </div>
                        </div>
                    </el-form-item>
                </el-col> -->
                <el-col :span="24" v-if="initForm.status == 4">
                    <el-form-item label="凭证:" prop="treatyimgs">
                        <!-- 默认查看模式 -->
                        <div v-if="!editStatus">
                            <div class="images">
                                <div class="image" v-for="img in dialogForm.treatyimgs" :key="img.id">
                                    <el-image class="img" fit="scale-down" :preview-src-list="[getRealUrl(img.url)]"
                                        :src="getRealUrl(img.url)"></el-image>
                                </div>
                            </div>
                            <permission permissionId="84">
                                <template #content>
                                    <el-button type="primary" size="small" @click="editStatus = true"
                                        style="margin-left:10px; margin-top:10px;">
                                        修改凭证
                                    </el-button>
                                </template>
                            </permission>
                        </div>

                        <!-- 编辑上传模式：修复空列表隐藏上传按钮 -->
                        <div v-else>
                            <permission permissionId="84">
                                <template #content>
                                    <el-upload v-model:file-list="dialogForm.treatyimgs" list-type="picture-card"
                                        accept="image/*" :action="action" :data="uploadImgdata" :name="uploadImgName"
                                        multiple :on-preview="onPreview" :show-file-list="true"
                                        class="force-upload-btn">
                                        <el-button type="primary" size="small">选择图片</el-button>
                                    </el-upload>

                                    <el-button type="primary" size="small" @click="handleSave" style="margin-left:10px;"
                                        :loading="editAwait">
                                        保存凭证
                                    </el-button>
                                </template>
                            </permission>
                        </div>
                    </el-form-item>
                </el-col>
                <el-col :span="24" v-if="initForm.status == 3 && dialogForm.status == 4">
                    <el-form-item label="上传凭证:" prop="treatysids">
                        <el-upload v-model:file-list="fileList" list-type="picture-card" accept="image/*"
                            :action="action" :data="uploadImgdata" :name="uploadImgName" multiple
                            :on-preview="onPreview">
                            <el-button type="primary" size="small">选择图片</el-button>
                        </el-upload>
                    </el-form-item>
                </el-col>
            </el-row>
        </el-form>
        <template #footer>
            <div>
                <permission permissionId="16">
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
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { orderUpdate, updateTreatyByOid, backTreatyByOid } from "@/api/order.js"
import { productDetail } from '@/api/products.js'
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
const rawData = JSON.parse(JSON.stringify(props.detailData))
// 将 priceid、versionid 转为数字，确保与 el-select 的 option value 类型一致
if (rawData.priceid) rawData.priceid = Number(rawData.priceid)
if (rawData.versionid) rawData.versionid = Number(rawData.versionid)
const dialogForm = reactive(rawData)
const initForm = reactive(JSON.parse(JSON.stringify(rawData)))
const emits = defineEmits(['close', 'refresh']);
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

const uploadImgName = 'source'
const uploadImgdata = {
    'adminid': userInfo.id,
    'type': 1
}
const fileList = ref([])
const action = process.env.NODE_ENV == 'development' ? '/api/index/uploadSource' : process.env.VUE_APP_BASE_URL + 'index/uploadSource'
const dialogImageUrl = ref('')
const dialogVisible = ref(false)
//清洗图片地址
function getRealUrl(url) {
    if (!url) return ''
    // 如果地址里已经包含 http，直接返回最后一段真实地址
    if (url.includes('http')) {
        const arr = url.split('http')
        return 'http' + arr[arr.length - 1]
    }
    return url
}
// 预览图片
function onPreview(file) {
    dialogImageUrl.value = getRealUrl(file.url)
    dialogVisible.value = true
}

// 编辑凭证
const editStatus = ref(false) // 控制编辑状态
const editAwait = ref(false)
const rebackStatus = ref(false)
// 刷新订单详情数据
// const refreshDetail = async () => {
//   // 重新获取最新数据（你原来的获取商品/门店不用动）
//   // 这里只刷新订单主数据
//   dialogForm.treatyimgs = [] // 先清空
//   await getProduct() // 重新拉取商品信息
//   // 重新赋值最新数据（模拟从父组件拿到最新 detailData）

// }
// 修改保存凭证
const handleSave = async () => {
    try {
        console.log(dialogForm.treatyimgs)
        editAwait.value = true
        // 1. 取出上传后的 sid
        let sids = dialogForm.treatyimgs
            .map(item => {
                console.log(item.id || item.response?.data?.sid)
                return item.id || item.response?.data?.sid
            })
            .filter(Boolean)
            .join(',')

        console.log(sids)
        if (!sids) {
            ElMessage.warning('请先上传凭证图片')
            return
        }

        // 2. 调用后端接口更新凭证
        let res = await updateTreatyByOid({
            oid: dialogForm.id,
            treatysids: sids,
            aid: userInfo.id
        })

        if (res.code === 200) {
            ElMessage.success('凭证修改成功')
            editStatus.value = false
            editAwait.value = false
            emits('refresh')
            dialogStatus.value = false
        } else {
            editAwait.value = false
            ElMessage.error('凭证修改失败')
        }
    } catch (err) {
        editAwait.value = false
        ElMessage.error('保存异常')
        console.error(err)
    }
}

async function rebackStatusFunc() {
  // 👇 这里加确认提示
  await ElMessageBox.confirm(
    '请问是否要回退已完成状态到已锁车状态（清空已上传凭证）？',
    '提示',
    {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    }
  ).catch(() => {
    // 用户点取消，直接终止
    throw new Error('cancel')
  })

  // 只有用户点了确定，才会执行下面逻辑
  rebackStatus.value = true
  try {
    let res = await backTreatyByOid({
      oid: dialogForm.id,
      aid: userInfo.id
    })
    if (res.code == 200) {
      ElMessage.success('提交成功')
      emits('refresh')
      dialogStatus.value = false
    } else {
      ElMessage.error('提交失败')
    }
  } catch (err) {
    if (err.message !== 'cancel') {
      ElMessage.error('操作异常')
    }
  } finally {
    rebackStatus.value = false
  }
}
// 提交
async function submit() {
    if (fileList.value.length) {
        dialogForm.treatysids = fileList.value.map(item => (item.response.data.sid)).join(',')
    }
    if (editStatus.value) {
        ElMessage.error('凭证未保存')
        return
    }
    if (!lodash.isEqual(dialogForm, initForm)) {
        if (!dialogFormRef.value) return
        await dialogFormRef.value.validate(async (valid, fields) => {
            if (valid) {
                // 有版本列表时，必须选择版本
                if (versionList.value.length && !dialogForm.versionid) {
                    return ElMessage.error('请选择版本')
                }
                submitStatus.value = true
                let submitData = {};
                for (const [key, value] of Object.entries(dialogForm)) {
                    if (!lodash.isEqual(value, initForm?.[key] ?? null)) {
                        submitData[key] = value;
                    }
                }
                if ('priceid' in submitData || 'versionid' in submitData || 'additionids' in submitData) {
                    submitData['colorid'] = dialogForm.priceid
                    submitData['vid'] = dialogForm.versionid ? dialogForm.versionid : ''
                    submitData['addids'] = dialogForm.additionids ? dialogForm.additionids.join(',') : ''
                    delete submitData.priceid
                    delete submitData.versionid
                    delete submitData.additionids
                }
                try {
                    let res = await orderUpdate({
                        ...submitData,
                        oid: dialogForm.id,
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
                    console.log(error);
                } finally {
                    submitStatus.value = false
                }
            }
        })
    }
}

// 判断是否禁用
function isDisabled(initValue, value) {
    const allowedValuesMap = {
        1: [5],
        2: [3, 4, 7],
        3: [2, 4, 7],
        4: [7],
        6: [2, 7],
        8: [7]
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
    // 切换颜色时重置版本和添加件，切回原颜色时恢复初始值
    if (value !== initForm.priceid) {
        dialogForm.versionid = ''
        dialogForm.additionids = []
    } else {
        if (initForm.versionid) dialogForm.versionid = initForm.versionid
        if (initForm.additionids) dialogForm.additionids = initForm.additionids.split(',').map(Number)
    }
    addList.value = []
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
        }
    } else {
        versionList.value = []
    }
}

//  版本改变
function versionChange(value) {
    // console.log('版本', value);
}

// 添加件改变
function addChange(value) {
    // console.log('添加件', value.join(','));
}

// 获取产品数据
async function getProduct() {
    try {
        let res = await productDetail({
            aid: userInfo.id,
            pid: initForm.pid
        })
        if (res.code == 200) {
            colorList.value = res.data.price_info
            colorChange(dialogForm.priceid)
        }
    } catch (error) {
        console.error(error);
    }
}
getProduct()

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

// 关闭弹窗
function close() {
    emits('close');
}

watch(() => props.status, (newValue) => {
    if (newValue) {
        if (dialogForm.treatyimgs) {
            dialogForm.treatyimgs = []
        }
    }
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