import md5 from 'md5';
class Wxrequest {
  constructor() { }

    // 格式化时间：2026-04-10 12:12:12
  formatTime() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hour = String(date.getHours()).padStart(2, '0');
    const minute = String(date.getMinutes()).padStart(2, '0');
    const second = String(date.getSeconds()).padStart(2, '0');
    return `${year}-${month}-${day} ${hour}:${minute}:${second}`;
  }

  request(options) {
    return new Promise((resolve, reject) => {
      //添加请求头数据
      let userInfo = uni.getStorageSync('userInfo') || {};
      let uid = userInfo.id || '';
      let openid = userInfo.openid || '';
      let request_token = '';

      if (uid) {
        request_token = md5(uid + 'zxmini').substring(0, 20);
      }
      const request_time = this.formatTime();

      // 合并 header
      let header = options.header || {};
      header['Request-Uid'] = uid;
      header['Request-Token'] = request_token;
      header['Request-Time'] = request_time;
      header['Request-Openid'] = openid;
      // 获取当前网络状态
      wx.getNetworkType({
        success(NetworkType) {
          if (
            NetworkType.networkType == "none" ||
            NetworkType.networkType == "unknow"
          ) {
            return uni.showToast({
              title: "当前网络不佳",
              icon: "none",
            });
          }
          wx.request({
            ...options,
            header: header,//添加请求头
            url: uni.$api + options.url,
            timeout: 60000, // 超时时间
            success(res) {
              if ([200, 401].includes(res.statusCode)) {
                resolve(res.data);
              } else {
                reject({ statusCode: res.statusCode, data: res.data });
              }
            },
            fail(err) {
              reject(err);
            },
            complete() { },
          });
        },
      });
    });
  }
}

const request = new Wxrequest();

export default request;
