<template>
    <div class="page">
        <el-card class="card-functions" v-if="!!slots.searchForm">
            <el-collapse v-model="activeNames">
                <el-collapse-item title="筛选条件" name="searchData">
                    <slot name="searchForm" :selectionId="selectionId"></slot>
                </el-collapse-item>
            </el-collapse>
        </el-card>
        <el-card class="card-table">
            <div class="upper">
                <div class="tableTitle">{{ tableTitle }}</div>
                <div class="tableFunctions">
                    <slot name="tableFunctions" :selectionId="selectionId"></slot>
                </div>
            </div>
            <!-- 表格 -->
            <el-table class="table" :data="tableData" border v-loading="tableLoad" stripe row-key="id"
                @selection-change="selectionChange" @sort-change="sortChange">
                <template #empty>
                    <div style="text-align: center; padding: 20px;">
                        <el-image :src="require('@a/iconfont/noData.svg')"></el-image>
                    </div>
                </template>
                <template v-for="column in tableColumn">
                    <!-- 多选框 -->
                    <el-table-column v-if="column.type == 'selection'" :sortable="column.sortable" align="center"
                        type="selection" width="50" fixed="left"></el-table-column>

                    <!-- 纯文本 -->
                    <el-table-column v-if="column.type == 'text'" :sortable="column.sortable" align="center"
                        :prop="column.prop" :label="column.label"></el-table-column>

                    <!-- 手机号 -->
                    <el-table-column v-if="column.type == 'phone'" :sortable="column.sortable" width="150" align="center"
                        :prop="column.prop" :label="column.label"></el-table-column>

                    <!-- 身份证号 -->
                    <el-table-column v-if="column.type == 'idnumber'" :sortable="column.sortable" width="200" align="center"
                        :prop="column.prop" :label="column.label"></el-table-column>

                    <!-- 日期 -->
                    <el-table-column v-if="(column.type == 'date') || (column.type == 'dateTime')"
                        :sortable="column.sortable" align="center" :width="column.type == 'date' ? '150' : '200'"
                        :prop="column.prop" :label="column.label"></el-table-column>
                    <!-- 选择框 -->
                    <el-table-column v-if="column.type == 'select'" align="center" :sortable="column.sortable"
                        :prop="column.prop" :label="column.label">
                        <template #default="scope">
                            <template v-for="(selectItem, selectIndex) in column.select" :key="selectIndex">
                                <div v-if="scope.row[column.prop] == selectItem.value">{{ selectItem.label }}</div>
                            </template>
                        </template>
                    </el-table-column>


                    <!-- 图片 -->
                    <el-table-column v-if="column.type == 'img'" align="center" width="100" :sortable="column.sortable"
                        :prop="column.prop" :label="column.label">
                        <template #default="scope">
                            <div v-if="(typeof scope.row[column.prop] === 'string')">
                                <el-image :src="scope.row[column.prop]" fit="scale-down"></el-image>
                            </div>
                            <!-- <div v-else-if="(scope.row[column.prop] instanceof Array)">
                                <div v-if="scope.row[column.prop].length" v-for="(img, imgIndex) in scope.row[column.prop]"
                                    :key="imgIndex">
                                    <el-image :preview-src-list="[`${sourcePath}${img.url}`]" :src="sourcePath + img.url"
                                        fit="scale-down"></el-image>
                                </div>
                                <div v-if="!scope.row[column.prop].length">
                                    <el-image :src="defaultImg" fit="scale-down"></el-image>
                                </div>
                            </div>
                            <div v-else-if="(scope.row[column.prop] instanceof Object)">
                                <el-image :preview-src-list="[`${sourcePath}${scope.row[column.prop].url}`]"
                                    :src="sourcePath + scope.row[column.prop].url" fit="scale-down"></el-image>
                            </div>
                            <div v-else>
                                <el-image :src="require('@a/images/noImg.svg')" fit="scale-down"></el-image>
                            </div> -->
                        </template>
                    </el-table-column>

                    <!-- 滑动开关 -->
                    <el-table-column v-if="column.type == 'switch'" align="center" :sortable="column.sortable"
                        :prop="column.prop" :label="column.label" :width="column.width || '80'">
                        <template #default="scope">
                            <el-switch :model-value="!!scope.row[column.prop]" @change="(val) => $emit('switchChange', { row: scope.row, prop: column.prop, value: val })" />
                        </template>
                    </el-table-column>

                    <!-- 操作 -->
                    <el-table-column v-if="column.type == 'handel'" width="100" align="center" label="操作" fixed="right">
                        <template #default="scope">
                            <slot name="handel" :row="scope.row"></slot>
                        </template>
                    </el-table-column>
                </template>

            </el-table>

            <!-- 分页 -->
            <div class="pagination">
                <el-pagination background @size-change="sizeChange" @current-change="pageChange"
                    v-model:current-page="pagination.page" :page-sizes="pagination.sizes"
                    v-model:page-size="pagination.size" :layout="pagination.layout" :total="pagination.total">
                </el-pagination>
            </div>
        </el-card>
    </div>
</template>

<script setup>
import { ref, reactive, defineEmits, defineProps, useSlots } from 'vue'

const slots = useSlots()
const selectionId = ref([])
const pagination = reactive({
    page: 1,
    sizes: [10, 20, 50, 100],
    size: 10,
    total: 0,
    layout: 'sizes,total,prev,pager,next,jumper'
})
const emit = defineEmits(['refresh', 'sortChange', 'switchChange'])
const props = defineProps({
    // 表头数据
    tableColumn: {
        type: Array,
        required: true,
    },
    // 表格名称
    tableTitle: {
        type: String,
        required: true,
    },
    // 表格数据
    tableData: {
        type: Array,
        required: true,
    },
    // 加载状态
    tableLoad: {
        type: Boolean,
        required: true,
    },
})
const activeNames = ref(['searchData'])

// 排序变化
function sortChange(data) {
    emit('sortChange', data)
}
// 选择框 选中id
function selectionChange(val) {
    selectionId.value = val.map(item => item.id)
}
// 当前页面改变
function pageChange(e) {
    console.log('pageChange called, e:', e, 'current pagination.page:', pagination.page, 'time:', Date.now())
    pagination.page = e
    console.log('pagination.page set to:', pagination.page)
    emit('refresh')
    console.log('refresh event emitted')
}
// 页面大小改变
function sizeChange(e) {
    pagination.size = e
    pagination.page = 1
    emit('refresh')
}
defineExpose({
    pagination,
});
</script>

<style lang="less" scoped>
.page {
    min-height: calc(100vh - 120px);

    // .card-title {
    //     margin-bottom: 5px;
    //     font-size: 15px;
    //     font-weight: 700;
    // }

    .card-functions {
        margin-bottom: 5px;
    }

    :deep(.card-functions .el-card__body) {
        padding: 0 20px;

        .el-collapse-item__header {
            font-weight: 700;
            font-size: 15px;
        }
    }

    .card-table {

        .upper {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;

            .tableTitle {
                margin-bottom: 5px;
                font-size: 15px;
                font-weight: 700;
            }

            // padding-bottom: 10px;
            // margin-bottom: 20px;
            // border-bottom: solid 1px #ccc;

            // .title {
            //     font-weight: 600;
            // }

            // .btns {
            //     display: flex;
            // }
        }

        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
        }
    }
}
</style>