<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad" @sortChange="sortChange">
            <template #searchForm="slotProps">
                <el-form :model="searchForm" ref="searchFormRef" label-width="auto">
                    <el-row :gutter="10">
                        <el-col :span="6">
                            <el-form-item label="内容:" prop="keyword">
                                <el-input v-model="searchForm.keyword" placeholder="搜索内容"></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="时间:" prop="daterange">
                                <el-date-picker style="width: 200px;" v-model="searchForm.daterange" type="daterange"
                                    range-separator="至" format="YYYY/MM/DD" value-format="YYYY-MM-DD"
                                    start-placeholder="开始日期" end-placeholder="结束日期" @clear="dateClear" />
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="门店:" prop="sid">
                                <el-select v-model="searchForm.sid" placeholder="门店" no-data-text="无管理的门店">
                                    <el-option v-for="store in storesList" :label="store.name" :value="store.id"
                                        :key="store.id"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="状态:" prop="status">
                                <el-select v-model="searchForm.status" placeholder="状态">
                                    <el-option label="已预约" :value="1"></el-option>
                                    <el-option label="已完成" :value="2"></el-option>
                                    <el-option label="预约取消" :value="3"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="类型:" prop="type">
                                <el-select v-model="searchForm.type" placeholder="类型">
                                    <el-option label="全部" :value="0"></el-option>
                                    <el-option label="维修" :value="1"></el-option>
                                    <el-option label="保养" :value="2"></el-option>
                                </el-select>
                            </el-form-item>
                        </el-col>
                    </el-row>
                </el-form>
                <div class="search">
                    <el-button style="margin-left: 10px;" type="primary" @click="search">搜索</el-button>
                    <el-button style="margin-left: 10px;" @click="reset">重置</el-button>
                    <el-button style="margin-left: 10px;" :loading="excelStatus" :disabled="excelStatus" type="success"
                        @click="excel">导出</el-button>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <permission permissionId="39,40">
                        <template #content>
                            <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </customTable>
        <orderDetailAdmin v-if="(powerList.includes('40') || powerList.includes('*')) && detailStatus"
            :status="detailStatus" :detailData="detailData" @refresh="getData" @close="detailClose"></orderDetailAdmin>
        <orderDetailStore v-if="powerList.includes('39') && detailStatus" :status="detailStatus" :detailData="detailData"
            @refresh="getData" @close="detailClose"></orderDetailStore>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage,ElMessageBox } from 'element-plus'
import { orderList } from '@/api/services'
import { storeList } from '@/api/store.js'
import orderDetailAdmin from './admin/detail.vue'
import orderDetailStore from './store/detail.vue'

const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '维修保养管理'
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id',
    },
    {
        type: 'text',
        label: '用户名称',
        prop: 'nickname',
    },
    {
        type: 'phone',
        label: "联系方式",
        prop: "phone",
    },
    {
        type: 'text',
        label: "问题描述",
        prop: "question",
    },
    {
        type: 'text',
        label: "预约门店",
        prop: "store_name",
    },
    {
        type: 'date',
        label: "预约时间",
        prop: "date",
    },
    {
        type: 'select',
        label: '类型',
        prop: 'type',
        select: [
            {
                label: '维修',
                value: 1
            },
            {
                label: '保养',
                value: 2
            },
        ]
    },
    {
        type: 'select',
        label: '状态',
        prop: 'status',
        select: [
            {
                label: '已预约',
                value: 1
            },
            {
                label: '已完成',
                value: 2
            },
            {
                label: '预约取消',
                value: 3
            },
        ]
    },
    {
        type: 'handel'
    }
])
const customTableRef = ref(null)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const powerList = ref(Object.values(userInfo.powerlist))
const excelStatus = ref(false)
const sortfield = ref('')
const storeIdList = userInfo.storeids ? userInfo.storeids.split(',') : []
const storesList = ref([])
const searchForm = reactive({
    keyword: "",
    daterange: [],
    status: '',
    type: 0,
    sid: storeIdList.length ? Number(storeIdList[0]) : ''
})
const searchFormRef = ref(null)
const detailStatus = ref(false)
const detailData = ref(reactive({}))

// 清空选择的日期范围
function dateClear() {
    searchForm.daterange = []
}


// 导出
async function excel() {
    try {
        excelStatus.value = true
        let res = await orderList({
            aid: userInfo.id,
            ...searchForm,
            datetime: searchForm.daterange.length ? searchForm.daterange[0] : '',
            enddatetime: searchForm.daterange.length ? searchForm.daterange[1] : '',
            sortfield: sortfield.value,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
            excel: 1,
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

// 排序改变
function sortChange(data) {
    if (data.order == "descending") {
        sortfield.value = data.prop + ' ' + 'desc'
    } else {
        sortfield.value = data.prop
    }
    getData()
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
            if (powerList.value.includes('*')) {
                storesList.value = ress.data.data
            } else {
                storesList.value = ress.data.data.filter(item => storeIdList.includes(String(item.id)))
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
    detailData.value = reactive(row)
    detailStatus.value = true
}

// 获取列表数据
async function getData() {
    try {
        tableLoad.value = true
        let res = await orderList({
            aid: userInfo.id,
            ...searchForm,
            sortfield: sortfield.value,
            datetime: searchForm.daterange.length ? searchForm.daterange[0] : '',
            enddatetime: searchForm.daterange.length ? searchForm.daterange[1] : '',
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
            excel: 0,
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