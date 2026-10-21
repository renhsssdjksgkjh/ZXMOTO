<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            <template #tableFunctions="slotProps">
                <div class="functions">
                    <permission permissionId="3">
                        <template #content>
                            <el-button type="primary" @click="add">创建角色</el-button>
                        </template>
                    </permission>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <div class="btn">
                        <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                    </div>
                    <permission permissionId="4">
                        <template #content>
                            <el-button type="danger" size="small" @click="del(slotProps.row.id)">删除</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </customTable>
        <roleAdd v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></roleAdd>
        <roleDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose"></roleDetail>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { rolesList, updateRole } from '@/api/admin'
import roleDetail from './detail.vue'
import roleAdd from './add.vue'

const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '角色管理'
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id'
    },
    {
        type: 'text',
        label: '角色名称',
        prop: "role"
    },
    {
        type: "select",
        label: '是否是系统角色',
        prop: "issystem",
        select: [
            {
                label: "是",
                value: 1
            },
            {
                label: "否",
                value: 0
            },
        ]
    },
    {
        type: "select",
        label: '状态',
        prop: "status",
        select: [
            {
                label: "启用",
                value: 1
            },
            {
                label: "删除",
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
const addStatus = ref(false)
const detailStatus = ref(false)
const detailData = ref(reactive({}))
const delStatus = ref('')

// 详情
function detail(row) {
    detailData.value = reactive(row)
    detailStatus.value = true
}

// 详情弹窗关闭
function detailClose() {
    detailStatus.value = false
}

// 删除
function del(selectionId) {
    ElMessageBox.confirm('是否删除该角色？', '提示', {
        confirmButtonText: "确定",
        cancelButtonText: "取消",
        type: 'warning'
    }).then(async () => {
        try {
            delStatus.value = selectionId
            let res = await updateRole({
                aid: userInfo.id,
                rid: selectionId,
                status: 0
            })
            if (res.code == 200) {
                ElMessage.success(`删除成功`)
                getData()
            } else {
                ElMessage.error(`删除失败`)
            }
        } catch (error) {
            console.error(error);
            ElMessage.error('删除失败')
        } finally {
            delStatus.value = ''
        }
    }).catch(() => { })
}

// 新建角色
function add() {
    addStatus.value = true
}

// 新建角色弹窗关闭
function addClose() {
    addStatus.value = false
}

// 获取列表数据
async function getData() {
    try {
        tableLoad.value = true
        let res = await rolesList({
            aid: userInfo.id,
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

    .functions {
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