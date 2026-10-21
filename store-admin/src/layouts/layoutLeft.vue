<template>
    <el-aside width="240px" class="aside">
        <el-menu unique-opened router :default-active="activePath">
            <layoutMenuItem :list="list"></layoutMenuItem>
        </el-menu>
    </el-aside>
</template>

<script setup>
import { useRoute } from 'vue-router'
import { computed, defineProps } from 'vue'
import layoutMenuItem from "./layoutMenuItem.vue"
const activePath = useRoute().path
const props = defineProps({
    menuList: Array
})
const list = computed(() => {
    return props.menuList || []
})
</script>

<style lang="less" scoped>
.aside {
    min-height: calc(100vh - 80px);
}
</style>