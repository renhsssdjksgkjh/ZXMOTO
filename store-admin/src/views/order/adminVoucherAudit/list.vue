<template>
  <div class="page">
    <customTable ref="customTableRef" :tableData="filteredData" :tableColumn="tableColumn"
      :tableTitle="tableTitle" :tableLoad="tableLoad" @sortChange="sortChange">
      <template #searchForm="slotProps">
        <el-form :model="searchForm" ref="searchFormRef" label-width="auto">
          <el-row :gutter="10">
            <el-col :span="6">
              <el-form-item label="门店" prop="sid">
                <el-input v-model="searchForm.sid" placeholder="请输入门店ID" clearable />
              </el-form-item>
            </el-col>
            <el-col :span="6">
              <el-form-item label="订单号" prop="orderno">
                <el-input v-model="searchForm.orderno" placeholder="请输入订单号" clearable />
              </el-form-item>
            </el-col>
            <el-col :span="6">
              <el-form-item label="审核状态" prop="type">
                <el-select v-model="searchForm.type" placeholder="请选择状态" clearable>
                  <el-option label="待审核" :value="2" />
                  <el-option label="已通过" :value="1" />
                  <el-option label="已驳回" :value="0" />
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="6" style="display: flex; align-items: center; justify-content: flex-end;">
              <el-button type="primary" @click="handleSearch">搜索</el-button>
              <el-button @click="reset">重置</el-button>
              <!-- <el-button type="success" :loading="exportLoading" :disabled="exportLoading" @click="handleExport" style="margin-left: 10px;">导出</el-button> -->
            </el-col>
          </el-row>
        </el-form>
      </template>
      <template #handel="slotProps">
        <div class="handel">
          <div class="btn">
            <el-button type="primary" size="small" @click="detail(slotProps.row)">详情</el-button>
          </div>
          <div class="btn" v-if="slotProps.row.type === 2">
            <el-button type="success" size="small" @click="approve(slotProps.row)">通过</el-button>
          </div>
          <div class="btn" v-if="slotProps.row.type === 2">
            <el-button type="danger" size="small" @click="reject(slotProps.row)">驳回</el-button>
          </div>
        </div>
      </template>
    </customTable>
    <orderDetail v-if="detailStatus" :status="detailStatus" :verifyId="verifyId":detailData="detailData" @close="detailClose" />
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from "vue";
import { ElMessage, ElMessageBox } from "element-plus";
import orderDetail from "./detail.vue";
// import { storeList } from "@/api/store.js";
import { traverseOrderverify, rejectOrderverify, getAuditOrderverify, getOkOrderverify, getReturnOrderverify } from "@/api/voucheraudit.js";
import { watch } from "vue";

const tableLoad = ref(false);
const tableData = ref([]);
const tableTitle = '凭证审核';
const tableColumn = ref([
  { type: "text", label: "订单号", prop: "orderno" },
  { type: "text", label: "门店名称", prop: "store_name" },
  { type: "text", label: "经销商", prop: "store_company" },
  { type: "text", label: "下单时间", prop: "createtime" },
  { type: "text", label: "金额", prop: "paymoney" },
  { type: "text", label: "用户昵称", prop: "nickname" },
  { type: "text", label: "手机号", prop: "phone" },
  {
    type: "select",
    label: "凭证状态",
    prop: "type",
    select: [
      { label: "已通过", value: 1 },
      { label: "已驳回", value: 0 },
      { label: "待审核", value: 2 },
    ],
  },
  { type: "handel", width: 240 },
]);
const searchForm = reactive({
  orderno: "",
  sid: "",
  type: 2, // 默认待审核
});
const searchFormRef = ref(null);
const stores = ref([]);
const detailStatus = ref(false);
const detailData = ref({});
const exportLoading = ref(false);
const customTableRef = ref(null);
const verifyId = ref()
// 监听审核状态切换，重新拉取对应接口数据
watch(() => searchForm.type, () => {
  getData();
});

// // 获取门店列表
// async function getStores() {
//   try {
//     const res = await storeList({});
//     if (res.code === 200) {
//       stores.value = res.data.data || [];
//     }
//   } catch (e) {
//     stores.value = [];
//   }
// }

// 获取全部数据（后端不分页，一次拉取全部）
async function getData() {
  tableLoad.value = true;
  try {
    const params = {
      aid: JSON.parse(sessionStorage.getItem("userInfo")).id,
    };
    // 根据type选择接口
    let apiFunc;
    if (searchForm.type === 2) {
      apiFunc = getAuditOrderverify;
    } else if (searchForm.type === 1) {
      apiFunc = getOkOrderverify;
    } else if (searchForm.type === 0) {
      apiFunc = getReturnOrderverify;
    } else {
      apiFunc = getAuditOrderverify;
    }
    const res = await apiFunc(params);
    if (res.code === 200) {
      const rawList = res.data.data || [];
      // 兼容orderMsg字段缺失或为空
      tableData.value = rawList.map(item => {
        if (item.orderMsg && Array.isArray(item.orderMsg) && item.orderMsg[0]) {
          return { ...item, ...item.orderMsg[0] };
        }
        return { ...item };
      });
    } else {
      tableData.value = [];
    }
  } catch (e) {
    tableData.value = [];
  } finally {
    tableLoad.value = false;
    // 拉取数据后重置到第1页
    if (customTableRef.value) {
      customTableRef.value.pagination.page = 1;
    }
  }
}

// 前端筛选：根据订单号、门店ID
const searchedData = computed(() => {
  return tableData.value.filter(row => {
    const matchOrder = !searchForm.orderno || (row.orderno && row.orderno.includes(searchForm.orderno));
    const matchStore = !searchForm.sid || String(row.storeid) === String(searchForm.sid);
    return matchOrder && matchStore;
  });
});

// 前端分页：对筛选后的数据进行分页切片
const filteredData = computed(() => {
  const page = customTableRef.value ? customTableRef.value.pagination.page : 1;
  const size = customTableRef.value ? customTableRef.value.pagination.size : 10;
  // 更新总条数
  if (customTableRef.value) {
    customTableRef.value.pagination.total = searchedData.value.length;
  }
  const start = (page - 1) * size;
  return searchedData.value.slice(start, start + size);
});

// 搜索：订单号和门店为前端筛选，切换状态需重新拉取
function handleSearch() {
  if (customTableRef.value) {
    customTableRef.value.pagination.page = 1;
  }
}

function reset() {
  searchForm.orderno = "";
  searchForm.sid = "";
  searchForm.type = 2;
  getData();
}

function sortChange(data) {
  if (data.order == "descending") {
    searchForm.sortfield = data.prop + " desc";
  } else {
    searchForm.sortfield = data.prop;
  }
  getData();
}

function detail(row) {
  // 平铺orderMsg[0]到外层
  let detail = { ...row, ...(row.orderMsg && row.orderMsg[0] ? row.orderMsg[0] : {}) };
  // treatyimgs图片url补全
  if (detail.treatyimgs && Array.isArray(detail.treatyimgs)) {
    detail.treatyimgs = detail.treatyimgs.map(img => ({
      ...img,
      url: img.url && !img.url.startsWith('http') ? (process.env.VUE_APP_BASE_URL || '') + img.url : img.url
    }));
  }
  verifyId.value = row.id;
  detailData.value = detail;
  detailStatus.value = true;
}
function detailClose() {
  detailStatus.value = false;
  getData(); // 关闭后刷新列表
}
function approve(row) {
  const params = {
    oid: row.id, // 订单审核主键id
    aid: JSON.parse(sessionStorage.getItem("userInfo")).id,
  };
  traverseOrderverify(params).then(res => {
    if (res.code === 200) {
      ElMessage.success("已通过");
      getData();
    } else {
      ElMessage.error(res.msg || "操作失败");
    }
  }).catch(() => {
    ElMessage.error("操作失败");
  });
}

function reject(row) {
  // 弹窗输入驳回原因
  ElMessageBox.prompt('请输入驳回原因', '驳回操作', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    inputPattern: /.+/,
    inputErrorMessage: '驳回原因不能为空'
  }).then(({ value }) => {
    const params = {
      oid: row.id,
      aid: JSON.parse(sessionStorage.getItem("userInfo")).id,
      reason: value
    };
    rejectOrderverify(params).then(res => {
      if (res.code === 200) {
        ElMessage.success("已驳回");
        getData();
      } else {
        ElMessage.error(res.msg || "操作失败");
      }
    }).catch(() => {
      ElMessage.error("操作失败");
    });
  }).catch(() => {
    // 用户取消
  });
}

onMounted(() => {
  getData();
});
</script>

<style lang="less" scoped>
.page {
  .search {
    display: flex;
    justify-content: flex-end;
  }
  .handel {
    .btn {
      margin: 5px;
    }
  }
}
</style>
