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
                    </el-row>
                </el-form>
                <div class="search">
                    <el-button style="margin-left: 10px;" type="primary" @click="search">搜索</el-button>
                    <el-button style="margin-left: 10px;" @click="reset">重置</el-button>
                </div>
            </template>
            <template #tableFunctions>
                <div>
                    <el-button type="primary" @click="add">创建管理员</el-button>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <div class="btn">
                        <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                    </div>
                    <permission permissionId="5">
                        <template #content>
                            <el-button type="danger" size="small" @click="resetPwd(slotProps.row.id)">重置密码</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </customTable>
        <adminAdd v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></adminAdd>
        <adminDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose"></adminDetail>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { adminsList, resetAdminPwd } from '@/api/admin'
import adminDetail from './detail.vue'
import adminAdd from './add.vue'

const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '管理员管理'
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id'
    },
    {
        type: 'text',
        label: '管理员名称',
        prop: "username"
    },
    {
        type: "select",
        label: '状态',
        prop: "status",
        select: [
            {
                label: "正常",
                value: 1
            },
            {
                label: "停用",
                value: 0
            },
        ]
    },
    {
        type: "handel"
    }
])
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const customTableRef = ref(null)
const detailStatus = ref(false)
const detailData = ref(reactive({}))
const resetPwdStatus = ref(false)
const searchForm = reactive({
    keyword: ''
})
const searchFormRef = ref(null)
const addStatus = ref(false)


// 搜索
function search() {
    customTableRef.value.pagination.page = 1
    customTableRef.value.pagination.size = 10
    getData()
}

// 重置
function reset() {
    if (!searchFormRef.value) return
    searchFormRef.value.resetFields()
    search()
}

// 新增 
function add() {
    addStatus.value = true
}

// 新增弹窗关闭
function addClose() {
    addStatus.value = false
}

// 详情
function detail(row) {
    detailData.value = reactive(row)
    detailStatus.value = true
}

// 关闭详情弹窗
function detailClose() {
    detailStatus.value = false
}

// 重置密码
function resetPwd(selectionId) {
    ElMessageBox.confirm('是否重置该管理员密码？', '提示', {
        confirmButtonText: "确定",
        cancelButtonText: "取消",
        type: 'warning'
    }).then(async () => {
        try {
            resetPwdStatus.value = selectionId
            let res = await resetAdminPwd({
                aid: userInfo.id,
                opaid: selectionId,
            })
            if (res.code == 200) {
                ElMessage.success(`重置成功`)
                getData()
            } else {
                ElMessage.error(`重置失败`)
            }
        } catch (error) {
            console.error(error);
            ElMessage.error('重置失败')
        } finally {
            resetPwdStatus.value = ''
        }
    }).catch(() => { })
}

// 获取列表数据
async function getData() {
    try {
        tableLoad.value = true
        let res = await adminsList({
            aid: userInfo.id,
            ...searchForm,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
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