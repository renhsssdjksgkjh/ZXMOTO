<template>
  <el-dialog title="详情" v-model="dialogStatus" width="60%" :close-on-click-modal="false" destroy-on-close
    @close="close">
    <el-form :model="dialogForm" label-width="auto">
      <el-row :gutter="10">
        <el-col :span="12">
          <el-form-item label="订单号">
            <el-input v-model="dialogForm.orderno" disabled />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="用户昵称">
            <el-input v-model="dialogForm.nickname" disabled />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="手机号">
            <el-input v-model="dialogForm.phone" disabled />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="门店名称">
            <el-input v-model="dialogForm.store_name" disabled />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="经销商">
            <el-input v-model="dialogForm.store_company" disabled />
          </el-form-item>
        </el-col>
        <el-col :span="12">
          <el-form-item label="下单时间">
            <el-input v-model="dialogForm.createtime" disabled />
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="凭证图片">
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
              <el-image v-for="img in dialogForm.treatyimgs" :key="img.id"
                :src="img.url ? (img.url.startsWith('http') ? img.url : baseUrl + img.url) : ''"
                style="width: 120px; height: 120px" fit="cover" />
            </div>
          </el-form-item>
        </el-col>
        <el-col :span="24">
          <el-form-item label="审核状态">
            <el-tag v-if="dialogForm.type === 2" type="info">待审核</el-tag>
            <el-tag v-else-if="dialogForm.type === 1" type="success">已通过</el-tag>
            <el-tag v-else-if="dialogForm.type === 0" type="danger">已驳回</el-tag>
          </el-form-item>
        </el-col>

      </el-row>
      <!--  -->
      <el-timeline style="max-width: 600px" v-if="isNull">
        <el-timeline-item v-for="(activity, index) in activities" :key="index" :timestamp="activity.timestamp"
          :color="activity.color">
          {{ activity.content }}
        </el-timeline-item>
      </el-timeline>
      <!--  -->
    </el-form>
    <template #footer>
      <el-button @click="close">关闭</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { ref, watch, defineProps, defineEmits } from 'vue'
import { getOrderverifyDetails } from '@/api/voucheraudit.js'


const props = defineProps({
  status: Boolean,
  detailData: Object,
  verifyId: Number
})

const emits = defineEmits(['close'])
const dialogStatus = ref(props.status)
const dialogForm = ref({ ...props.detailData })
const baseUrl = process.env.VUE_APP_BASE_URL || ''
const verifyId = ref(props.verifyId)
const activities = ref([])
const isNull = ref(true)
watch(() => props.status, (val) => {
  dialogStatus.value = val
})
watch(() => props.detailData, (val) => {
  dialogForm.value = { ...val }
})

watch(() => props.verifyId, (val) => {
  verifyId.value = val
})
async function getTime(){
   const res = ref()
  res.value = await getOrderverifyDetails({
  oid: dialogForm.value.id,
  id: verifyId.value
})

isNull.value = res.value.data?true:false
if (!isNull.value) return
activities.value = res.value.data.data.timeMsg.map(row => ({
  content: 
    row.type == 0 ? '已驳回' : 
    row.type == 1 ? '已通过' : "待审核"
    ,
  timestamp: row.createtime,
  color: 
    row.type == 0 ? '#ff0000' : 
    row.type == 1 ? '#00ff00' : "#0000ff"
    ,
}))

}
getTime()


function close() {
  emits('close')
}
</script>