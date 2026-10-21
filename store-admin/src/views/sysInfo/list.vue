<template>
    <div class="page">
        <customTable ref="customTableRef" :tableTitle="tableTitle" :tableLoad="tableLoad" :tableData="tableData"
            :tableColumn="tableColumn" @refresh="getData">
            <template #handel="slotProps">
                <div class="handel">
                    <div class="btn">
                        <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                    </div>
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
import { ElMessage } from 'element-plus';
import { sysInfoList } from "@/api/backstage"
import addDialog from './add.vue'
import detailDialog from './detail.vue'


const tableTitle = ref('系统默认信息管理')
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
        type: "text",
        label: '属性值',
        prop: "field",
    },
    {
        type: 'text',
        label: "描述信息",
        prop: "desc"
    },
    {
        type: 'select',
        label: "是否是系统字段",
        prop: "sysfield",
        select: [
            {
                label: '是',
                value: 1
            },
            {
                label: '否',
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
const detailStatus = ref(false)
const detailData = ref(reactive({}))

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

// 详情弹窗关闭
function detailClose() {
    detailStatus.value = false
}

// 获取列表数据
async function getData() {
    tableLoad.value = true
    try {
        let res = await sysInfoList({
            aid: userInfo.id,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
        })
        if (res.code == 200) {
            tableData.value = res.data.data
            customTableRef.value.pagination.total = res.data.count
        }
    } catch (error) {
        ElMessage.error(error)
    } finally {
        tableLoad.value = false
    }
}

// 挂载完成后
onMounted(() => {
    if (customTableRef.value) {
        getData()
    }
})
</script>