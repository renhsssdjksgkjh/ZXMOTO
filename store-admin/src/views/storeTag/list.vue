<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            <template v-slot:upperFunctions="slotProps">
                <permission permissionId="53">
                    <template #content>
                        <el-button type="primary" @click="add">新增</el-button>
                    </template>
                </permission>
                <permission style="margin-left: 10px;" permissionId="52">
                    <template #content>
                        <el-button type="danger" @click="moreDel(slotProps.selectionId)">批量删除</el-button>
                    </template>
                </permission>
            </template>
            <template v-slot:handel="slotProps">
                <div class="handel">
                    <div class="btn">
                        <el-button type="danger" size="small" @click="del(slotProps.row.id)">删除</el-button>
                    </div>
                </div>
            </template>
        </customTable>
        <addTag v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></addTag>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { storeTagList, storeTagDel } from "@/api/store.js"
import addTag from './add.vue'

const tableData = ref([])
const tableColumn = ref([
    {
        type: "selection"
    },
    {
        type: 'text',
        label: "id",
        prop: "id"
    },
    {
        type: 'text',
        label: "标签名称",
        prop: "tag"
    },
    {
        type: 'select',
        label: "状态",
        prop: "status",
        select: [
            {
                value: 1,
                label: "正常"
            },
            {
                value: 0,
                label: "删除"
            },
        ]
    },
    {
        type: 'handel'
    }
])
const tableTitle = ref('门店标签管理')
const tableLoad = ref(false)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const customTableRef = ref(null)
const delStatus = ref('')
const addStatus = ref(false)

// 新增弹窗关闭
function addClose() {
    addStatus.value = false
}

// 批量删除
function moreDel(selectionId) {
    if (!selectionId.length) return ElMessage.warning('请选择要删除的数据')
    ElMessageBox.confirm('是否要删除选中数据？', '提示', {
        confirmButtonText: "确定",
        cancelButtonText: "取消",
        type: 'warning'
    }).then(async () => {
        for (let i = 0; i < selectionId.length; i++) {
            try {
                let res = await storeTagDel({
                    aid: userInfo.id,
                    tid: selectionId[i],
                })
                if (res.code == 200) {
                    ElMessage.success(`id为${selectionId[i]}的数据删除成功`)
                } else {
                    ElMessage.error(`id为${selectionId[i]}的数据删除失败`)
                }
            } catch (error) {
                console.error(error);
            }
        }
        getData()
    }).catch(() => { })
}

// 删除
function del(selectionId) {
    ElMessageBox.confirm('是否删除该数据？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
    }).then(async () => {
        try {
            delStatus.value = selectionId
            let res = await storeTagDel({
                aid: userInfo.id,
                tid: selectionId,
            })
            if (res.code == 200) {
                ElMessage.success('删除成功')
                getData()
            } else {
                ElMessage.error('删除失败')
            }
        } catch (error) {
            console.error(error);
        }
    }).catch(() => { })
}

// 新增
function add() {
    addStatus.value = true
}

// 获取表格数据
async function getData() {
    try {
        tableLoad.value = true
        let res = await storeTagList({
            aid: userInfo.id
        })
        if (res.code == 200) {
            tableData.value = res.data
            customTableRef.value.pagination.total = res.data.length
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