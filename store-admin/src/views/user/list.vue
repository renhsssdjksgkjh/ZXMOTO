<template>
    <div>
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            <template #searchForm="slotProps">
                <el-form :model="searchForm" ref="searchFormRef" label-width="auto">
                    <el-row :gutter="10">
                        <el-col :span="6">
                            <el-form-item label="内容:" prop="keyword">
                                <el-input v-model="searchForm.keyword" placeholder="请输入搜索内容"></el-input>
                            </el-form-item>
                        </el-col>
                    </el-row>
                </el-form>
                <div class="search">
                    <el-button style="margin-left: 10px;" type="primary" @click="search">搜索</el-button>
                    <el-button style="margin-left: 10px;" @click="reset">重置</el-button>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <div class="btn">
                        <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                    </div>
                    <permission permissionId="7">
                        <template #content>
                            <el-button v-if="slotProps.row.status == 1" type="danger"
                                :loading="freezeStatusId == slotProps.row.id" :disabled="freezeStatusId == slotProps.row.id"
                                size="small" @click="freeze(slotProps.row.id)">冻结</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </customTable>
        <userDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @close="detailClose"></userDetail>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { userList, userUpdate } from "@/api/user.js"
import userDetail from './detail.vue'
import { ElMessage, ElMessageBox } from 'element-plus';

const tableTitle = ref('用户管理')
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id'
    },
    {
        type: 'text',
        label: '真实姓名',
        prop: 'realname'
    },
    {
        type: 'text',
        label: '昵称',
        prop: 'nickname'
    },
    {
        type: 'select',
        label: '性别',
        prop: 'sex',
        select: [
            {
                label: "男",
                value: 1
            },
            {
                label: "女",
                value: 2
            },
            {
                label: "未填写",
                value: 0
            }
        ]
    },
    {
        type: 'phone',
        label: '手机号',
        prop: 'phone'
    },
    {
        type: 'idnumber',
        label: '身份证号',
        prop: 'idnumber',
    },
    {
        type: 'dateTime',
        label: '创建时间',
        prop: 'createtime'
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
                label: '冻结',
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
const tableData = ref([])
const tableLoad = ref(false)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const searchForm = reactive({
    keyword: ''
})
const searchFormRef = ref(null)
const customTableRef = ref(null)
const detailStatus = ref(false)
const detailData = ref(reactive({}))
const freezeStatusId = ref(null)

// 冻结
function freeze(id) {
    ElMessageBox.confirm('是否冻结该用户', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
    }).then(async () => {
        try {
            if (freezeStatusId.value) return
            freezeStatusId.value = id
            let res = await userUpdate({
                aid: userInfo.id,
                id: id,
                status: 2
            })
            if (res.code == 200) {
                ElMessage.success('冻结成功')
                getData()
            } else {
                ElMessage.success('冻结失败')
            }
        } catch (error) {
            console.error(error);
        } finally {
            freezeStatusId.value = null
        }
    }).catch(() => {
        ElMessage.info('取消冻结')
    })
}

// 详情
function detail(row) {
    detailData.value = reactive(row)
    detailStatus.value = true
}

// 详情弹窗关闭
function detailClose() {
    detailStatus.value = false
}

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

// 获取列表数据
async function getData() {
    tableLoad.value = true
    try {
        let res = await userList({
            aid: userInfo.id,
            ...searchForm,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size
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