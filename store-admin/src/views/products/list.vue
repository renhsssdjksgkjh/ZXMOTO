<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad" @switchChange="handleSwitchChange">
            <template #searchForm="slotProps">
                <el-form :model="searchForm" ref="searchFormRef" label-width="auto">
                    <el-row :gutter="10">
                        <el-col :span="6">
                            <el-form-item label="内容:" prop="keyword">
                                <el-input v-model="searchForm.keyword" placeholder="搜索内容"></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="类型:" prop="type">
                                <el-select v-model="searchForm.type" placeholder="类型">
                                    <el-option label="机车" :value="1"></el-option>
                                    <el-option label="配件" :value="2"></el-option>
                                    <el-option label="其他" :value="3"></el-option>
                                    <el-option label="券" :value="4"></el-option>
                                    <el-option label="全部" :value="0"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item prop="showdelete">
                                <el-checkbox v-model="searchForm.showdelete">显示已删除商品</el-checkbox>
                            </el-form-item>
                        </el-col>
                    </el-row>
                </el-form>
                <div class="search">
                    <el-button style="margin-left: 10px;" type="primary" @click="search">搜索</el-button>
                    <el-button style="margin-left: 10px;" @click="reset">重置</el-button>
                </div>
            </template>
            <template #tableFunctions="slotProps">
                <div class="search">
                    <permission permissionId="9">
                        <template #content>
                            <el-button style="margin-left: 10px;" type="primary" @click="add">创建产品</el-button>
                        </template>
                    </permission>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <permission permissionId="49">
                        <template #content>
                            <el-button type="primary" size="small" :loading="tableLoad" :disabled="tableLoad" @click="detail(slotProps.row)">详情</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </customTable>
        <productAdd v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></productAdd>
        <productDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="refreshFromDetail"
            @close="detailClose"></productDetail>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { productList, upShow } from '@/api/products'
import { ElMessage } from 'element-plus'
import productDetail from './detail.vue'
import productAdd from './add.vue'


const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '产品管理'
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id',
    },
    {
        type: 'text',
        label: '产品名称',
        prop: 'name',
    },
    {
        type: 'text',
        label: "标价",
        prop: "price",
    },
    {
        type: 'text',
        label: "定金",
        prop: "orderprice",
    },
    {
        type: 'text',
        label: "总库存",
        prop: "stock",
    },
    {
        type: 'text',
        label: "剩余库存",
        prop: "left_stock",
    },
    {
        type: 'select',
        label: '类型',
        prop: 'type',
        select: [
            {
                label: '机车',
                value: 1
            },
            {
                label: '配件',
                value: 2
            },
            {
                label: '其他',
                value: 3
            },
            {
                label: '券',
                value: 4
            },
        ]
    },
    {
        type: 'select',
        label: '是否显示价格',
        prop: 'showprice',
        select: [
            {
                label: '显示',
                value: 1
            },
            {
                label: '不显示',
                value: 0
            },
        ]
    },
    {
        type: 'switch',
        label: '弹窗',
        prop: 'show_popup',
    },
//     {
//   type: 'switch',
//   label: '试驾',
//   prop: 'allowdrive',
// },
    {
        type: 'select',
        label: '状态',
        prop: 'status',
        select: [
            {
                label: '正常',
                value: 1
            },
            {
                label: '已下架',
                value: 2
            },
            {
                label: '删除',
                value: 0
            },
        ]
    },
    {
        type: 'handel'
    }
])
const customTableRef = ref(null)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const searchForm = reactive({
    keyword: '',
    type: 0,
    showdelete: false
})
const searchFormRef = ref(null)
const addStatus = ref(false)
const detailStatus = ref(false)
const detailData = ref(reactive({}))

// 新增
function add() {
    addStatus.value = true
}

// 新增弹窗关闭
function addClose() {
    addStatus.value = false
}

// 详情关闭
function detailClose() {
    detailStatus.value = false
}

// 详情
function detail(row) {
    detailData.value = reactive(row)
    detailStatus.value = true
}

// 子组件（详情）提交成功后强制刷新
async function refreshFromDetail() {
    await getData()
}

// 处理checkbox列变更（弹窗开关）
async function handleSwitchChange({ row, prop, value }) {
    if (prop === 'show_popup') {
        try {
            let res = await upShow({
                show: value ? 1 : 0,
                product_id: row.id
            })
            if (res.code == 200) {
                row[prop] = value ? 1 : 0
                ElMessage.success(value ? '已开启弹窗' : '已关闭弹窗')
            } else {
                ElMessage.error('设置失败')
            }
        } catch (error) {
            ElMessage.error('设置失败')
        }
    }
    //试驾
      if (prop === 'allowdrive') {
    try {
        //调用修改接口
    //   let res = await upShow({
    //     allowdrive: value ? 1 : 0,
    //     product_id: row.id
    //   }) 
    //   if (res.code == 200) {
    //     row[prop] = value ? 1 : 0
    //     ElMessage.success(value ? '已开启试驾' : '已关闭试驾')
    //   } else {
    //     ElMessage.error('设置失败')
    //   }
    } catch (error) {
      ElMessage.error('设置失败')
    }
  }
}

// 重置
function reset() {
    if (!searchFormRef.value) return
    searchFormRef.value.resetFields()
    search()
}

// 搜索
function search() {
    customTableRef.value.pagination.page = 1
    customTableRef.value.pagination.size = 10
    getData()
}

// 获取列表数据
async function getData() {
    try {
        tableLoad.value = true
        let res = await productList({
            aid: userInfo.id,
            keyword: searchForm.keyword,
            type: searchForm.type,
            showdelete: searchForm.showdelete ? 1 : 0,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
            excel: 0
        })
        if (res.code == 200) {
            tableData.value = res.data.data
            customTableRef.value.pagination.total = res.data.count
        }
    } catch (error) {
        console.error(error);
    } finally {
        tableLoad.value = false
    }
}

// 挂载后
onMounted(() => {
    if (customTableRef.value) {
        getData()
    }
})
</script>

<style lang="less" scoped>
.page {

    .search {
        display: flex;
        justify-content: end;
    }

    .handel {
        .btn {
            margin: 5px;
        }
    }

}
</style>