<template>
    <div class="page">
        <customTable ref="customTableRef" :tableTitle="tableTitle" :tableLoad="tableLoad" :tableData="tableData"
            :tableColumn="tableColumn" @refresh="getData">
            <template #tableFunctions="slotProps">
                <div class="tableFunctions">
                    <permission permissionId="58">
                        <template #content>
                            <el-button type="primary" @click="add">新增</el-button>
                        </template>
                    </permission>
                    <permission style="margin-left: 10px;" permissionId="59">
                        <template #content>
                            <el-button :loading="moreDelStatus" :disabled="moreDelStatus" type="danger"
                                @click="moreDel(slotProps.selectionId)">批量删除</el-button>
                        </template>
                    </permission>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <div class="btn">
                        <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                    </div>
                    <permission permissionId="59">
                        <template #content>
                            <el-button :loading="delStatus == slotProps.row.id" :disabled="delStatus == slotProps.row.id"
                                type="danger" size="small" @click="del(slotProps.row.id)">删除</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </customTable>
        <addDialog v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></addDialog>
        <detailDialog v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose"></detailDialog>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus';
import { sufacePlotData, sufacePlotUpadte } from "@/api/backstage.js"
import addDialog from './add.vue'
import detailDialog from './detail.vue'

const tableTitle = ref('首页封面图管理')
const tableColumn = ref([
    {
        type: "selection"
    },
    {
        type: "text",
        label: 'id',
        prop: "id",
    },
    {
        type: "img",
        label: '主图',
        prop: "headimgurl",
    },
    {
        type: "select",
        label: "跳转类型",
        prop: 'type',
        select: [
            {
                label: '商品',
                value: 1
            },
            {
                label: '外链',
                value: 2
            },
            {
                label: '不跳转',
                value: 0
            },
        ]
    },
    {
        type: 'dateTime',
        label: "创建时间",
        prop: "createtime"
    },
    {
        type: "text",
        label: "排序",
        prop: "sort"
    },
    {
        type: "select",
        label: '状态',
        prop: "status",
        select: [
            {
                label: '正常',
                value: 1
            },
            {
                label: '删除',
                value: 0
            },
        ]
    },
    {
        type: "handel"
    }
])
const tableData = ref([])
const tableLoad = ref(false)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const customTableRef = ref(null)
const addStatus = ref(false)
const detailData = ref(reactive({}))
const detailStatus = ref(false)
const moreDelStatus = ref(false)
const delStatus = ref('')

// 获取表格数据
async function getData() {
    tableLoad.value = true
    try {
        let res = await sufacePlotData({
            aid: userInfo.id,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
        })
        if (res.code == 200) {
            customTableRef.value.pagination.total = res.data.count
            tableData.value = res.data.data.map(item => ({
                ...item,
                headimgurl: item.headimgurl ? process.env.VUE_APP_BASE_URL + item.headimgurl : ""
            }))
        }
    } catch (error) {
        ElMessage.error(error)
    } finally {
        tableLoad.value = false
    }

}

// 新增
function add() {
    addStatus.value = true
}

// 新增弹窗关闭
function addClose(value) {
    addStatus.value = value
}

// 批量删除
function moreDel(selectionId) {
    if (!selectionId.length) return ElMessage.warning('请选择要删除的数据')
    ElMessageBox.confirm('是否删除选中数据？', '提示', {
        confirmButtonText: "确定",
        cancelButtonText: "取消",
        type: 'warning'
    }).then(async () => {
        moreDelStatus.value = true
        for (let i = 0; i < selectionId.length; i++) {
            try {
                let res = await sufacePlotUpadte({
                    aid: userInfo.id,
                    lid: selectionId[i],
                    status: 0
                })
                if (res.code == 200) {
                    ElMessage.error(`id为${electionId[i]}的数据删除成功`)
                } else {
                    ElMessage.error(`id为${electionId[i]}的数据删除失败`)
                }
            } catch (error) {
                console.error(error);
            }
        }
        moreDelStatus.value = false
        getData()
    }).catch(() => { })
}

// 详情
function detail(row) {
    detailData.value = reactive(row)
    detailStatus.value = true
}

// 详情弹窗关闭
function detailClose(value) {
    detailStatus.value = value
}

// 删除
function del(selectionId) {
    ElMessageBox.confirm('是否删除该数据？', '提示', {
        confirmButtonText: "确定",
        cancelButtonText: "取消",
        type: 'warning'
    }).then(async () => {
        try {
            delStatus.value = selectionId
            let res = await sufacePlotUpadte({
                aid: userInfo.id,
                lid: selectionId,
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

// 挂载完成后
onMounted(() => {
    if (customTableRef.value) {
        getData()
    }
})
</script>


<style lang="less" scoped>
.page {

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