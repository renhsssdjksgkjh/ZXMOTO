<template>
    <div>
        <template v-for="item of list">
            <el-menu-item class="menuItem" v-if="!('children' in item)" :index="item.meta.fullPath">
                <template #title>
                    <!-- <el-badge v-if="item.messageNum" :value="item.messageNum" class="item-badge">
                        <span>{{ item.name }}</span>
                    </el-badge> -->
                    <span>{{ item.name }}</span>
                </template>
            </el-menu-item>
            <el-sub-menu v-else :index="item.meta.fullPath">
                <template #title>
                    <span>{{ item.name }}</span>
                </template>
                <layoutMenuItem :list="item.children"></layoutMenuItem>
            </el-sub-menu>
        </template>
    </div>
</template>

<script setup>
import { defineOptions, defineProps } from 'vue'
defineOptions({
    name: 'layoutMenuItem'
});
let props = defineProps({
    list: Array
})
</script>

<style lang="less" scoped></style>