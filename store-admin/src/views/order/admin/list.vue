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
                                    <template #header>
                                        <el-input placeholder="请输入内容" v-model="storeContent" @input="storeInput"
                                            clearable></el-input>
                                    </template>
                                    <el-option v-for="store in stores" :label="store.name" :value="store.id"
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
                                    <el-option label="退款到账" :value="9"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                    </el-row>
                </el-form>
                <div class="search">
                    <el-button type="primary" @click="search">搜索</el-button>
                    <el-button @click="reset">重置</el-button>
                    <permission permissionId="14" style="margin-left: 10px;">
                        <template #content>
                            <el-button :loading="excelStatus" :disabled="excelStatus" type="success"
                                @click="excel">导出</el-button>
                        </template>
                    </permission>
                    <el-button style="margin-left: 10px;" :loading="importStatus" type="warning"
                        @click="importDialogVisible = true">批量导入</el-button>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <div class="btn">
                        <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                    </div>
                    <div class="btn"
                        v-if="(slotProps.row.status == 2 || slotProps.row.status == 3) && slotProps.row.show_popup == 1">
                        <el-button type="warning" size="small" @click="openDeliveryDialog(slotProps.row)">维护</el-button>
                    </div>
                </div>
            </template>
        </customTable>
        <orderDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose"></orderDetail>

        <!-- 导入结果弹窗 -->
        <el-dialog title="批量导入结果" v-model="importResultVisible" width="750px" :close-on-click-modal="false">
            <div style="margin-bottom: 15px;">
                <el-alert v-if="importResult.success_count > 0 && importResult.fail_count === 0" type="success"
                    :title="`全部导入成功，共 ${importResult.success_count} 条`" :closable="false" />
                <el-alert v-else-if="importResult.success_count > 0 && importResult.fail_count > 0" type="warning"
                    :title="`成功导入 ${importResult.success_count} 条，失败 ${importResult.fail_count} 条`" :closable="false" />
                <el-alert v-else type="error" :title="`全部导入失败，共 ${importResult.fail_count} 条`" :closable="false" />
            </div>
            <template v-if="importResult.fail_rows && importResult.fail_rows.length > 0">
                <!-- 维护导入失败（对象数组） -->
                <el-table v-if="typeof importResult.fail_rows[0] === 'object'" :data="importResult.fail_rows" border
                    stripe max-height="400" style="width: 100%">
                    <el-table-column prop="orderno" label="订单编号" width="180" />
                    <el-table-column prop="delivery_sort" label="生产序号" width="130" />
                    <el-table-column prop="reason" label="失败原因" />
                </el-table>
                <!-- 订单导入失败（字符串数组） -->
                <div v-else style="max-height: 400px; overflow-y: auto;">
                    <p v-for="(msg, idx) in importResult.fail_rows" :key="idx" style="margin: 5px 0; color: #f56c6c;">{{
                        msg }}</p>
                </div>
                <div v-if="importResult.fail_file_url" style="margin-top: 15px; text-align: right;">
                    <el-button type="primary" @click="downloadFailExcel">下载失败数据Excel</el-button>
                </div>
            </template>
            <template #footer>
                <el-button @click="importResultVisible = false">关闭</el-button>
            </template>
        </el-dialog>

        <!-- 维护订单排序和发货时间弹窗 -->
        <el-dialog title="维护订单排序和预计发货时间" v-model="deliveryDialogVisible" width="500px" :close-on-click-modal="false">
            <el-form :model="deliveryForm" label-width="120px">
                <el-form-item label="订单编号">
                    <el-input :model-value="deliveryForm.orderno" disabled></el-input>
                </el-form-item>
                <el-form-item label="锁车排序">
                    <el-input :model-value="deliveryForm.lock_sort || '系统自动生成'" disabled></el-input>
                </el-form-item>
                <el-form-item label="锁车时间">
                    <el-input :model-value="deliveryForm.lock_time || '未锁车'" disabled></el-input>
                </el-form-item>
                <el-form-item label="预计发货时间">
                    <el-input :model-value="deliveryForm.expected_delivery_date || '锁车后自动计算'" disabled></el-input>
                </el-form-item>
                <el-form-item label="生产序号（旧）">
                    <el-input v-model="deliveryForm.delivery_sort" placeholder="请输入生产序号" type="number"></el-input>
                </el-form-item>
            </el-form>
            <template #footer>
                <el-button @click="deliveryDialogVisible = false">取消</el-button>
                <el-button type="primary" :loading="deliverySubmitting" @click="submitDeliveryInfo">保存</el-button>
            </template>
        </el-dialog>

        <!-- 导出类型选择弹窗 -->
        <el-dialog title="选择导出类型" v-model="exportDialogVisible" width="400px" :close-on-click-modal="false">
            <div style="text-align: center;">
                <p style="margin-bottom: 20px;">请选择要导出的订单类型</p>
                <el-button type="primary" @click="confirmExport('normal')" :loading="excelStatus">导出普通订单</el-button>
                <el-button type="warning" @click="confirmExport('maintenance')"
                    :loading="excelStatus">导出维护订单</el-button>
            </div>
            <template #footer>
                <el-button @click="exportDialogVisible = false">取消</el-button>
            </template>
        </el-dialog>

        <!-- 导入类型选择弹窗 -->
        <el-dialog title="选择导入类型" v-model="importDialogVisible" width="400px" :close-on-click-modal="false">
            <div style="text-align: center;">
                <p style="margin-bottom: 20px;">请选择要导入的类型</p>
                <el-upload style="display: inline-block; margin-right: 10px;" :show-file-list="false"
                    :before-upload="beforeImportUpload" :http-request="(opt) => handleImportUpload(opt, 'delivery')"
                    accept=".xls,.xlsx">
                    <el-button :loading="importStatus" type="warning">维护批量导入</el-button>
                </el-upload>
                <el-upload style="display: inline-block;" :show-file-list="false" :before-upload="beforeImportUpload"
                    :http-request="(opt) => handleImportUpload(opt, 'order')" accept=".xls,.xlsx">
                    <el-button :loading="importStatus" type="primary">订单批量导入</el-button>
                </el-upload>
            </div>
            <template #footer>
                <el-button @click="importDialogVisible = false">取消</el-button>
            </template>
        </el-dialog>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { orderList, orderListStore, updateDeliveryInfo, importDeliveryInfo, importOrderByFile } from "@/api/order.js"
import orderDetail from './detail.vue'
import permission from '@/components/permission.vue'
import { productList } from '@/api/products'
import { getStoreListByOrder } from '@/api/store.js'
import router from '@/router'

const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '订单管理'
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
        type: "text",
        label: '锁车排序',
        prop: 'lock_sort',
    },
    {
        type: "text",
        label: '锁车时间',
        prop: 'lock_time',
    },
    {
        type: "text",
        label: '预计发货时间',
        prop: 'expected_delivery_date_text',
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

const searchForm = reactive({
    keyword: "",
    name: '',
    phone: '',
    color: '',
    idnumber: '',
    daterange: [],
    pid: '',
    sid: '',
    status: ''
})
const searchFormRef = ref(null)
const storesList = ref([])
const sortfield = ref('createtime desc')
const customTableRef = ref(null)
const detailStatus = ref(false)
const detailData = ref(reactive({}))
const productsList = ref([])
const excelStatus = ref(false)
const exportDialogVisible = ref(false)
const exportType = ref('')
const storeContent = ref('')
const stores = ref([])
const deliveryDialogVisible = ref(false)
const deliverySubmitting = ref(false)
const deliveryForm = reactive({
    oid: '',
    orderno: '',
    delivery_sort: '',
    expected_delivery_date: '',
    lock_sort: '',
    lock_time: ''
})
const importDialogVisible = ref(false)
const importStatus = ref(false)
const importResultVisible = ref(false)
const importResult = reactive({
    success_count: 0,
    fail_count: 0,
    fail_rows: [],
    fail_file_url: ''
})

// 打开维护弹窗
function openDeliveryDialog(row) {
    deliveryForm.oid = row.id
    deliveryForm.orderno = row.orderno
    deliveryForm.delivery_sort = row.delivery_sort || ''
    deliveryForm.expected_delivery_date = row.expected_delivery_date || row.expected_delivery_date_text || ''
    deliveryForm.lock_sort = row.lock_sort || ''
    deliveryForm.lock_time = row.lock_time || ''
    deliveryDialogVisible.value = true
}

// 提交维护信息
async function submitDeliveryInfo() {
    deliverySubmitting.value = true
    try {
        let res = await updateDeliveryInfo({
            oid: deliveryForm.oid,
            delivery_sort: deliveryForm.delivery_sort ?? '',
            expected_delivery_date: deliveryForm.expected_delivery_date ?? ''
        })
        if (res.code == 200) {
            ElMessage.success('保存成功')
            deliveryDialogVisible.value = false
            getData()
        } else {
            ElMessage.error(res.msg || '保存失败')
        }
    } catch (error) {
        ElMessage.error(error || '保存失败')
    } finally {
        deliverySubmitting.value = false
    }
}

// 批量导入前校验
function beforeImportUpload(file) {
    const ext = file.name.split('.').pop().toLowerCase()
    if (!['xls', 'xlsx'].includes(ext)) {
        ElMessage.error('请上传xls或xlsx格式的文件')
        return false
    }
    return true
}

// 批量导入上传
async function handleImportUpload(options, type) {
    importStatus.value = true
    importDialogVisible.value = false
    try {
        const formData = new FormData()
        formData.append('file', options.file)
        const apiFn = type === 'order' ? importOrderByFile : importDeliveryInfo
        let res = await apiFn(formData)
        if (res.code == 200) {
            const data = res.data || {}
            importResult.success_count = data.success_count || data.suc_num || 0
            importResult.fail_count = data.fail_count || (data.fail_rows ? data.fail_rows.length : 0)
            importResult.fail_rows = data.fail_rows || []
            importResult.fail_file_url = data.fail_file_url || ''
            importResultVisible.value = true
            if (importResult.success_count > 0) {
                getData()
            }
        } else {
            ElMessage.error(res.msg || '导入失败')
        }
    } catch (error) {
        ElMessage.error(error || '导入失败')
    } finally {
        importStatus.value = false
    }
}

// 下载失败数据Excel
function downloadFailExcel() {
    if (importResult.fail_file_url) {
        window.open(importResult.fail_file_url, '_blank')
    }
}

// 门店搜索
function storeInput(e) {
    stores.value = storesList.value.filter(store => store.name.includes(e))
}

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
function excel() {
    exportDialogVisible.value = true
}

async function confirmExport(type) {
    exportDialogVisible.value = false
    excelStatus.value = true
    try {
        let res = null
        const params = {
            aid: userInfo.id,
            ...searchForm,
            sortfield: sortfield.value,
            datetime: searchForm.daterange.length ? searchForm.daterange[0] : '',
            enddatetime: searchForm.daterange.length ? searchForm.daterange[1] : '',
            excel: 1,
            export_type: type
        }
        if (searchForm.sid) {
            res = await orderListStore(params)
        } else {
            res = await orderList(params)
        }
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

// 获取门店数据
async function getStores() {
    try {
        let res = await getStoreListByOrder({
            aid: userInfo.id,
        })
        if (res.code == 200) {
            let num = res.data.count
            let ress = await getStoreListByOrder({
                aid: userInfo.id,
                num
            })
            if (ress.code == 200) {
                storesList.value = ress.data.data
                stores.value = storesList.value
            }
        }
    } catch (error) {
        console.error(error);
    }
}

// 获取列表数据
async function getData() {
    try {
        tableLoad.value = true
        let res = null
        if (searchForm.sid) {
            res = await orderListStore({
                aid: userInfo.id,
                ...searchForm,
                sortfield: sortfield.value,
                datetime: searchForm.daterange.length ? searchForm.daterange[0] : '',
                enddatetime: searchForm.daterange.length ? searchForm.daterange[1] : '',
                page: customTableRef.value.pagination.page,
                num: customTableRef.value.pagination.size,
                excel: 0
            })
        } else {
            res = await orderList({
                aid: userInfo.id,
                ...searchForm,
                datetime: searchForm.daterange.length ? searchForm.daterange[0] : '',
                enddatetime: searchForm.daterange.length ? searchForm.daterange[1] : '',
                page: customTableRef.value.pagination.page,
                num: customTableRef.value.pagination.size,
                sortfield: sortfield.value,
                excel: 0
            })
        }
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
        justify-content: flex-end;
    }

    .handel {
        .btn {
            margin: 5px;
        }
    }

}
</style>