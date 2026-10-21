<?php

namespace app\common\service;

use MongoDB\Driver\Exception\ExecutionTimeoutException;
use think\facade\Config;
use think\facade\Log;
use think\Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class CmsService
{

    //获取动态路径
//    protected function getDynamicsUrl()
//    {
//        $config = Config::get('cms.dynamicsUrl');
//        $client = new Client(['timeout' => 30]);  // 30秒超时
//        try {
//            $response =$client->get($config['url']);
//
//            // 解析响应JSON
//            $data = json_decode($response->getBody()->getContents(), true);
//
//
//            if (empty($data['gatewayUrl'])) {
//                throw new Exception('获取动态路径失败!!!');
//            }
//            if (empty($data['tokenUrl'])) {
//                throw new Exception('获取动态路径失败!!!');
//            }
//            return $data;
//        }catch (\Exception $e){
//            throw new Exception('认证服务不可用: ' . $e->getMessage());
//        }
//    }

    protected function getToKen()
    {
        $config =Config::get('cms.auth');
        $client = new Client(['timeout' => 30]);
        try {
            //获取毫秒级时间戳
            $dateTime = new \DateTime();
            $milliTimestamp = $dateTime->getTimestamp() * 1000 + (int)($dateTime->format('u') / 1000);


            $appKey=$config['appKey'];
            $appSecret=$config['appSecret'];
            $timestamp=$milliTimestamp;
            $signature=$this->generateSignature($appKey,$appSecret,$timestamp);
//            ?suiteKey=2312313-21fb-4156-8b73-12323&suiteTicket=121212121212&tenantId=test1&timestamp=1547192727928&signature=7OzDhux%2FyJQt%2B9K2GK4E8YuX%2Fl30NYcnsbEO8D%2F0jCc%3D

            $url=$config['url'].'?appKey='.$appKey.'&timestamp='.$timestamp.'&signature='.$signature;

            $response =$client->get($url);
            $data = json_decode($response->getBody()->getContents(), true);

            // 检查令牌是否存在
//            if (empty($data['access_token'])) {
//                throw new Exception('获取token失败!!!');
//            }
            return $data['data']['access_token'];
        }catch (\Exception $e){
            throw new Exception('无法获取token: ' . $e->getMessage());
        }
    }

//远程发送数据
    public function syncData(array $dataList){
        if (empty($dataList)) {
            throw new Exception('发送数据不能为空');
        }

        $accessToken = $this->getToKen();
        $apiConfig = Config::get('cms.api');
        $apiUrl=$apiConfig['url'];
        $client = new Client([
            'timeout' => 15, // 请求超时时间
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
//                'X-No-Log' => 'true' // 请求头告知CMS要记录日志
            ]
        ]);
        $response = $client->post($apiUrl, [
            'json' => $dataList // 自动编码为JSON
        ]);
        if (!$response->getStatusCode() === 200){
            return '发送失败';
        }
        return '发送成功';
    }


    /**
     * 生成加密签名
     * @param string $appKey
     * @param int    $timestamp
     * @return string
     */
    protected function generateSignature(
        string $appKey,
        string $appSecret,
        int $timestamp
    ): string {
        // 1. 构建参数数组并排除空值
        $params = [
            'appKey'    => $appKey,
            'timestamp' => (string)$timestamp,  // 转为字符串确保类型一致
        ];

        // 2. 按参数名升序排序
//        ksort($params);

        // 3. 拼接参数名和参数值（关键修正）
        $message = '';
        foreach ($params as $key => $value) {
            // 如需跳过空值可加: if ($value !== '' && $value !== null)
            $message .= $key . $value;
        }

        // 4. HmacSHA256 加密（返回二进制）
        $hmac = hash_hmac('sha256', $message, $appSecret, true);

        // 5. Base64 编码
        $base64 = base64_encode($hmac);

        // 6. URLEncode
        return urlencode($base64);
    }
}