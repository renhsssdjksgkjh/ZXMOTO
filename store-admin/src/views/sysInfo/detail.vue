<template>
    <div>
        <el-dialog title="详情" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close
            @close="close">
            <el-form :model="dialogForm" ref="dialogFormRef" :rules="rules" label-width="auto">
                <el-row :gutter="10">
                    <el-col :span="12">
                        <el-form-item label="字段名称:" prop="field">
                            <el-input v-model="dialogForm.field" disabled placeholder="请输入字段名称"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12">
                        <el-form-item label="字段描述信息:" prop="desc">
                            <el-input v-model="dialogForm.desc" placeholder="请输入字段描述信息"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="24" v-if="dialogForm.type == 1">
                        <el-form-item label="文本内容:" prop="value">
                            <customEditor ref="customEditorRef" style="width: 100%;height: 100%;" :data="dialogForm.value"
                                @change="customEditorChange">
                            </customEditor>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="dialogForm.type == 2">
                        <el-form-item label="文本内容:" prop="value">
                            <el-input v-model="dialogForm.value" placeholder="请输入文本内容"></el-input>
                        </el-form-item>
                    </el-col>
                    <el-col :span="12" v-if="dialogForm.type == 3">
                        <el-form-item label="文本内容:" prop="value">
                            <el-switch v-model="dialogForm.value" active-value="1" inactive-value="0" />
                        </el-form-item>
                    </el-col>
                     <el-col :span="12" v-if="dialogForm.type == 4">
                        <el-form-item label="主图:" prop="sid">
                            <el-upload v-model:file-list="fileList" list-type="picture-card" accept="image/*"
                                :action="action" :data="uploadImgdata" :name="uploadImgName" :limit="1"
                                :on-preview="onPreview">
                                <el-button type="primary" size="small">选择图片</el-button>
                            </el-upload>
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>
            <template #footer>
                <div>
                    <permission permissionId="61">
                        <template #content>
                            <el-button type="primary" size="small" :loading="submitStatus" :disabled="submitStatus"
                                @click="submit">提交</el-button>
                        </template>
                    </permission>
                </div>
            </template>
        </el-dialog>
        <el-dialog v-model="dialogVisible" :show-close="false">
            <el-image :src="dialogImageUrl"></el-image>
        </el-dialog>
    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance } from 'vue';
import { ElMessage} from 'element-plus';
import { updateSysInfo } from '@/api/backstage'
import customEditor from '@/components/editor.vue'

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
const emits = defineEmits(['close', 'refresh']);
const dialogStatus = ref(props.status);
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const initForm = reactive(JSON.parse(JSON.stringify(props.detailData)))
const dialogForm = reactive(JSON.parse(JSON.stringify(props.detailData)))
const dialogFormRef = ref(null)
const rules = reactive({
})
const submitStatus = ref(false)
const lodash = getCurrentInstance().appContext.config.globalProperties.$lodash
const customEditorRef = ref(null)

// 主图上传相关
const uploadImgName = 'source'
const uploadImgdata = {
  field: 'backgroundImg',
  aid: userInfo.id
};
const action = process.env.NODE_ENV == 'development'
  ? '/api/admin.index/upBackgroundImg'
  : process.env.VUE_APP_BASE_URL + 'admin.index/upBackgroundImg';
const fileList = ref(props.detailData.url ? [{
  name: props.detailData.sid,
  url: process.env.VUE_APP_BASE_URL + props.detailData.url
}] : [])
const dialogImageUrl = ref('')
const dialogVisible = ref(false)

function onPreview(file) {
  dialogImageUrl.value = file.url
  dialogVisible.value = true
}

// 富文本内容改变
function customEditorChange(value) {
    dialogForm.value = value
}

// 提交表单
async function submit() {
    // 上传图片赋值sid
    if (fileList.value.length) {
      dialogForm.sid = fileList.value.map(item => (item.response?.data?.sid || item.name)).join(',')
      // 设置全局登录背景图片变量（实时生效）
      const imgUrl = fileList.value[0].response?.data?.url || fileList.value[0].url;
      if (imgUrl) {
        window.loginBgUrl = imgUrl.startsWith('http') ? imgUrl : (process.env.VUE_APP_BASE_URL + imgUrl);
        localStorage.setItem('loginBgUrl', window.loginBgUrl);
      }
    }
    if (!lodash.isEqual(dialogForm, initForm)) {
        if (!dialogFormRef.value) return
        await dialogFormRef.value.validate(async (valid, fields) => {
            if (valid) {
                let submitData = {
                    aid: userInfo.id,
                    field: dialogForm.field
                };
                for (const [key, value] of Object.entries(dialogForm)) {
                    if (!lodash.isEqual(value, initForm?.[key] ?? null)) {
                        submitData[key] = value;
                    }
                }
                try {
                    submitStatus.value = true
                    let res = await updateSysInfo(submitData)
                    if (res.code == 200) {
                        ElMessage.success('提交成功')
                        dialogStatus.value = false
                        emits('refresh')
                    } else {
                        ElMessage.error('提交失败')
                    }
                } catch (error) {
                    console.error(error);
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
})
</script>