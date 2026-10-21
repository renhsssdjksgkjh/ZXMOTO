<template>
    <view class="content">
        <!-- 地区选择 -->
        <view class="area">
            <view class="province">
                <text class="title" @tap.stop="provinceChange">
                    {{ currentProvince }}
                    <text class="arrow"></text>
                </text>
                <view class="provinceList" v-if="provinceShow">
                    <scroll-view class="provinceScroll" :scroll-y="true">
                        <view class="provinceItem" @tap.stop="provinceBtn(province)"
                            v-for="(province, index) in provinceList" :key="index">{{ province }}
                        </view>
                    </scroll-view>
                </view>
            </view>
            <view class="city">
                <text class="title" @tap.stop="cityChange">
                    {{ currentCity }}
                    <text class="arrow"></text>
                </text>
                <view class="cityList" v-if="cityShow">
                    <scroll-view class="cityScroll" :scroll-y="true">
                        <view class="cityItem" @tap.stop="cityBtn(city)" v-for="(city, index) in cityList" :key="index">{{
                            city }}
                        </view>
                    </scroll-view>
                </view>
            </view>

        </view>

        <!-- 地图组件 -->
        <map class="map" :style="{ 'height': windowHeight + 'px', 'width': windowWidth + 'px' }"
            :show-location='showLocation' :latitude="mapData.latitude" :longitude="mapData.longitude"
            :markers="mapData.marker" :scale="mapData.scale" @markertap="markertap" @callouttap='markertap'>
            <cover-view slot="callout">
                <cover-view v-for="item in mapData.marker" :key="item.id">
                    <cover-view :marker-id="item.id">
                        <cover-view class="callout">
                            {{ item.customCalloutData.content }}
                        </cover-view>
                    </cover-view>
                </cover-view>
            </cover-view>
        </map>

        <!-- 门店列表 -->
        <babTouchbox :minHeight="0.3" :maxHeight="0.7" :touchHeight="64" @currentHeight="setScrollHeight"
            @maxtHeight="setScrollViewHeight">
            <scroll-view class="storeList" :style="{ 'height': scrollViewHeight - 64 + 'px' }" scroll-y="true">
                <view class="storeData">
                    <scroll-view class="storeScroll" :class="{ 'rotate': rotate }" :scroll-y="true">
                        <view class="storeItem" v-for="(store, index) in currentStoreList" :key="index">
                            <uni-card :is-shadow="true">
                                <view class="item">
                                    <view class="storeName">{{ store.name }}</view>
                                    <view class="address">{{ store.posname }}</view>
                                    <view>距离：{{ store.distance.toFixed(2) }} 公里</view>
                                    <view class="btns">
                                        <view class="btn" @tap.stop="service(store)">维修保养</view>
                                        <view class="btn" @tap.stop="storePhone(store.phone)">联系门店</view>
                                    </view>
                                    <view class="icon" @tap.stop="navigation(store)">
                                        <uni-icons class="iconItem" color="#fff" type="paperplane" size="20"></uni-icons>
                                    </view>
                                </view>
                            </uni-card>
                        </view>
                    </scroll-view>
                </view>
            </scroll-view>
        </babTouchbox>
    </view>
</template>

<script setup>
import { ref, reactive, watch, computed } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { storeList } from "@/api/store.js"
import { getSource } from "@/api/set.js"
import babTouchbox from "@/components/bab-Touchbox/bab-Touchbox.vue"

const mapData = reactive({
    latitude: 39.867629, //纬度
    longitude: 116.49458299999992, //经度
    scale: 10, //缩放级别
    bottomData: false,
    marker: []
})
const showLocation = ref(false)
const storeData = ref([])
const provinceList = ref(['全部省份'])
const provinceShow = ref(false)
const currentProvince = ref('全部省份')
const cityList = ref(['全部城市'])
const cityShow = ref(false)
const currentCity = ref('全部城市')
const rotate = ref(false)
const currentStoreList = ref([])
const currentHeight = ref(0)
const scrollViewHeight = ref(0)

function haversineDistance(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * (Math.PI / 180);
    const dLon = (lon2 - lon1) * (Math.PI / 180);
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * (Math.PI / 180)) *
        Math.cos(lat2 * (Math.PI / 180)) *
        Math.sin(dLon / 2) *
        Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

const windowHeight = computed(() => {
    return uni.getSystemInfoSync().windowHeight;
})
const windowWidth = computed(() => {
    return uni.getSystemInfoSync().windowWidth;
})

function setScrollHeight(val) {
    currentHeight.value = val
}
function setScrollViewHeight(val) {
    scrollViewHeight.value = val
}
function locationChange(value) {
    // console.log('mapData===>', mapData);
    if (currentStoreList.value.length) {
        mapData.latitude = currentStoreList.value[0].lat
        mapData.longitude = currentStoreList.value[0].lon
    }
}

// 维修保养
function service(store) {
    const userInfo = uni.getStorageSync('userInfo')
    if (!userInfo.phone) {
        uni.showModal({
            title: '提示',
            content: '请先登录后继续操作',
            confirmText: '去登录',
            success: (res) => {
                if (res.confirm) {
                    login()
                }
            }
        })
        return
    }
    uni.navigateTo({
        url: '/pages/services/index?storeId=' + store.id + '&storeName=' + encodeURIComponent(store.name)
    })
}

// 联系门店
function storePhone(phone) {
    uni.showModal({
        title: '平台热线',
        content: phone,
        confirmText: '拨打',
        success: (res) => {
            if (res.confirm) {
                uni.makePhoneCall({
                    phoneNumber: phone
                })
            }
        }
    })
}

// 门店导航
function navigation(store) {
    wx.openLocation({
        latitude: Number(store.lat),
        longitude: Number(store.lon),
        scale: 18,
        name: store.name,
        address: store.posname,
    })
}

// 省份改变
function provinceChange() {
    cityShow.value = false
    provinceShow.value = !provinceShow.value
}

// 城市改变
function cityChange() {
    provinceShow.value = false
    cityShow.value = !cityShow.value
}

// 选择省份
function provinceBtn(province) {
    currentProvince.value = province
    provinceShow.value = false
    cityList.value = ['全部城市']
    if (province == '全部省份') {
        currentStoreList.value = storeData.value
        cityList.value = ['全部城市']
    } else {
        for (let i = 0; i < storeData.value.length; i++) {
            if (storeData.value[i].province == province && cityList.value.indexOf(storeData.value[i].city) == -1) {
                cityList.value.push(storeData.value[i].city)
            }
        }
        currentStoreList.value = storeData.value.filter((item) => item.province == province)
    }
}

// 选择城市
function cityBtn(city) {
    currentCity.value = city
    cityShow.value = false
    if (city == '全部城市') {
        currentStoreList.value = storeData.value.filter((item) => item.province == currentProvince.value)
    } else {
        currentStoreList.value = storeData.value.filter((item) => item.province == currentProvince.value && item.city == currentCity.value)
    }
}

// 获取当前定位数据
function getData() {
    uni.getLocation({
        type: 'gcj02',
        isHighAccuracy: true,
        success(res) {
            showLocation.value = true
            mapData.latitude = Number(res.latitude)
            mapData.longitude = Number(res.longitude)
        },
        fail(err) {
            uni.showToast({
                title: '获取位置失败',
                icon: 'none',
            })
            showLocation.value = false
            mapData.latitude = 39.867629
            mapData.longitude = 116.49458299999992
        },
        complete() {
            getStore()
        }
    })
}

//地图标记点点击事件
function markertap(e) {
    let obj = mapData.marker.filter((item) => item.id == e.markerId)[0]
    wx.openLocation({
        latitude: Number(obj.latitude),
        longitude: Number(obj.longitude),
        scale: 18,
        name: obj.customCalloutData.content,
        address: obj.customCalloutData.address,
    })
}

// 获取门店列表数据
async function getStore() {
    let storeListRes = await storeList()
    if (storeListRes.code == 200) {
        storeData.value = storeListRes.data
		.filter(item => item.status === 1) // 只保留status为1的门店
		.map(item => ({
            ...item,
            distance: haversineDistance(mapData.latitude, mapData.longitude, item.lat, item.lon)
        }))
    } else {
        uni.showToast({
            title: '获取门店失败',
            icon: "none"
        })
    }
    currentStoreList.value = storeData.value.sort((a, b) => a.distance - b.distance)
    for (let i = 0; i < storeData.value.length; i++) {
        if (provinceList.value.indexOf(storeData.value[i].province) == -1) provinceList.value.push(storeData.value[i].province)

        //禁用这个接口--没什么作用 用来显示地图气泡图片
        // let imgRes = await getSource({
        //     sid: storeData.value[i].imgsid ? storeData.value[i].imgsid : 138
        // })
        // if (imgRes.code !== 200) continue
        let obj = {
            id: storeData.value[i].id,
            latitude: Number(storeData.value[i].lat), //纬度
            longitude: Number(storeData.value[i].lon), //经度
            rotate: 0, // 旋转度数
            width: 20, //宽
            height: 30, //高
            alpha: 0.5, //透明度
            customCalloutData: {
                content: storeData.value[i].name,
                address: storeData.value[i].posname,
                // image: imgRes.data.url,
            },
            customCallout: {
                anchorY: -5,
                display: "ALWAYS",
            },
        }
        mapData.marker.push(obj)
        obj = {}
    }
}

// 检查定位权限
function checkLocationPermission() {
    uni.getSetting({
        success(res) {
            console.log('check===>', res);
        }
    })
}
// 请求定位权限
function requestLocationPermission() {
    uni.authorize({
        scope: 'scope.userLocation',
        success(res) {
            console.log('request===>', res);
        }
    })
}


watch(currentProvince, (newValue, oldValue) => {
    currentCity.value = '全部城市'
    locationChange(newValue)
})

watch(currentCity, (newValue, oldValue) => {
    locationChange(newValue)
})

onLoad(async () => {
    // // 检查定位权限
    // await checkLocationPermission()
    // // 请求定位
    // await requestLocationPermission()
    // 获取定位
    getData()
    // // 获取门店列表数据
    // await getStore()
})

</script>
<style lang="less">
.content {
    height: 100vh;
    position: relative;

    .area {
        position: absolute;
        top: 10rpx;
        left: 50%;
        z-index: 10;
        background-color: #fff;
        width: 90%;
        height: 80rpx;
        line-height: 80rpx;
        text-align: center;
        transform: translate(-50%);
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        border-radius: 20rpx;

        .province {
            position: relative;

            .title {
                .arrow {
                    width: 15rpx;
                    height: 15rpx;
                    margin-left: 10rpx;
                    display: inline-block;
                    border-bottom: solid #000 4rpx;
                    border-right: solid #000 4rpx;
                    transform: rotateZ(45deg) translateY(-50%);
                }
            }

            .provinceList {
                width: 100%;
                position: absolute;
                left: 0;
                top: 90rpx;
                z-index: 10;
                background-color: #fff;

                .provinceScroll {
                    height: 200px;
                    text-align: start;
                    padding: 0 10rpx;

                    .provinceItem {
                        height: 50rpx;
                        line-height: 50rpx;
                    }
                }
            }
        }

        .city {
            position: relative;

            .title {
                .arrow {
                    width: 15rpx;
                    height: 15rpx;
                    margin-left: 10rpx;
                    display: inline-block;
                    border-bottom: solid #000 4rpx;
                    border-right: solid #000 4rpx;
                    transform: rotateZ(45deg) translateY(-50%);
                }
            }

            .cityList {
                width: 100%;
                position: absolute;
                left: 0;
                top: 90rpx;
                z-index: 10;
                background-color: #fff;

                .cityScroll {
                    height: 200px;
                    text-align: start;
                    padding: 0 10rpx;

                    .cityItem {
                        height: 50rpx;
                        line-height: 50rpx;
                    }
                }
            }
        }
    }

    .map {
        width: 100%;
        height: 100%;

        .callout {
            color: #5881bc;
        }
    }

    .storeList {
        .storeData {
            .storeScroll {

                .storeItem {
                    .item {
                        position: relative;

                        .storeName {
                            font-size: 30rpx;
                        }

                        .address {
                            font-size: 25rpx;
                        }

                        .btns {
                            display: flex;
                            margin-top: 10rpx;
                            padding: 10rpx;
                            border-top: solid 1rpx #ccc;

                            .btn {
                                width: 50%;
                                text-align: center;
                            }
                        }

                        .icon {
                            position: absolute;
                            top: 0;
                            right: 0;
                            background-color: #000;
                            color: #fff;
                            width: 50rpx;
                            height: 50rpx;
                            line-height: 50rpx;
                            border-radius: 50%;
                            text-align: center;
                        }
                    }
                }
            }
        }
    }

}
</style>