<template>
    <div class="page">
        <customTable ref="customTableRef" :tableData="tableData" @refresh="getData" :tableColumn="tableColumn"
            :tableTitle="tableTitle" :tableLoad="tableLoad">
            <template #searchForm="slotProps">
                <el-form :model="searchForm" ref="searchFormRef" label-width="auto">
                    <el-row :gutter="10">
                        <el-col :span="6">
                            <el-form-item label="内容:" prop="keyword">
                                <el-input v-model="searchForm.keyword" placeholder="订单id"></el-input>
                            </el-form-item>
                        </el-col>
                        <el-col :span="6">
                            <el-form-item label="状态:" prop="status">
                                <el-select v-model="statusSelect" placeholder="状态">
                                    <el-option label="已驳回" :value="0"></el-option>
                                    <el-option label="已通过" :value="1"></el-option>
                                    <el-option label="待审核" :value="2"></el-option>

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
                    <permission style="margin-left: 10px;" permissionId="48" v-if="false">
                        <template #content>
                            <el-button type="primary" @click="add">上传凭证</el-button>
                        </template>
                    </permission>
                    <!-- <permission style="margin-left: 10px;" permissionId="48">
                        <template #content>
                            <el-button :loading="excelStatus" :disabled="excelStatus" type="success"
                                @click="excel">导出</el-button>
                        </template>
                    </permission> -->
                </div>
            </template>
            <template #handel="slotProps">
                <div class="handel">
                    <permission permissionId="49">
                        <template #content>
                            <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
                        </template>
                    </permission>
                    <permission permissionId="49">
                        <template #content>
                            <el-button type="success" size="small" @click="reUpload(slotProps.row)" v-if="slotProps.row.type==0">重新上传</el-button>
                        </template>
                    </permission>
                    <!-- <permission permissionId="49">
                        <template #content>
                            <el-button v-if="slotProps.row.status != 0 && slotProps.row.status != 2"
                                :loading="stopStatus == slotProps.row.id" :disabled="stopStatus == slotProps.row.id"
                                type="danger" size="small" @click="stop(slotProps.row.id)">通过</el-button>
                        </template>
                    </permission>
                    <permission permissionId="49">
                        <template #content>
                            <el-button v-if="slotProps.row.status != 0" :loading="delStatus == slotProps.row.id"
                                :disabled="delStatus == slotProps.row.id" type="danger" size="small"
                                @click="del(slotProps.row.id)">驳回</el-button>
                        </template>
                    </permission> -->
                </div>
            </template>
        </customTable>
        <!-- <storeAdd v-if="addStatus" :status="addStatus" @refresh="getData" @close="addClose"></storeAdd> -->
        <voucherDetail v-if="detailStatus" :status="detailStatus" :detailData="detailData" @refresh="getData"
            @close="detailClose" @submit="resetData"></voucherDetail>
    </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import storeDetail from './detail.vue'

import { getAuditOrderverify, getOrderverifyDetails, getReturnOrderverify,getOkOrderverify} from '@/api/voucheraudit'
import voucherDetail from './voucherDetail.vue'


const tableLoad = ref(false)
const tableData = ref([])
const tableTitle = '上传凭证'
const tableColumn = ref([
    {
        type: 'text',
        label: '订单id',
        prop: 'orderMsg[0].id',
    },
    {
        type: 'text',
        label: '订单号',
        prop: 'orderMsg[0].orderno',
    },
    {
        type: 'text',
        label: '门店名称',
        prop: 'orderMsg[0].store_name',
    },
    {
        type: 'text',
        label: "经销商",
        prop: "orderMsg[0].store_company",
    },
    {
        type: 'text',
        label: "下单时间",
        prop: "orderMsg[0].createtime",
    },
    {
        type: 'text',
        label: "金额",
        prop: "orderMsg[0].money",
    },
    {
        type: 'select',
        label: '类型',
        prop: 'type',
        select: [
            {
                label: '已驳回',
                value: 0
            },
            {
                label: '已通过',
                value: 1
            },
            {
                label: '待审核',
                value: 2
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
const statusSelect = ref(2)

// 导出
// async function excel() {

//     ElMessage("暂未开发")
// }

// 新增弹窗关闭
function addClose() {
    addStatus.value = false
}


// 详情关闭
function detailClose() {
    detailStatus.value = false
}
//已驳回重新提交，更新数据
function resetData(){
    detailClose()
    getData()
}


// 详情
function detail(row) {

const loadDetailData = async () => {
  try {
    const res = await getOrderverifyDetails({
      id: row.id,
      oid: row.orderMsg[0].id
    });

      detailData.value = {
        ...res.data.data,  // 先展开接口返回数据
        reUpload: false    // 再覆盖特定字段
      };
    

    // console.log('加载完成:', detailData.value || detailData);
    detailStatus.value = true;
    
  } catch (error) {
    // console.error('加载详情失败:', error);
    ElMessage.error('获取详情数据失败');
    detailStatus.value = false;
  }
};

// 调用函数
loadDetailData();


}
//重新上传
function reUpload(row) {
const loadDetailData = async () => {
  try {
    const res = await getOrderverifyDetails({
      id: row.id,
      oid: row.orderMsg[0].id
    });

      detailData.value = {
        ...res.data.data,  // 先展开接口返回数据
        reUpload: true    // 再覆盖特定字段
      };
    // console.log('加载完成:', detailData.value || detailData);
    detailStatus.value = true;
    
  } catch (error) {
    console.error('加载详情失败:', error);
    ElMessage.error('获取详情数据失败');
    detailStatus.value = false;
  }
};

// 调用函数
loadDetailData();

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

        let res = ref()
        // console.log(statusSelect.value)
        if(statusSelect.value==2){
            res = await getAuditOrderverify({
                sid: userInfo.storeids,
                oid: searchForm.keyword,
                ...searchForm,
                page: customTableRef.value.pagination.page,
                num: customTableRef.value.pagination.size,
                excel: 0
            })

            if (res.code == 200) {
                tableData.value = res.data.data

                customTableRef.value.pagination.total = res.data.count
            }
        }else if(statusSelect.value==0){
            res = await getReturnOrderverify({
                sid: userInfo.storeids,
                oid: searchForm.keyword,
                ...searchForm,
                page: customTableRef.value.pagination.page,
                num: customTableRef.value.pagination.size,
                excel: 0
            })
            if (res.code == 200) {
                tableData.value = res.data.data

                customTableRef.value.pagination.total = res.data.count
            }
        }else if(statusSelect.value==1){
            res = await getOkOrderverify({
                sid: userInfo.storeids,
                oid: searchForm.keyword,
                ...searchForm,
                page: customTableRef.value.pagination.page,
                num: customTableRef.value.pagination.size,
                excel: 0
            })
            if (res.code == 200) {
                tableData.value = res.data.data

                customTableRef.value.pagination.total = res.data.count
            }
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