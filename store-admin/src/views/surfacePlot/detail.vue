<template>
    <div>
        <el-dialog title="新增封面图" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="主图:" prop="sid">
                            <div class="images">
                                <div class="image">
                                    <el-image class="img" :preview-src-list="[dialogForm.headimgurl]"
                                        :src="dialogForm.headimgurl"></el-image>
                                </div>
                            </div>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="id:" prop="id">
                            <el-input v-model="dialogForm.id" disabled></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="跳转类型:" prop="type">
                            <el-select v-model="dialogForm.type" placeholder="请选择跳转类型">
                                <el-option label="商品" :value="1"></el-option>
                                <el-option label="外链" :value="2"></el-option>
                                <el-option label="不跳转" :value="0"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="dialogForm.type == 1">
                        <el-form-item label="跳转商品:" prop="gid">
                            <el-select v-model="dialogForm.gid" placeholder="请选择跳转商品" no-data-text="无可选择的商品">
                                <el-option v-for="product in productsList" :label="product.name" :value="product.id"
                                    :key="product.id"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="dialogForm.type == 2">
                        <el-form-item label="外链:" prop="link">
                            <el-input v-model="dialogForm.link" placeholder="请输入外链地址"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="排序:" prop="sort">
                            <el-input-number style="width: 100%;" v-model="dialogForm.sort" :min="1" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="开始时间:" prop="starttime">
                            <el-date-picker style="width: 100%;" v-model="dialogForm.starttime"
                                :disabled-date="disabledStarttime" value-format="YYYY-MM-DD HH:mm:ss" type="datetime"
                                placeholder="请选择开始时间" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="结束时间:" prop="endtime">
                            <el-date-picker style="width: 100%;" v-model="dialogForm.endtime"
                                :disabled-date="disabledEndtime" value-format="YYYY-MM-DD HH:mm:ss" type="datetime"
                                placeholder="请选择开始时间" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="状态" prop="status">
                            <el-select v-model="dialogForm.status">
                                <el-option label="正常" :value="1"></el-option>
                                <el-option label="不显示" :value="2"></el-option>
                                <el-option label="删除" :value="0"></el-option>
                            </el-select>
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="59">
                        <template #content>
                            <el-button type="primary" size="small" :loading="submitStatus" :disabled="submitStatus"
                                @click="submit">提交</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </el-dialog>
    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance } from 'vue';
import { ElMessage } from 'element-plus';
import { productList } from '@/api/products'
import { sufacePlotUpadte } from '@/api/backstage'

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
const initForm = reactive({
    ...JSON.parse(JSON.stringify(props.detailData)),
    imgs: JSON.parse(JSON.stringify(props.detailData)).headimgurl ? [
        {
            name: JSON.parse(JSON.stringify(props.detailData)).imgsid,
            url: JSON.parse(JSON.stringify(props.detailData)).headimgurl
        }
    ] : [],
})
const dialogForm = reactive({
    ...JSON.parse(JSON.stringify(props.detailData)),
    imgs: JSON.parse(JSON.stringify(props.detailData)).headimgurl ? [
        {
            name: JSON.parse(JSON.stringify(props.detailData)).imgsid,
            url: JSON.parse(JSON.stringify(props.detailData)).headimgurl
        }
    ] : [],
})
const dialogFormRef = ref(null)
const rules = reactive({
    type: [
        { required: true, message: '请选择跳转类型', trigger: 'change' }
    ],
    gid: [
        { required: true, message: '请选择跳转商品', trigger: 'change' }
    ],
    link: [
        { required: true, message: '请输入外链', trigger: 'blur' }
    ],
    sort: [
        { required: true, message: '请选择排序', trigger: 'change' }
    ],
    status: [
        { required: true, message: '请选择状态', trigger: 'change' }
    ]
})
const submitStatus = ref(false)
const productsList = ref([])
const lodash = getCurrentInstance().appContext.config.globalProperties.$lodash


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

// 提交表单
async function submit() {
    if (!lodash.isEqual(dialogForm, initForm)) {
        if (!dialogFormRef.value) return
        await dialogFormRef.value.validate(async (valid, fields) => {
            if (valid) {
                let submitData = {
                    aid: userInfo.id,
                    lid: dialogForm.id
                };
                for (const [key, value] of Object.entries(dialogForm)) {
                    if (!lodash.isEqual(value, initForm?.[key] ?? null)) {
                        submitData[key] = value;
                    }
                }
                try {
                    submitStatus.value = true
                    let res = await sufacePlotUpadte(submitData)
                    if (res.code == 200) {
                        ElMessage.success('提交成功')
                        dialogStatus.value = false
                        emits('refresh')
                    } else {
                        ElMessage.error('提交失败')
                    }
                } catch (error) {
                    ElMessage.error('提交失败')
                } finally {
                    submitStatus.value = false
                }
            }
        })
    }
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
.images {

    .image {
        width: 100px;
    }
}
</style>