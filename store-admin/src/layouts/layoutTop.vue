<template>
    <el-header class="page" height="80px">
        <div class="logo">
            <el-image class="logoImage" :src="require('@a/images/logo1.png')"></el-image>
            张雪机车
        </div>
        <div class="exit" @click="exit">退出</div>
    </el-header>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { ElMessage, ElMessageBox } from 'element-plus'
import { logout } from '@/api/admin.js'
const userInfo = JSON.parse(sessionStorage.getItem('userInfo'))
const router = useRouter()
function exit() {
    ElMessageBox.confirm('是否退出', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
    }).then(async () => {
        let res = await logout({
            aid: userInfo.id
        })
        if (res.code == 200) {
            router.push('/login')
            ElMessage.success('退出成功')
            sessionStorage.removeItem('userInfo')
        }
    }).catch(() => {
        ElMessage.info('取消退出')
    })
}

</script>

<style lang="less" scoped>
.page {
    padding: 10px 20px;
    border-bottom: solid 1px #cecece;
    display: flex;
    justify-content: space-between;

    .logo {
        .logoImage {
            width: 60px;
            height: 60px;
            vertical-align: middle;
            margin-right: 10px;
        }
    }

    .exit {
        height: 60px;
        line-height: 60px;
        cursor: pointer;
        color: #2979ff;
    }
}
</style>