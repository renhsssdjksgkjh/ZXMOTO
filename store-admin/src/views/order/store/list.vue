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
                        <!-- <el-col :span="6">
                            <el-form-item label="手机号:" prop="phone">
                                <el-input v-model="searchForm.phone" placeholder="请输入手机号" clearable></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="用户名称:" prop="name">
                                <el-input v-model="searchForm.name" placeholder="请输入用户名称" clearable></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="身份证号:" prop="idnumber">
                                <el-input v-model="searchForm.idnumber" placeholder="请输入身份证号" clearable></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="颜色:" prop="color">
                                <el-input v-model="searchForm.color" placeholder="请输入用户名称" clearable></el-input>
                            </el-form-item>
                        </el-col> -->
                        <el-col :span="6">
                            <el-form-item label="时间:" prop="daterange">
                                <el-date-picker style="width: 200px;" v-model="searchForm.daterange" type="daterange"
                                    range-separator="至" format="YYYY/MM/DD" value-format="YYYY-MM-DD"
                                    start-placeholder="开始日期" end-placeholder="结束日期" @clear="dateClear" />
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="门店:" prop="sid">
                                <el-select v-model="searchForm.sid" placeholder="请选择门店" no-data-text="无管理的门店">
                                    <el-option v-for="store in storesList" :label="store.name" :value="store.id"
                                        :key="store.id"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="商品:" prop="pid">
                                <el-select v-model="searchForm.pid" placeholder="请选择商品">
                                    <el-option v-for="product in productsList" :label="product.name" :value="product.id"
                                        :key="product.id"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="状态:" prop="status">
                                <el-select v-model="searchForm.status" placeholder="请选择状态">
                                    <el-option label="待付款" :value="1"></el-option>
                                    <el-option label="已付款" :value="2"></el-option>
                                    <el-option label="已锁车" :value="3"></el-option>
                                    <el-option label="已完成" :value="4"></el-option>
                                    <el-option label="订单关闭" :value="5"></el-option>
                                    <el-option label="申请退款" :value="6"></el-option>
                                    <el-option label="退款通过" :value="7"></el-option>
                                    <el-option label="退款拒绝" :value="8"></el-option>
                                    <el-option label="退款到账" :value="9"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                    </el-row>
                </el-form>
                <div class="search">
                    <el-button type="primary" @click="search">搜索</el-button>
                    <el-button @click="reset">重置</el-button>
                    <permission permissionId="17" style="margin-left: 10px;">
                        <template #content>
                            <el-button :loading="excelStatus" :disabled="excelStatus" type="success"
                                @click="excel">导出</el-button>
                        </template>
                    </permission>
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
import { orderListStore } from "@/api/order.js"
import { ElMessage,ElMessageBox } from 'element-plus'
import orderDetail from './detail.vue'
import permission from '@/components/permission.vue'
import { productList } from '@/api/products'
import { storeList } from '@/api/store.js'

const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '门店订单管理'
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id',
    },
    {
        type: 'text',
        label: '用户id',
        prop: 'userid'
    },
    {
        type: 'text',
        label: '生成的订单编号',
        prop: 'orderno',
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
        prop: "createtime",
        sortable: 'custom'
    },
    {
        type: "text",
        label: '订单排序',
        prop: 'sortnum',
        sortable: 'custom'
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
        type: 'select',
        label: '状态',
        prop: 'status',
        select: [
            {
                label: '待支付',
                value: 1,
            },
            {
                label: '已支付',
                value: 2,
            },
            {
                label: '已锁车',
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
                label: '退款通过',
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
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const sortfield = ref('createtime desc')
const customTableRef = ref(null)
const detailStatus = ref(false)
const detailData = ref(reactive({}))
const productsList = ref([])
const excelStatus = ref(false)
const storeIdList = userInfo.storeids ? userInfo.storeids.split(',') : []
const storesList = ref([])
const searchForm = reactive({
    keyword: "",
    name: '',
    phone: '',
    color: '',
    idnumber: '',
    daterange: [],
    pid: '',
    sid: storeIdList.length ? Number(storeIdList[0]) : '',
    status: ''
})
const searchFormRef = ref(null)

// 清空选择的日期范围
function dateClear() {
    searchForm.daterange = []
}

// 排序改变
function sortChange(data) {
    if (data.order == "descending") {
        searchForm.sortfield = data.prop + ' ' + 'desc'
    } else {
        searchForm.sortfield = data.prop
    }
    getData()
}

// 详情关闭
function detailClose() {
    detailStatus.value = false
}

// 详情
function detail(row) {
    detailData.value = reactive(row)
    if (detailData.value.treatyimgs.length) {
        detailData.value.treatyimgs = detailData.value.treatyimgs.map(item => ({
            ...item,
            url: process.env.VUE_APP_BASE_URL + item.url
        }))
    }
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

// 导出
async function excel() {
    //TODO
    if (!searchForm.sid) return
    excelStatus.value = true
    try {
        let res = await orderListStore({
            aid: userInfo.id,
            ...searchForm,
            sortfield: sortfield.value,
            datetime: searchForm.daterange.length ? searchForm.daterange[0] : '',
            enddatetime: searchForm.daterange.length ? searchForm.daterange[1] : '',
            excel: 1
        })
        if (res.code == 200) {
            // ElMessage.success('导出任务发起成功，请前往下载中心查看')
            // setTimeout(() => {
            //     router.push('/downloadCenter')
            // }, 500)
            ElMessageBox.confirm(
                '导出任务发起成功，是否前往下载中心查看？',
                '提示',
                {
                    confirmButtonText: '前往',
                    cancelButtonText: '取消',
                    type: 'success'
                }
            ).then(() => {
                // 点击确定后跳转
                router.push('/downloadCenter').then(() => {
                    window.location.reload()
                })
            }).catch(() => {
                // 取消，不做操作
            })
            // window.open(res.data.data, '_self')
        } else {
            ElMessage.error('导出任务发起失败')
        }
    } catch (error) {
        console.error(error);
    } finally {
        excelStatus.value = false
    }
}

// 获取列表数据
async function getData() {
    if (!searchForm.sid) return
    try {
        tableLoad.value = true
        let res = await orderListStore({
            aid: userInfo.id,
            ...searchForm,
            sortfield: sortfield.value,
            datetime: searchForm.daterange.length ? searchForm.daterange[0] : '',
            enddatetime: searchForm.daterange.length ? searchForm.daterange[1] : '',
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
        // ElMessage.error(error)
    } finally {
        tableLoad.value = false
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
                type: 1,
                num,
            })
            if (ress.code == 200) {
                productsList.value = ress.data.data
            }
        }
    } catch (error) {
        console.error(error);
    }
}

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
                num
            })
            if (ress.code == 200) {
                storesList.value = ress.data.data.filter(item => storeIdList.includes(String(item.id)))
            }
        }
    } catch (error) {
        console.error(error);
    }
}

// 挂载后
onMounted(() => {
    if (customTableRef.value) {
        getData()
        getProducts()
        getStores()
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