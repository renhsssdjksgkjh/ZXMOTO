<template>
    <div id="app" class="page" v-idle>
        <el-container class="app-container">
            <layoutTop v-if="showTop"></layoutTop>
            <el-container v-if="showLeft">
                <layoutLeft v-if="showLeft" :menuList="menuList"></layoutLeft>
                <layoutContent></layoutContent>
            </el-container>
            <layoutEmpty v-else></layoutEmpty>
        </el-container>
    </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import layoutTop from './layoutTop.vue'
import layoutLeft from './layoutLeft.vue'
import layoutContent from './layoutContent.vue'
import layoutEmpty from './layoutEmpty.vue'

const routes = ref(null)
const route = useRoute()
const showTop = ref(false)
const showLeft = ref(false)
const menuList = ref([])
const powerList = ref([])

function getMenuList(list) {
    return list.filter(item => {
        if ('children' in item && item.children.length) {
            item.children = getMenuList(item.children)
        }
        if (item.meta.powerId) {
            // 检查是否为超级管理员（拥有 * 权限）
            const isSuperAdmin = powerList.value.includes('*')
            
            // 如果设置了 hideForSuperAdmin 且是超级管理员，则隐藏该菜单
            if (item.meta.hideForSuperAdmin && isSuperAdmin) {
                return false
            }
            return !item.meta.hidden && (isSuperAdmin || powerList.value.includes(item.meta.powerId))
        } else {
            return !item.meta.hidden
        }
    })
}
function initLayout(route) {
    refreshWrapper(route);
}
function refreshWrapper(route) {
    showTop.value = route.meta.showTop;
    showLeft.value = route.meta.showLeft;
}
watch(useRoute(), (toRoute) => {
    initLayout(toRoute)
})
watch(() => route.path, (toPath, fromPath) => {
    if (toPath !== '/login') {
        powerList.value = Object.values(JSON.parse(sessionStorage.getItem('userInfo')).powerlist)
        menuList.value = getMenuList(routes.value).filter(item => !('children' in item) || item.children.length > 0)
    }
})
onMounted(() => {
    routes.value = useRouter().options.routes;
})
</script>

<style lang="less" scoped>
.page {
    .app-container {
        width: 100%;
        height: 100%;
        flex-direction: column;
    }

    .header {
        border-bottom: solid 1px #cecece;
    }

    .aside {
        height: calc(100vh - 80px);
    }
}
</style>