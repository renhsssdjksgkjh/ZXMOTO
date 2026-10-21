<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            <template v-slot:upperFunctions="slotProps">

            </template>
            <template v-slot:handel="slotProps">
                <div class="handel">

                </div>
            </template>
        </customTable>
        <!-- <addTag v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></addTag> -->
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
// import { storeTagList, storeTagDel, storeTagAdd } from "@/api/store.js"
// import addTag from './add.vue'

const tableData = ref([])
const tableColumn = ref([
    // {
    //     type: "selection"
    // },
    // {
    //     type: 'text',
    //     label: "id",
    //     prop: "id"
    // },
    // {
    //     type: 'text',
    //     label: "标签名称",
    //     prop: "tag"
    // },
    // {
    //     type: 'select',
    //     label: "状态",
    //     prop: "status",
    //     select: [
    //         {
    //             value: 1,
    //             label: "正常"
    //         },
    //         {
    //             value: 0,
    //             label: "删除"
    //         },
    //     ]
    // },
    // {
    //     type: 'handel'
    // }
])
const tableTitle = ref('历史提交管理')
const tableLoad = ref(false)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const customTableRef = ref(null)

// 获取表格数据
async function getData() {
    try {
        tableLoad.value = true
        // let res = await storeTagList({
        //     aid: userInfo.id
        // })
        // if (res.code == 200) {
        //     tableData.value = res.data
        //     customTableRef.value.pagination.total = res.data.length
        // }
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