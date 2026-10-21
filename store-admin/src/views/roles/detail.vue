<template>
  <div>
    <el-dialog title="详情" v-model="dialogStatus" width="90%" :close-on-click-modal="false" destroy-on-close
      @close="close">
      <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
        <el-row :gutter="10">
          <el-col :span="12">
            <el-form-item label="id:" prop="id">
              <el-input v-model="dialogForm.id" disabled></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="是否是系统角色:" prop="issysteem">
              <el-select v-model="dialogForm.issystem" disabled>
                <el-option label="是" :value="1"></el-option>
                <el-option label="否" :value="0"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="角色名称:" prop="role">
              <el-input v-model="dialogForm.role" placeholder="请输入角色名称"></el-input>
            </el-form-item>
          </el-col>

          <!-- ====================== 权限：层级分组展示 ====================== -->
          <template v-if="dialogForm.powerlist.includes('*')">
            <el-col :span="24">
              <el-form-item label="权限:">
                <el-input value="所有权限" disabled></el-input>
              </el-form-item>
            </el-col>
          </template>

          <template v-else>
            <!-- 分组循环 -->
            <el-col :span="24" v-for="group in powerGroups" :key="group.cateid" class="power-group">
              <div class="group-title">{{ group.catedesc }}</div>

              <!-- 组内权限 -->
              <el-row :gutter="20">
                <el-col :span="12" v-for="item in group.data" :key="item.id">
                  <el-form-item :label="item.powerdesc + ':'">
                    <el-switch v-model="powersObj[item.power]" @change="powerChange" />
                  </el-form-item>
                </el-col>
              </el-row>
            </el-col>
          </template>

        </el-row>
      </el-form>

      <template #footer>
        <div>
          <permission permissionId="4">
            <template #content>
              <el-button v-if="!dialogForm.issystem" type="primary" size="small" :loading="submitStatus"
                :disabled="submitStatus" @click="submit">提交</el-button>
            </template>
          </permission>
        </div>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance } from 'vue';
import { ElMessage } from 'element-plus';
import { powersList, updateRole } from '@/api/admin.js'

const props = defineProps({
  status: {
    type: Boolean,
    default: false
  },
  detailData: {
    type: Object,
    default: {}
  }
});

const dialogStatus = ref(props.status);
const initForm = reactive({
  ...JSON.parse(JSON.stringify(props.detailData)),
  powerlist: JSON.parse(JSON.stringify(props.detailData))?.powerlist || ''
})
const dialogForm = reactive({
  ...JSON.parse(JSON.stringify(props.detailData)),
  powerlist: JSON.parse(JSON.stringify(props.detailData))?.powerlist || ''
})

const dialogFormRef = ref(null)
const rules = reactive({})
const emits = defineEmits(['close', 'refresh']);
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))

// 分组数据（接口直接返回）
const powerGroups = ref([])
// 所有权限打平后的数组（用于初始化、提交）
const allPowerList = ref([])

const powersObj = reactive({})
const submitStatus = ref(false)
const lodash = getCurrentInstance().appContext.config.globalProperties.$lodash

// 获取权限列表（分组接口）
async function getPowerList() {
  try {
    let res = await powersList({
      aid: userInfo.id,
      showtype: 1
    })
    if (res.code == 200) {
      // 赋值分组
      powerGroups.value = res.data
      // 把所有权限打平成一维数组
      allPowerList.value = []
      res.data.forEach(group => {
        allPowerList.value.push(...group.data)
      })
      // 初始化权限开关
      getInitPower()
    }
  } catch (error) {
    console.error(error);
  }
}
getPowerList()

// 获得初始已有权限
function getInitPower() {
  // 清空
  Object.keys(powersObj).forEach(k => delete powersObj[k])

  let powerIds = dialogForm.powerlist.split(',') || []
  powerIds = powerIds.filter(Boolean)

  powerIds.forEach(id => {
    const power = allPowerList.value.find(item => item.id == Number(id))
    if (power) {
      powersObj[power.power] = true
    }
  })
}

// 权限改变
function powerChange() {
  const selectedIds = allPowerList.value
    .filter(item => powersObj[item.power])
    .map(item => item.id)
  dialogForm.powerlist = selectedIds.join(',')
}

// 提交
async function submit() {
  if (!lodash.isEqual(dialogForm, initForm)) {
    if (!dialogFormRef.value) return
    await dialogFormRef.value.validate(async (valid) => {
      if (valid) {
        let submitData = {
          aid: userInfo.id,
          rid: dialogForm.id
        };
        for (const [key, value] of Object.entries(dialogForm)) {
          if (!lodash.isEqual(value, initForm?.[key] ?? null)) {
            submitData[key] = value;
          }
        }
        try {
          submitStatus.value = true
          let res = await updateRole(submitData)
          if (res.code == 200) {
            ElMessage.success('提交成功')
            dialogStatus.value = false
            emits('refresh')
          } else {
            ElMessage.error('提交失败')
          }
        } catch (error) {
          ElMessage.error('提交失败')
        } finally {
          submitStatus.value = false
        }
      }
    })
  }
}

// 关闭弹窗
function close() {
  emits('close');
}

watch(() => props.status, (newValue) => {
  dialogStatus.value = newValue;
  if (newValue) {
    // 重新打开时重置表单
    Object.assign(initForm, JSON.parse(JSON.stringify(props.detailData)))
    Object.assign(dialogForm, JSON.parse(JSON.stringify(props.detailData)))
    getInitPower()
  }
})

</script>

<style lang="less" scoped>
.power-group {
  margin-bottom: 20px;

  .group-title {
    font-size: 14px;
    font-weight: bold;
    color: #333;
    margin-bottom: 10px;
    text-align: center;
    padding-bottom: 5px;
    border-bottom: 1px solid #eee;
  }
}
</style>