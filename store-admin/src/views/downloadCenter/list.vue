<template>
    <div>
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            <template #handel="slotProps">
                <div class="handel">
                    <div class="btn" v-if="slotProps.row.status == 3">
                        <el-button type="primary" size="small" @click="excel(slotProps.row.url)">导出</el-button>
                    </div>
                </div>
            </template>
        </customTable>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { taskList } from '@/api/backstage.js'

const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '下载中心'
const tableColumn = ref([
    {
        type: 'text',
        prop: "id",
        label: 'id'
    },
    {
        type: 'text',
        prop: "name",
        label: '名称'
    },
    {
        type: 'select',
        prop: "status",
        label: '状态',
        select: [
            {
                label: "等待执行",
                value: 1
            },
            {
                label: "正在执行",
                value: 2
            },
            {
                label: "执行完成终止",
                value: 3
            },
            {
                label: "任务非正常终止",
                value: 4
            },
        ]
    },
    {
        type: 'text',
        prop: "desc",
        label: '描述'
    },
    {
        type: 'dateTime',
        prop: "createtime",
        label: '创建时间'
    },
    {
        type: 'dateTime',
        prop: "updatetime",
        label: '更新时间'
    },
    {
        type: 'dateTime',
        prop: "dealtime",
        label: '处理时间'
    },
    {
        type: 'dateTime',
        prop: "finishtime",
        label: '完成时间'
    },
    {
        type: 'text',
        prop: "aid",
        label: '管理员id'
    },
    {
        type: "handel"
    }

])
const customTableRef = ref(null)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))


// 导出
function excel(url) {
    window.open(url, '_self')
}

// 获取数据
async function getData() {
    try {
        tableLoad.value = true
        let res = await taskList({
            aid: userInfo.id,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size
        })
        if (res.code == 200) {
            console.log(res.data);
            customTableRef.value.pagination.total = res.data.count
            tableData.value = res.data.data
        }
    } catch (error) {
        console.error(error);
    } finally {
        tableLoad.value = false
    }
}

onMounted(() => {
    if (customTableRef.value) {
        getData()
    }
})


</script>