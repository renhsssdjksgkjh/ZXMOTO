<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;
use think\facade\Env;

class SmsService
{
    /**
     * 锁车后发送短信通知用户
     * @param object $order 订单对象（需包含 id, phone, pid, lock_sort, expected_delivery_date）
     * @return bool
     */
    public static function sendLockSms($order): bool
    {
        // 获取商品名称
        $productName = Db::name('goods')->where('id', intval($order->pid))->value('name');
        if (empty($productName)) {
            $productName = '车辆';
        }

        $lockSort = $order->lock_sort;
        $expectedDate = $order->expected_delivery_date ?? '';

        // 构建短信内容
        $content = "尊敬的顾客您好，您订购的【{$productName}】车辆当前排序为第{$lockSort}台，预计发货时间为{$expectedDate}前。车辆到店，收到门店交车通知后请于7个工作日内到店提车，如未提车的，车辆将顺延交付给下一个客户，定金不退。如遇生产、物料、物流等因素影响，发货时间可能相应调整，实际以最终发货为准，感谢您的理解与支持！本说明最终解释权归重庆张雪机车销售有限公司所有。";

        // 记录短信日志
        $logId = Db::name('sms_log')->insertGetId([
            'oid' => $order->id,
            'phone' => $order->phone,
            'content' => $content,
            'status' => 0,
            'createtime' => date('Y-m-d H:i:s'),
        ]);

        // 调用阿里云短信SDK发送
        $sent = self::sendAliyunSms($order->phone, $productName, (string)$lockSort, $expectedDate);

        if ($sent) {
            Db::name('sms_log')->where('id', $logId)->update([
                'status' => 1,
                'send_time' => date('Y-m-d H:i:s'),
            ]);
            return true;
        }

        // 第一次失败，重试一次
        $sent = self::sendAliyunSms($order->phone, $productName, (string)$lockSort, $expectedDate);
        if ($sent) {
            Db::name('sms_log')->where('id', $logId)->update([
                'status' => 1,
                'send_time' => date('Y-m-d H:i:s'),
            ]);
            return true;
        }

        // 重试仍然失败
        Db::name('sms_log')->where('id', $logId)->update([
            'status' => 2,
            'fail_reason' => '发送失败，已重试1次',
        ]);
        return false;
    }

    /**
     * 调用阿里云短信API发送短信
     * @param string $phone
     * @param string $productName
     * @param string $sort
     * @param string $date
     * @return bool
     */
    private static function sendAliyunSms(string $phone, string $productName, string $sort, string $date): bool
    {
        try {
            $accessKeyId = Env::get('SMS.SMS_ACCESS_KEY_ID', Env::get('ALIBABA.ALIBABA_CLOUD_ACCESS_KEY_ID', ''));
            $accessKeySecret = Env::get('SMS.SMS_ACCESS_KEY_SECRET', Env::get('ALIBABA.ALIBABA_CLOUD_ACCESS_KEY_SECRET', ''));
            $signName = Env::get('SMS.SMS_SIGN_NAME', Env::get('ALIBABA.ALIBABA_CLOUD_SMS_LOGIN_SIGNNAME', '张雪机车'));
            $templateCode = Env::get('SMS.SMS_TEMPLATE_CODE', 'SMS_503610019');

            if (empty($accessKeyId) || empty($accessKeySecret)) {
                return false;
            }

            // 如果模板代码为空，说明短信模板尚未配置，跳过发送
            if (empty($templateCode)) {
                return false;
            }

            $config = new \Darabonba\OpenApi\Models\Config([
                'accessKeyId' => $accessKeyId,
                'accessKeySecret' => $accessKeySecret,
                'endpoint' => 'dysmsapi.aliyuncs.com',
            ]);

            $client = new \AlibabaCloud\SDK\Dysmsapi\V20170525\Dysmsapi($config);

            $request = new \AlibabaCloud\SDK\Dysmsapi\V20170525\Models\SendSmsRequest([
                'phoneNumbers' => $phone,
                'signName' => $signName,
                'templateCode' => $templateCode,
                'templateParam' => json_encode([
                    'carname' => $productName,
                    'orderNO' => $sort,
                    'deliverytime' => $date,
                ]),
            ]);

            $response = $client->sendSms($request);
            $body = $response->body;

            return isset($body->code) && $body->code === 'OK';
        } catch (\Exception $e) {
            // 记录异常但不阻塞主流程
            return false;
        }
    }
}
