<template>
  <div>
    <el-dialog
      title="详情"
      v-model="dialogStatus"
      width="80%"
      :close-on-click-modal="false"
      destroy-on-close
      @close="close"
    >
      <el-form
        :model="dialogForm"
        ref="dialogFormRef"
        :rules="rules"
        label-width="auto"
      >
        <el-row :gutter="10">
          <el-col :span="12">
            <el-form-item label="id:" prop="id">
              <el-input v-model="dialogForm.id" disabled></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="产品名称:" prop="name">
              <el-input
                :disabled="
                  !(powerList.includes('*') || powerList.includes('10'))
                "
                v-model="dialogForm.name"
                placeholder="请输入产品名称"
              ></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="价格:" prop="price">
              <el-input
                :disabled="
                  !(powerList.includes('*') || powerList.includes('10'))
                "
                v-model="dialogForm.price"
                placeholder="请输入价格,建议填写各颜色款式（若有）中最低价"
              ></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="定金:" prop="orderprice">
              <el-input
                :disabled="
                  !(powerList.includes('*') || powerList.includes('10'))
                "
                v-model="dialogForm.orderprice"
              ></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="限制购买数量:" prop="limitnum">
              <el-input-number
                style="width: 100%"
                v-model="dialogForm.limitnum"
                :min="0"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="联合限购分组:">
              <el-input v-model="dialogForm.limit_group" placeholder="同组产品填相同标识，留空则独立限购"></el-input>
            </el-form-item>
          </el-col>

          <el-col :span="12">
            <el-form-item label="锁车后是否展示排名:" prop="showsortnum">
              <el-select v-model="dialogForm.showsortnum" placeholder="">
                <el-option label="展示" :value="1"></el-option>
                <el-option label="不展示" :value="0"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="类型:" prop="type">
              <el-select v-model="dialogForm.type" placeholder="">
                <el-option label="机车" :value="1"></el-option>
                <el-option label="配件" :value="2"></el-option>
                <el-option label="其他" :value="3"></el-option>
                <el-option label="券" :value="4"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="是否显示价格" prop="showprice">
              <el-select v-model="dialogForm.showprice" placeholder="">
                <el-option label="显示" :value="1"></el-option>
                <el-option label="不显示" :value="0"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="!dialogForm.showprice">
            <el-form-item label="显示价格时间" prop="showpricetime">
              <el-date-picker
                style="width: 100%"
                value-format="YYYY-MM-DD"
                v-model="dialogForm.showpricetime"
                type="date"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="状态" prop="status">
              <el-select v-model="dialogForm.status" placeholder="">
                <el-option label="正常" :value="1"></el-option>
                <el-option label="下架" :value="2"></el-option>
                <el-option label="删除" :value="0"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="机车类型" prop="cateid">
              <el-select v-model="dialogForm.cateid" placeholder="">
                <el-option
                  :label="item.catename"
                  :value="item.id"
                  v-for="(item, index) in cartTypeDataList"
                  :key="index"
                ></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="isWriteoffType">
            <el-form-item label="数量:" prop="num">
              <el-input-number
                style="width: 100%"
                v-model="dialogForm.num"
                :min="0"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="DMS上传:" prop="dmsState">
              <el-radio-group
                v-model="dialogForm.dmsState"
                :text-color="'#fff'"
                :fill="'var(--el-color-primary)'"
              >
                <el-radio-button :value="0">上传</el-radio-button>
                <el-radio-button :value="1">不上传</el-radio-button>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="支付成功弹窗:" prop="show_popup">
              <el-select v-model="dialogForm.show_popup" placeholder="">
                <el-option label="开启" :value="1"></el-option>
                <el-option label="关闭" :value="0"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
            <el-col :span="12">
            <el-form-item label="试驾:" prop="allowdrive">
              <el-select v-model="dialogForm.allowdrive" placeholder="">
                <el-option label="开启" :value="1"></el-option>
                <el-option label="关闭" :value="0"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="总库存:">
              <el-input :model-value="totalStockDisplay" disabled placeholder="自动计算"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="12" v-if="dialogForm.show_popup == 1">
            <el-form-item label="下单弹窗文案:">
              <el-button type="primary" @click="openPopupContentDialog">
                {{ dialogForm.popup_content ? '编辑弹窗文案' : '添加弹窗文案' }}
              </el-button>
              <el-tag v-if="dialogForm.popup_content" type="success" style="margin-left: 10px;">已设置</el-tag>
              <el-tag v-else type="info" style="margin-left: 10px;">未设置（使用默认）</el-tag>
            </el-form-item>
          </el-col>
          <el-col :span="24" v-if="dialogForm.show_popup == 1">
            <el-form-item label="预计交期规则:">
              <div style="width: 100%;">
                <el-table :data="deliveryRules" border size="small" style="margin-bottom: 10px;">
                  <el-table-column label="排序起始" min-width="120">
                    <template #default="{ row }">
                      <el-input-number v-model="row.min_sort" :min="1" size="small" controls-position="right" style="width: 100%;" />
                    </template>
                  </el-table-column>
                  <el-table-column label="排序结束" min-width="120">
                    <template #default="{ row }">
                      <el-input-number v-model="row.max_sort" :min="0" size="small" controls-position="right" style="width: 100%;" />
                    </template>
                  </el-table-column>
                  <el-table-column label="预计交期" min-width="160">
                    <template #default="{ row }">
                      <el-date-picker v-model="row.delivery_date" type="date" value-format="YYYY-MM-DD" size="small" style="width: 100%;" placeholder="选择日期" />
                    </template>
                  </el-table-column>
                  <el-table-column label="操作" width="80" align="center">
                    <template #default="{ $index }">
                      <el-button type="danger" size="small" link @click="removeDeliveryRule($index)">删除</el-button>
                    </template>
                  </el-table-column>
                </el-table>
                <div style="display: flex; align-items: center; gap: 10px;">
                  <el-button type="primary" size="small" @click="addDeliveryRule">+ 新增阶梯</el-button>
                  <el-button type="success" size="small" :loading="deliveryRuleSaving" @click="saveDeliveryRulesAction">保存规则</el-button>
                  <span style="color: #999; font-size: 12px;">排序结束填0表示无上限；不配置则使用系统默认规则</span>
                </div>
              </div>
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="颜色:" prop="price_info">
              <el-tag
                style="margin: 0 5px"
                v-for="(color, index) in dialogForm.price_info"
                :key="index"
                round
                closable
                @click="colorClick(color)"
                @close="colorDel(index)"
                :type="color.id ? 'primary' : 'success'"
                effect="plain"
              >
                {{ color.name }}
              </el-tag>
              <el-button type="primary" size="small" round @click="addColor"
                >新增</el-button
              >
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="购车须知:">
              <el-button type="primary" @click="openNoticeDialog">
                {{ dialogForm.purchase_notice ? '编辑购车须知' : '添加购车须知' }}
              </el-button>
              <el-tag v-if="dialogForm.purchase_notice" type="success" style="margin-left: 10px;">已设置</el-tag>
              <el-tag v-else type="info" style="margin-left: 10px;">未设置（使用默认）</el-tag>
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="商品描述:" prop="info">
              <customEditor
                ref="customEditorRef"
                style="width: 100%; height: 100%"
                :data="dialogForm.info"
                @change="customEditorChange"
              >
              </customEditor>
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <div>
          <permission permissionId="10">
            <template #content>
              <el-button
                type="primary"
                size="small"
                :loading="submitStatus"
                :disabled="submitStatus"
                @click="submit"
                >提交</el-button
              >
            </template>
          </permission>
        </div>
      </template>
    </el-dialog>
    <!-- 购车须知编辑弹窗 -->
    <el-dialog title="编辑购车须知" v-model="noticeDialogVisible" width="70%" :close-on-click-modal="false" destroy-on-close>
      <customEditor
        ref="noticeEditorRef"
        style="width: 100%; height: 400px"
        :data="dialogForm.purchase_notice || ''"
        @change="noticeEditorChange"
      />
      <template #footer>
        <el-button @click="noticeDialogVisible = false">取消</el-button>
        <el-button type="danger" @click="dialogForm.purchase_notice = ''; noticeDialogVisible = false">清除购车须知</el-button>
        <el-button type="primary" @click="saveNotice">保存</el-button>
      </template>
    </el-dialog>
    <!-- 下单弹窗文案编辑弹窗 -->
    <el-dialog title="编辑下单弹窗文案" v-model="popupContentDialogVisible" width="70%" :close-on-click-modal="false" destroy-on-close>
      <customEditor
        ref="popupContentEditorRef"
        style="width: 100%; height: 400px"
        :data="dialogForm.popup_content || ''"
        @change="popupContentEditorChange"
      />
      <template #footer>
        <el-button @click="popupContentDialogVisible = false">取消</el-button>
        <el-button type="danger" @click="dialogForm.popup_content = ''; popupContentDialogVisible = false">清除文案</el-button>
        <el-button type="primary" @click="savePopupContent">保存</el-button>
      </template>
    </el-dialog>
    <addColorDialog
      v-if="addColorStatus"
      :status="addColorStatus"
      @close="addColorClose"
      @add="addColorData"
    >
    </addColorDialog>
    <colorDetail
      v-if="colorDetailStatus"
      :status="colorDetailStatus"
      :detailData="colorDetailData"
      @close="colorDetailClose"
      @update="colorUpdate"
    >
    </colorDetail>
  </div>
</template>

<script setup>
import {
  ref,
  reactive,
  defineProps,
  defineEmits,
  watch,
  getCurrentInstance,
  computed,
  provide,
} from "vue";
import { ElMessage } from "element-plus";
import { productUpdate, getDeliveryRules, saveDeliveryRules } from "@/api/products";
import customEditor from "@/components/editor.vue";
import addColorDialog from "./addColor.vue";
import colorDetail from "./colorDetail.vue";
import { getProductCateList } from "@/api/products.js";

const props = defineProps({
  status: {
    type: Boolean,
    default: false,
  },
  detailData: {
    type: Object,
    default: {},
  },
});
const dialogStatus = ref(props.status);
const initForm = reactive({
  ...JSON.parse(JSON.stringify(props.detailData)),
});
const dialogForm = reactive({
  ...JSON.parse(JSON.stringify(props.detailData)),
});

// 对外 provide 一个响应式的 dmsState，供子组件实时订阅
provide("dmsState", dialogForm);

// 当后端未返回该字段时，默认设置为0（上传）
if (dialogForm.dmsState === undefined || dialogForm.dmsState === null) {
  dialogForm.dmsState = 0;
}
if (initForm.dmsState === undefined || initForm.dmsState === null) {
  initForm.dmsState = 0;
}

const dialogFormRef = ref(null);
const rules = reactive({});
const emits = defineEmits(["close", "refresh"]);
const userInfo = JSON.parse(sessionStorage.getItem("userInfo"));
const powerList = ref(Object.values(userInfo.powerlist));
const submitStatus = ref(false);
const lodash = getCurrentInstance().appContext.config.globalProperties.$lodash;
const addColorStatus = ref(false);
const colorDetailStatus = ref(false);
const colorDetailData = ref(reactive({}));
const cartTypeDataList = ref([]);

// 交期阶梯规则
const deliveryRules = ref([]);
const deliveryRuleSaving = ref(false);

function addDeliveryRule() {
  deliveryRules.value.push({ min_sort: 1, max_sort: 0, delivery_date: '' });
}

function removeDeliveryRule(index) {
  deliveryRules.value.splice(index, 1);
}

async function saveDeliveryRulesAction() {
  if (deliveryRuleSaving.value) return;
  deliveryRuleSaving.value = true;
  try {
    let res = await saveDeliveryRules({
      goods_id: dialogForm.id,
      rules: JSON.stringify(deliveryRules.value),
    });
    if (res.code == 200) {
      ElMessage.success('交期规则保存成功');
    } else {
      ElMessage.error(res.msg || '保存失败');
    }
  } catch (e) {
    ElMessage.error('保存失败');
  } finally {
    deliveryRuleSaving.value = false;
  }
}

// 加载交期规则
(async function () {
  if (dialogForm.id) {
    try {
      let res = await getDeliveryRules({ goods_id: dialogForm.id });
      if (res.code == 200 && Array.isArray(res.data)) {
        deliveryRules.value = res.data.map(r => ({
          min_sort: parseInt(r.min_sort),
          max_sort: parseInt(r.max_sort),
          delivery_date: r.delivery_date,
        }));
      }
    } catch (e) {
      console.error('加载交期规则失败', e);
    }
  }
})();

// 计算属性：判断当前选择的机车类型是否为核销券
const isWriteoffType = computed(() => {
  return dialogForm.type === 4;
});

// 计算属性：总库存（所有颜色库存之和，任一颜色库存为空则显示"不限"）
const totalStockDisplay = computed(() => {
  const colors = dialogForm.price_info;
  if (!colors || colors.length === 0) return '无颜色';
  let total = 0;
  for (const c of colors) {
    if (c.stock === null || c.stock === undefined || c.stock === '') {
      return '不限库存';
    }
    total += parseInt(c.stock) || 0;
  }
  return String(total);
});

// 下单弹窗文案弹窗
const popupContentDialogVisible = ref(false);
const popupContentEditorRef = ref(null);
let popupContentEditorContent = '';

function openPopupContentDialog() {
  popupContentEditorContent = dialogForm.popup_content || '';
  popupContentDialogVisible.value = true;
}

function popupContentEditorChange(value) {
  popupContentEditorContent = value;
}

function savePopupContent() {
  dialogForm.popup_content = popupContentEditorContent;
  popupContentDialogVisible.value = false;
}

// 购车须知弹窗
const noticeDialogVisible = ref(false);
const noticeEditorRef = ref(null);
let noticeEditorContent = '';

function openNoticeDialog() {
  noticeEditorContent = dialogForm.purchase_notice || '';
  noticeDialogVisible.value = true;
}

function noticeEditorChange(value) {
  noticeEditorContent = value;
}

function saveNotice() {
  dialogForm.purchase_notice = noticeEditorContent;
  noticeDialogVisible.value = false;
}

// 富文本内容改变
function customEditorChange(value) {
  dialogForm.info = value;
}

// 新增颜色数据
function addColorData(value) {
  dialogForm.price_info.push(value);
}

// 机车类型
(async function () {
  let data = await getProductCateList();
  cartTypeDataList.value = data.data;
})();
// 颜色修改
function colorUpdate(value) {
  if ("id" in value) {
    let index = dialogForm.price_info.findIndex((item) => item.id == value.id);
    dialogForm.price_info.splice(index, 1, value);
  }
}

// 新增颜色
function addColor() {
  addColorStatus.value = true;
}

// 新增颜色关闭
function addColorClose() {
  addColorStatus.value = false;
}

// 颜色详情
function colorClick(value) {
  if ("id" in value) {
    colorDetailData.value = reactive(value);
    colorDetailStatus.value = true;
  }
}

// 颜色详情关闭
function colorDetailClose() {
  colorDetailStatus.value = false;
}

// 颜色删除
function colorDel(value) {
  dialogForm.price_info.splice(value, 1);
}

// 提交
// DMS编码校验
function validateDmsCode() {
  if (dialogForm.dmsState !== 0) return true

  const colors = dialogForm.price_info
  if (!colors || colors.length === 0) {
    ElMessage.error('已选择上传DMS，请先添加颜色及版本')
    return false
  }

  for (let i = 0; i < colors.length; i++) {
    const color = colors[i]
    if (!color.version || color.version.length === 0) {
      ElMessage.error(`颜色【${color.name}】未创建版本，请先添加版本并填写DMS编码`)
      return false
    }
    for (let j = 0; j < color.version.length; j++) {
      const ver = color.version[j]
      if (!ver.dmsCode || ver.dmsCode.trim() === '') {
        ElMessage.error(`颜色【${color.name}】的版本【${ver.name}】未填写DMS编码`)
        return false
      }
    }
  }
  return true
}

async function submit() {
  if (submitStatus.value) return // 防止重复提交
  if (!lodash.isEqual(dialogForm, initForm)) {
    if (!dialogFormRef.value) return;
    await dialogFormRef.value.validate(async (valid, fields) => {
      if (valid) {
        // DMS编码校验
        if (!validateDmsCode()) return

        let submitData = {
          aid: userInfo.id,
          pid: dialogForm.id,
          cateid: dialogForm.cateid,
          type: dialogForm.type,
          showprice: dialogForm.showprice,
          allowdrive: dialogForm.allowdrive, 
        };
        console.log(submitData)
        for (const [key, value] of Object.entries(dialogForm)) {
          if (!lodash.isEqual(value, initForm?.[key] ?? null)) {
            submitData[key] = value;
          }
        }

        if ("price_info" in submitData) {
          submitData["catepriceinfo"] = JSON.stringify(submitData.price_info);
        }
        delete submitData.price_info;
        try {
          submitStatus.value = true;
          let res = await productUpdate(submitData);
          if (res.code == 200) {
            ElMessage.success("提交成功");
            dialogStatus.value = false;
            emits("refresh");
          } else {
            ElMessage.error(res.msg || "提交失败");
          }
        } catch (error) {
          ElMessage.error(error || "提交失败");
        } finally {
          submitStatus.value = false;
        }
      }
    });
  }
}

// 关闭弹窗
function close() {
  emits("close");
}

watch(
  () => props.status,
  (newValue) => {
    dialogStatus.value = newValue;
  }
);
</script>

<style lang="less" scoped>
:deep(.el-upload--picture-card) {
  width: 100px;
  height: 100px;
  line-height: 100px;
}

:deep(.el-upload-list--picture-card .el-upload-list__item) {
  width: 100px;
  height: 100px;
  position: relative;
}

:deep(.el-upload-list--picture-card .el-upload-list__item-thumbnail) {
  width: 100%;
  height: 100%;
  object-fit: scale-down;
}

:deep(.el-upload-list--picture-card .el-progress) {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 50px !important;
  margin-top: 0 !important;
}

:deep(.el-upload-list--picture-card .el-progress-circle) {
  width: 50px !important;
  height: 50px !important;
}

:deep(.el-upload-list--picture-card .el-progress__text) {
  font-size: 12px !important;
  transform: translateY(-5px);
}

.images {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;

  .image {
    width: 100px;
    height: 100px;
    object-fit: scale-down;
    border-radius: 4px;
    border: solid 1px #dcdfe6;
    display: flex;
    align-items: center;
  }
}
</style>
