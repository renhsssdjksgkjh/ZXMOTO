<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad" @sortChange="sortChange">
            <template #searchForm="slotProps">
                <el-form :model="searchForm" ref="searchFormRef" label-width="auto">
                    <el-row :gutter="10">
                        <el-col :span="6">
                            <el-form-item label="内容:" prop="keyword">
                                <el-input v-model="searchForm.keyword" placeholder="请输入搜索内容" clearable></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="核销码:" prop="code">
                                <el-input v-model="searchForm.code" placeholder="请输入核销码" clearable></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="订单状态:" prop="status">
                                <el-select v-model="searchForm.status" placeholder="请选择状态" clearable>
                                    <el-option label="待支付" :value="0" ></el-option>
                                    <el-option label="待审核" :value="1" ></el-option>
                                    <el-option label="已取消" :value="2"></el-option>
                                    <el-option label="未使用" :value="3"></el-option>
                                    <el-option label="已使用" :value="4"></el-option>
                                    <el-option label="退款" :value="5"></el-option>
                                    <el-option label="已退款" :value="6" ></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="商品:" prop="goodId">
                                <el-select v-model="searchForm.goodId" placeholder="请选择商品" clearable filterable @change="onProductChange" @clear="onProductChange">
                                    <el-option v-for="p in productOptions" :key="p.id" :label="p.name" :value="p.id" />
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
        <writeoffDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose"></writeoffDetail>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import writeoffDetail from './detail.vue'
import { couponOrderList, couponGoodList } from '@/api/order.js'

const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '核销券列表'
const tableColumn = ref([
    {
        type: 'text',
        label: '核销券ID',
        prop: 'id',
    },
    {
        type: 'text',
        label: '核销码',
        prop: 'code'
    },
    {
        type: 'text',
        label: '订单编号',
        prop: 'orderno',
    },
    {
        type: 'text',
        label: '商品名称',
        prop: 'goodName'
    },
    {
        type: 'text',
        label: '用户昵称',
        prop: 'name'
    },
    {
        type: 'phone',
        label: '联系方式',
        prop: 'phone'
    },
    {
        type: "dateTime",
        label: "创建时间",
        prop: "createtime",
        sortable: 'custom'
    },
    // {
    //     type: "dateTime",
    //     label: "更新时间",
    //     prop: "updatetime",
    //     sortable: 'custom'
    // },
    {
        type: 'select',
        label: '订单状态',
        prop: 'status',
        select: [
            { label: '待支付', value: 0 },
            { label: '待审核', value: 1 },
            { label: '已取消', value: 2 },
            { label: '未使用', value: 3 },
            { label: '已使用', value: 4 },
            { label: '退款', value: 5 },
            { label: '已退款', value: 6 },
        ]
    },
    {
        type: 'handel'
    }
])

const searchForm = reactive({
    keyword: '',
    code: '',
    status: '',
    goodId: ''
})
const searchFormRef = ref(null)
const sortfield = ref('createtime desc')
const customTableRef = ref(null)
const detailStatus = ref(false)
const detailData = ref(reactive({}))
const productOptions = ref([])

function sortChange(data) {
    if (data.order == "descending") {
        sortfield.value = data.prop + ' ' + 'desc'
    } else {
        sortfield.value = data.prop
    }
    getData()
}

function detailClose() {
    detailStatus.value = false
}

function detail(row) {
    detailData.value = reactive(row)
    detailStatus.value = true
}

function reset() {
    if (!searchFormRef.value) return
    searchFormRef.value.resetFields()
    search()
}

function search() {
    customTableRef.value.pagination.page = 1
    customTableRef.value.pagination.size = 10
    getData()
}

function onProductChange() {
    // 当选择商品或清空选择时，立即触发搜索
    customTableRef.value.pagination.page = 1
    getData()
}

async function getProducts() {
    try {
        const res = await couponGoodList({})
        if (res.code == 200) {
            productOptions.value = (res.data?.data || []).map(i => ({ id: i.id, name: i.name }))
        }
    } catch (e) { console.error(e) }
}

async function getData() {
    tableLoad.value = true
    try {
        const effectiveKeyword = searchForm.keyword || ''  // keyword 只保留内容搜索
        const res = await couponOrderList({
            keyword: effectiveKeyword,
            goodId: String(searchForm.goodId || ''), // 用 goodId 来筛选商品
            status: String(searchForm.status ?? ''),
            page: String(customTableRef.value.pagination.page),
            num: String(customTableRef.value.pagination.size),
            code: searchForm.code,
        })
        if (res.code == 200) {
            const list = (res.data?.data || []).map(it => ({
                id: it.id,
                userid: it.userId ?? '',
                goodId: it.goodId ?? '',
                goodName: it.goodName ?? '',
                orderno: it.orderCode ?? '',
                code: it.code ?? '',
                paymoney: it.payMoney ?? '',
                money: it.money ?? '',
                name: it.name ?? '',
                phone: it.phone ?? '',
                idnumber: it.idnumber ?? '',
                refundno: it.refundno ?? '',
                createtime: it.createtime ?? '',
                updatetime: it.updatetime ?? '',
                paytime: it.paytime ?? '',
                finishtime: it.finishtime ?? '',
                replyrefundtime: it.replyrefundtime ?? '',
                refundtime: it.refundtime ?? '',
                status: it.status,
                qrcode: it.url ?? ''
            }))
            tableData.value = list
            customTableRef.value.pagination.total = res.data.count ?? 0
        }
    } catch (error) {
        console.error(error)
    } finally {
        tableLoad.value = false
    }
}

onMounted(() => {
    if (customTableRef.value) {
        getProducts()
        getData()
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