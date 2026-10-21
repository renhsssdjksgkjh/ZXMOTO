<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            <template #searchForm="slotProps">
                <el-form :model="searchForm" ref="searchFormRef" label-width="auto">
                    <el-row :gutter="10">
                        <el-col :span="6">
                            <el-form-item label="商品:" prop="pid">
                                <el-select v-model="searchForm.pid" placeholder="请选择商品">
                                    <el-option v-for="product in productsList" :label="product.name" :value="product.id"
                                        :key="product.id"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                    </el-row>
                </el-form>
                <div class="search">
                    <el-button type="primary" @click="search">搜索</el-button>
                    <el-button @click="reset">重置</el-button>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <div class="btn">
                        <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                    </div>
                </div>
            </template>
        </customTable>
        <orderDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose"></orderDetail>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { refundList } from "@/api/order.js"
import { productList } from '@/api/products'
import orderDetail from './detail.vue'

const tableTitle = ref('申请退款管理')
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id'
    },
    {
        type: 'text',
        label: '用户id',
        prop: 'userid'
    },
    {
        type: 'text',
        label: "用户称呼",
        prop: "nickname",
    },
    {
        type: 'phone',
        label: "用户联系方式",
        prop: "phone",
    },
    {
        type: 'text',
        label: '生成的订单编号',
        prop: 'orderno',
    },
    {
        type: "text",
        label: '生成的退款编号',
        prop: "refundno",
    },
    {
        type: 'text',
        label: '实际退款金额',
        prop: 'refundmoney'
    },
    {
        type: 'text',
        label: '商品名称',
        prop: 'name'
    },
    {
        type: 'text',
        label: '商品总价',
        prop: 'money'
    },
    {
        type: 'text',
        label: '实际支付价格/定金',
        prop: 'paymoney',
    },
    {
        type: 'text',
        label: "备注信息",
        prop: "otherinfo",
    },
    {
        type: "dateTime",
        label: "创建时间",
        prop: "createtime"
    },
    {
        type: "dateTime",
        label: "更新时间",
        prop: "updatetime"
    },
    {
        type: "dateTime",
        label: "退款时间",
        prop: "refundtime"
    },
    {
        type: 'text',
        label: "获取的积分",
        prop: "have_get_score"
    },
    {
        type: 'select',
        label: '状态',
        prop: 'status',
        select: [
            {
                label: '待付款',
                value: 1,
            },
            {
                label: '已付款',
                value: 2,
            },
            {
                label: '待提车',
                value: 3,
            },
            {
                label: '已完成',
                value: 4,
            },
            {
                label: '订单关闭',
                value: 5,
            },
            {
                label: '申请退款',
                value: 6,
            },
            {
                label: '退款审核通过',
                value: 7,
            },
            {
                label: '退款拒绝',
                value: 8,
            },
            {
                label: '退款到账',
                value: 9,
            },
        ]
    },
    {
        type: 'handel'
    }
])
const tableData = ref([])
const tableLoad = ref(false)
const customTableRef = ref(null)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const searchForm = reactive({
    pid: ''
})
const searchFormRef = ref(null)
const detailStatus = ref(false)
const detailData = reactive({})
const productsList = ref([])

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
                productsList.value = ress.data.data
            }
        }
    } catch (error) {
        console.error(error);
    }
}

// 详情关闭
function detailClose() {
    detailStatus.value = false
}

// 详情
function detail(row) {
    Object.assign(detailData, row);
    detailStatus.value = true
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

// 获取数据
async function getData() {
    tableLoad.value = true
    try {
        let res = await refundList({
            aid: userInfo.id,
            pid: searchForm.pid,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
        })
        if (res.code == 200) {
            customTableRef.value.pagination.total = res.data.count
            tableData.value = res.data.data
        }
    } catch (error) {
        console.log(error);
    } finally {
        tableLoad.value = false
    }
}

onMounted(() => {
    if (customTableRef.value) {
        getData()
        getProducts()
    }
})

</script>

<style lang="less" scoped>
.page {
    .search {
        display: flex;
        justify-content: flex-end;
    }

    .handel {
        .btn {
            margin: 5px;
        }
    }

}
</style>
