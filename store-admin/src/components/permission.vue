<template>
    <div v-if="permissionStatus">
        <slot name="content"></slot>
    </div>
</template>

<script setup>
import { ref, defineProps, computed } from 'vue'

const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const powerList = ref(Object.values(userInfo.powerlist))
const props = defineProps({
    // 表头数据
    permissionId: {
        type: String,
        required: true,
    },
})

const permissionStatus = computed(() => {
    // 验证是否是超管
    if (powerList.value.includes('*')) {
        // 超管
        return true
    } else {
        // 非超管
        return props.permissionId.split(',').some(item => powerList.value.includes(item))
    }
});
</script>