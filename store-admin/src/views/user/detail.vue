<template>
    <el-dialog title="详情" v-model="dialogStatus" width="80%" :close-on-click-modal="false" destroy-on-close @close="close">
        <el-form :model="dialogForm" label-width="auto">
            <el-row :gutter="10">
                <el-col :span="12">
                    <el-form-item label="id:" prop="id">
                        <el-input v-model="dialogForm.id" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="openid:" prop="openid">
                        <el-input v-model="dialogForm.openid" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="真实姓名:" prop="realname">
                        <el-input v-model="dialogForm.realname" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="昵称:" prop="nickname">
                        <el-input v-model="dialogForm.nickname" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="phone:" prop="phone">
                        <el-input v-model="dialogForm.phone" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="性别:" prop="sex">
                        <el-select v-model="dialogForm.sex" disabled>
                            <el-option label="男" :value="1"></el-option>
                            <el-option label="女" :value="2"></el-option>
                            <el-option label="未填写" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>

                <el-col :span="12">
                    <el-form-item label="积分:" prop="score">
                        <el-input v-model="dialogForm.score" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="ip:" prop="ip">
                        <el-input v-model="dialogForm.ip" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="身份证号:" prop="idnumber">
                        <el-input v-model="dialogForm.idnumber" disabled></el-input>
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="创建时间:" prop="createtime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.createtime" type="datetime" disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="更新时间:" prop="updatetime">
                        <el-date-picker style="width:100%;" v-model="dialogForm.updatetime" type="datetime" disabled />
                    </el-form-item>
                </el-col>
                <el-col :span="12">
                    <el-form-item label="状态:" prop="status">
                        <el-select v-model="dialogForm.status" disabled>
                            <el-option label="正常" :value="1"></el-option>
                            <el-option label="冻结" :value="2"></el-option>
                            <el-option label="删除" :value="0"></el-option>
                        </el-select>
                    </el-form-item>
                </el-col>
            </el-row>
        </el-form>
    </el-dialog>
</template>

<script setup>
import { ref, reactive, defineProps, defineEmits, watch } from 'vue';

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
const dialogForm = reactive(JSON.parse(JSON.stringify(props.detailData)))
const emits = defineEmits(['close']);

function close() {
    emits('close');
}

watch(() => props.status, (newValue) => {
    dialogStatus.value = newValue;
});

</script>