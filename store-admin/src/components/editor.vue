<template>
    <div>
        <div ref="divRef" style="width: 100%;height: 100%;"></div>
    </div>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch, getCurrentInstance, onMounted, onUnmounted } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { AiEditor } from "aieditor";
import "aieditor/dist/style.css"

const props = defineProps({
    data: {
        type: String,
        default: ''
    },
})
const emits = defineEmits(['change']);

const divRef = ref(null);
let aiEditor = null;
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))

onMounted(() => {
    if (divRef.value) {
        aiEditor = new AiEditor({
            element: divRef.value,
            placeholder: "请输入内容",
            content: props.data,
            plugins: [
                'image'
            ],
            toolbar: [
                'image'
            ],
            onChange: (aiEditor) => {
                emits('change', aiEditor.getHtml())
            },
            image: {
                allowBase64: true,
                defaultSize: 350,
                uploadUrl: process.env.NODE_ENV == 'development' ? '/api/admin.index/uploadRichtextSoure' : process.env.VUE_APP_BASE_URL + 'admin.index/uploadRichtextSoure',
                uploadFormName: "source",

                uploadBody: {
                    aid: userInfo.id || ''
                },
                uploaderEvent: {
                    onUploadBefore: (file, uploadUrl, headers) => {
                        //监听图片上传之前，此方法可以不用回任何内容，但若返回 false，则终止上传
                        const ext = file.name.split('.').pop()?.toLowerCase();
                        if (ext === 'php') {
                            ElMessage.error('禁止上传 PHP 文件！');
                            return false;
                        }

                    },
                    onSuccess: (file, response) => {
                        if (response.code == 200) {
                            return {
                                "errorCode": 0,
                                "data": {
                                    "src": process.env.VUE_APP_BASE_URL + response.data,
                                    "alt": process.env.VUE_APP_BASE_URL + response.data,
                                    "align": "center",
                                    "width": "100%",
                                    "height": "auto",
                                    "class": "image-class",
                                    "loading": true,
                                    "data-src": process.env.VUE_APP_BASE_URL + response.data
                                }
                            }
                        }
                    },
                    onFailed: (file, response) => {
                        ElMessage.error('上传图片失败')
                    },
                    onError: (file, error) => {
                        ElMessage.error('上传图片失败')
                    },
                },
                bubbleMenuItems: ["AlignLeft", "AlignCenter", "AlignRight", "delete"]
            },
            video: {
                uploadUrl: process.env.NODE_ENV == 'development' ? '/api/admin.index/uploadRichtextSoure' : process.env.VUE_APP_BASE_URL + 'admin.index/uploadRichtextSoure',
                uploadFormName: "source", //上传时的文件表单名称
                uploadHeaders: {},
                uploadBody: {
                    aid: userInfo.id || ''
                },
                customMenuInvoke: (editor) => {
                    ElMessage.error('暂不支持上传视频')
                },
                uploaderEvent: {
                    onUploadBefore: (file, uploadUrl, headers) => {
                        //监听视频上传之前，此方法可以不用回任何内容，但若返回 false，则终止上传
                        const ext = file.name.split('.').pop()?.toLowerCase();
                        if (ext === 'php') {
                            ElMessage.error('禁止上传 PHP 文件！');
                            return false;
                        }

                    },
                    onSuccess: (file, response) => {
                        if (response.code == 200) {
                            return {
                                "errorCode": 0,
                                "data": {
                                    "src": process.env.VUE_APP_BASE_URL + response.data,
                                    "poster": "",
                                    "width": "100%",
                                    "controls": "true"
                                }
                            }
                        }
                    },
                    onFailed: (file, response) => {
                        ElMessage.error('上传视频失败')
                    },
                    onError: (file, error) => {
                        ElMessage.error('上传视频失败')
                    },
                }
            },
        })
    }
})

onUnmounted(() => {
    aiEditor && aiEditor.destroy();
})
</script>

<style lang="less" scoped>
:deep(aie-footer>div) {
    display: flex;
    justify-content: flex-end;
}

:deep(aie-footer>div>span) {
    display: none;
}

:deep(.align-center) {
    line-height: 0;
}
</style>