// 导入axios
import axios from "axios";
import md5 from "md5";
// 导入消息提示
import { ElMessage } from "element-plus";
import { useRouter } from 'vue-router';

const router = useRouter();
let baseURL = "";
// 判断环境
if (process.env.NODE_ENV === "development") {
  baseURL = "/api";
}
if (process.env.NODE_ENV === "production") {
  baseURL = process.env.VUE_APP_BASE_URL;
}


const request = axios.create({
  baseURL,
  timeout: 60000, // 超时时间
});
//生成时间
function getNowTime() {
  const date = new Date();
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  const hour = String(date.getHours()).padStart(2, '0');
  const minute = String(date.getMinutes()).padStart(2, '0');
  const second = String(date.getSeconds()).padStart(2, '0');
  return `${year}-${month}-${day} ${hour}:${minute}:${second}`;
}

// 请求拦截
request.interceptors.request.use(
  async (config) => {
    let userInfo = {};
    try {
      userInfo = JSON.parse(sessionStorage.getItem("userInfo")) || {};
    } catch (e) {
      userInfo = {};
    }
    console.log(userInfo)
    let uid = userInfo.id || '';
    let request_token = '';

    // 生成签名
    if (uid) {
      request_token = md5(uid + 'zxjc').substring(0, 20);
    }
    // 生成当前时间（格式：2026-04-10 12:12:12）
    const request_time = getNowTime();

    // 统一添加请求头
    config.headers['Request-Uid'] = uid;
    config.headers['Request-Token'] = request_token;
    config.headers['Request-Time'] = request_time;
    
    return config;
  },
  (error) => {
    ElMessage.error("请求错误");
    return Promise.reject(error);
  }
);

// 响应拦截
request.interceptors.response.use(
  (response) => {
        // 1. 先判断 HTTP 状态码
    if (response.status !== 200) {
      ElMessage.error(response.data?.msg || '服务异常，请联系管理员');
      return Promise.reject(response.data?.msg || '服务异常，请联系管理员');
    }
    const res = response.data;
    // 2. 校验后端业务状态码（核心！）
    if (res.code === '401001' || res.code === '401002' || res.code === 401001 || res.code === 401002) {

      sessionStorage.removeItem('userInfo');
      // ② 提示错误
      ElMessage.error(res.msg || '登录已失效，请重新登录');

      router.push('/login');

      // ④ 终止请求，不返回数据
      return Promise.reject(res.msg);
    }

    // 3. 业务正常，返回数据
    return res;

  },
  (error) => {
    let messageText = "";
    if (error.code == "ECONNABORTED") {
      ElMessage.error(response.data?.msg || '服务异常，请联系管理员');
      messageText = "请求超时,请检查网络连接或服务器状态";
    } else if (error.response && error.response.data && error.response.data.msg) {
      // 优先使用后端返回的错误信息
      ElMessage.error(response.data?.msg || '服务异常，请联系管理员');
      messageText = error.response.data.msg;
    } else if (error.status === 500) {
      ElMessage.error(response.data?.msg || '服务异常，请联系管理员');
      messageText = "服务异常，请联系管理员";
    } else {
      ElMessage.error(response.data?.msg || '服务异常，请联系管理员');
      messageText = "服务异常，请联系管理员";
    }
    return Promise.reject(messageText);
  }
);

// 导出request
export default request;

// 获取登录背景图片
export function getBackgroundImg(data) {
  return request({
    url: "admin.index/getBackgroundImg",
    method: "post",
    data,
  });
}
