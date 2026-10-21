<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            <template #searchForm="slotProps">
                <el-form :model="searchForm" ref="searchFormRef" label-width="auto">
                    <el-row :gutter="10">
                        <el-col :span="6">
                            <el-form-item label="内容:" prop="keyword">
                                <el-input v-model="searchForm.keyword" placeholder="搜索内容"></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="状态:" prop="status">
                                <el-select v-model="searchForm.status" placeholder="状态">
                                    <el-option label="正常" :value="1"></el-option>
                                    <el-option label="歇业" :value="2"></el-option>
                                    <el-option label="删除" :value="0"></el-option>
                                </el-select>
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
                <div class="tableFunctions">
                    <permission style="margin-left: 10px;" permissionId="50">
                        <template #content>
                            <el-button type="primary" @click="add">创建门店</el-button>
                        </template>
                    </permission>
                    <permission style="margin-left: 10px;" permissionId="48">
                        <template #content>
                            <el-button :loading="excelStatus" :disabled="excelStatus" type="success"
                                @click="excel">导出</el-button>
                        </template>
                    </permission>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <permission permissionId="49">
                        <template #content>
                            <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                        </template>
                    </permission>
                    <permission permissionId="51">
                        <template #content>
                            <el-button v-if="slotProps.row.status != 0 && slotProps.row.status != 2"
                                :loading="stopStatus == slotProps.row.id" :disabled="stopStatus == slotProps.row.id"
                                type="danger" size="small" @click="stop(slotProps.row.id)">歇业</el-button>
                        </template>
                    </permission>
                    <permission permissionId="51">
                        <template #content>
                            <el-button v-if="slotProps.row.status != 0" :loading="delStatus == slotProps.row.id"
                                :disabled="delStatus == slotProps.row.id" type="danger" size="small"
                                @click="del(slotProps.row.id)">删除</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </customTable>
        <storeAdd v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></storeAdd>
        <storeDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose"></storeDetail>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import storeDetail from './detail.vue'
import storeAdd from './add.vue'
import { storeList, storeUpdate } from '@/api/store'


const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '门店管理'
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id',
    },
    {
        type: 'text',
        label: '门店名称',
        prop: 'name',
    },
    {
        type: 'text',
        label: "经销商",
        prop: "company",
    },
    {
        type: 'text',
        label: "负责人",
        prop: "uname",
    },
    {
        type: 'phone',
        label: "联系方式",
        prop: "phone",
    },
    {
        type: 'select',
        label: '类型',
        prop: 'isvirtual',
        select: [
            {
                label: '虚拟门店',
                value: 1
            },
            {
                label: '实体门店',
                value: 0
            },
        ]
    },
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
                label: '歇业',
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
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const searchForm = reactive({
    keyword: '',
    status: 1
})
const searchFormRef = ref(null)
const customTableRef = ref(null)
const detailStatus = ref(false)
const detailData = ref(reactive({}))
const addStatus = ref(false)
const excelStatus = ref(false)
const stopStatus = ref('')
const delStatus = ref('')

// 导出
async function excel() {
    excelStatus.value = true
    try {
        let res = await storeList({
            aid: userInfo.id,
            keyword: searchForm.keyword,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
            status: status.value,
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

// 新增弹窗关闭
function addClose() {
    addStatus.value = false
}

// 详情关闭
function detailClose() {
    detailStatus.value = false
}

// 歇业
function stop(selectionId) {
    ElMessageBox.confirm('是否歇业选中门店？', '提示', {
        confirmButtonText: "确定",
        cancelButtonText: "取消",
        type: 'warning'
    }).then(async () => {
        stopStatus.value = true
        try {
            let res = await storeUpdate({
                aid: userInfo.id,
                sid: selectionId,
                status: 2
            })
            if (res.code == 200) {
                ElMessage.error(`歇业成功`)
            } else {
                ElMessage.error(`歇业失败`)
            }
        } catch (error) {
            console.error(error);
        }
        stopStatus.value = false
        getData()
    }).catch(() => { })
}

// 删除
function del(selectionId) {
    ElMessageBox.confirm('是否删除选中门店？', '提示', {
        confirmButtonText: "确定",
        cancelButtonText: "取消",
        type: 'warning'
    }).then(async () => {
        delStatus.value = true
        try {
            let res = await storeUpdate({
                aid: userInfo.id,
                sid: selectionId,
                status: 0
            })
            if (res.code == 200) {
                ElMessage.error(`删除成功`)
            } else {
                ElMessage.error(`删除失败`)
            }
        } catch (error) {
            console.error(error);
        }
        delStatus.value = false
        getData()
    }).catch(() => { })
}


// 详情
function detail(row) {
    detailData.value = reactive(row)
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

// 创建门店
function add() {
    addStatus.value = true
}

// 获取列表数据
async function getData() {
    try {
        tableLoad.value = true
        let res = await storeList({
            aid: userInfo.id,
            ...searchForm,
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

    .tableFunctions {
        display: flex;
    }

    .handel {
        .btn {
            margin: 5px;
        }
    }

}
</style>