<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            
            <template #tableFunctions="slotProps">
                <div class="search">
                    <permission permissionId="85">
                        <template #content>
                            <el-button style="margin-left: 10px;" type="primary" @click="add">添加</el-button>
                        </template>
                    </permission>
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <permission permissionId="86">
                        <template #content>
                            <el-button type="primary" size="small" @click="upcart(slotProps.row)">修改</el-button>
                        </template>
                    </permission>
                    <permission permissionId="87">
                        <template #content>
                            <el-button type="danger" size="small" @click="delcart(slotProps.row)">删除</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </customTable>
        <!-- <productAdd v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></productAdd>
        <productDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose"></productDetail> -->
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { getProductCateList, createCate, upCate, delCate} from '@/api/products.js'
import { ElMessage, ElMessageBox } from 'element-plus'

// import productDetail from './detail.vue'
// import productAdd from './add.vue'


const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '机车类型管理'
const tableColumn = ref([
    {
        type: 'text',
        label: 'id',
        prop: 'id',
    },
    {
        type: 'text',
        label: '机车类型',
        prop: 'catename',
    },
    
    {
        type: 'handel'
    }
])
const customTableRef = ref(null)
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
// const searchForm = reactive({
//     keyword: '',
//     type: 0
// })
const searchFormRef = ref(null)
const addStatus = ref(false)
const detailStatus = ref(false)
const detailData = ref(reactive({}))

// // 新增弹窗关闭
// function addClose() {
//     addStatus.value = false
// }

// // 详情关闭
// function detailClose() {
//     detailStatus.value = false
// }



// 重置
function reset() {
    getData()
}

// // 搜索
// function search() {
//     customTableRef.value.pagination.page = 1
//     customTableRef.value.pagination.size = 10
//     getData()
// }

// 获取列表数据
async function getData() {
    try {
        tableLoad.value = true
        let res = await getProductCateList({
            aid: userInfo.id,
            page: customTableRef.value.pagination.page,
            num: customTableRef.value.pagination.size,
            excel: 0
        })
        if (res.code == 200) {
            tableData.value = res.data
            customTableRef.value.pagination.total = res.data.count
        }
    } catch (error) {
        console.error(error);
    } finally {
        tableLoad.value = false
    }
}

// 新增
function add() {
    ElMessageBox.prompt('输入新增机车类型', '添加', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    inputPattern:
      /^(?!\s*$).+/,
    inputErrorMessage: '输入不能为空或输入错误',
  })
    .then(({ value }) => {
      console.log('新增数据:', { aid: userInfo.id, cateName: value, sort: 1 })
      createCate({
        aid: userInfo.id,
        cateName: value,
        sort: 1
      })
      .then((res) => {
        console.log('新增成功:', res)
        ElMessage({
          type: 'success',
          message: '添加成功',
        })
        reset()
      })
      .catch((error) => {
        console.error('新增失败:', error)
        ElMessage({
          type: 'error',
          message: error || '添加失败，请稍后重试',
        })
      })
    })
    .catch(() => {
      ElMessage({
        type: 'info',
        message: '取消',
      })
    })
}

// 修改
function upcart(row) {
   ElMessageBox.prompt('修改机车类型', '修改', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    inputPattern:
      /^(?!\s*$).+/,
    inputErrorMessage: '输入不能为空或输入错误',
  })
    .then(({ value }) => {
      console.log('修改数据:', { id: row.id, aid: userInfo.id, cateName: value, sort: 1 })
      upCate({
        id: row.id,
        aid: userInfo.id,
        cateName: value,
        sort: 1
      })
      .then((res) => {
        console.log('修改成功:', res)
        ElMessage({
          type: 'success',
          message: '修改成功',
        })
        reset()
      })
      .catch((error) => {
        console.error('修改失败:', error)
        ElMessage({
          type: 'error',
          message: error || '修改失败，请稍后重试',
        })
      })
    })
    .catch(() => {
      ElMessage({
        type: 'info',
        message: '取消',
      })
    })
}

// 删除
function delcart(row) {
  ElMessageBox.confirm('确定要删除这个机车类型吗？', '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning',
  })
    .then(() => {
      console.log('删除数据:', { id: row.id, aid: userInfo.id })
      delCate({
        id: row.id,
        aid: userInfo.id
      })
      .then((res) => {
        console.log('删除成功:', res)
        ElMessage({
          type: 'success',
          message: '删除成功',
        })
        reset()
      })
      .catch((error) => {
        console.error('删除失败:', error)
        ElMessage({
          type: 'error',
          message: error || '删除失败，请稍后重试',
        })
      })
    })
    .catch(() => {
      ElMessage({
        type: 'info',
        message: '取消删除',
      })
    })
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