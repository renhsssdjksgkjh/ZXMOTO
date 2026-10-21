<template>
	<view class="content">
		<view class="rule">
			<view v-html="rule"></view>
		</view>
	</view>
</template>

<script setup>
import { ref } from 'vue'
import { privacyPolicyData } from '@/api/set.js'
const rule = ref('')

async function getData() {
	let res = await privacyPolicyData({
		type: 3
	})
	if (res.code !== 200) return
	rule.value = res.data
}
getData()
</script>

<style lang="less">
.content {
	min-height: 100vh;
	background-color: #ececec;

	.rule {
		background-color: white;
		padding: 20rpx;
	}
}
</style>
