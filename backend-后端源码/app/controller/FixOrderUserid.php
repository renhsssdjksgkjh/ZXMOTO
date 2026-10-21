<?php
namespace app\controller;

use app\BaseController;
use think\facade\Db;
use yfhelper\PayHelper;

class FixOrderUserid extends BaseController
{
    /**
     * 修复订单userid
     * 查询今天9:30以来状态为2,3,5的订单，通过微信查询真实openid，比对并修正userid
     */
    public function run($page = 1, $num = 50)
    {
        set_time_limit(0);

        $page = intval($page) > 0 ? intval($page) : 1;
        $num = intval($num) > 0 ? intval($num) : 50;

        $startTime = date('Y-m-d') . ' 09:30:00';
        $now = date('Y-m-d H:i:s');

        // 查询总数
        $totalAll = Db::name('order')
            ->where('status', 'in', [2, 3, 5])
            ->where('createtime', '>=', $startTime)
            ->where('createtime', '<=', $now)
            ->count();

        // 分页查询订单
        $orders = Db::name('order')
            ->where('status', 'in', [2, 3, 5])
            ->where('createtime', '>=', $startTime)
            ->where('createtime', '<=', $now)
            ->field('id, orderno, userid, openid, status, nickname, phone')
            ->limit(($page - 1) * $num, $num)
            ->select()
            ->toArray();

        $totalCount = count($orders);
        $totalPages = ceil($totalAll / $num);
        $fixedRecords = [];
        $skipCount = 0;
        $matchCount = 0;
        $errorCount = 0;
        $logs = [];

        $logs[] = "=== 订单userid修复脚本 ===";
        $logs[] = "查询时间范围: {$startTime} ~ {$now}";
        $logs[] = "查询状态: 2(已支付), 3(已锁车), 5(订单关闭)";
        $logs[] = "总订单数: {$totalAll}, 当前第{$page}页, 每页{$num}条, 共{$totalPages}页, 本页{$totalCount}条";

        if ($totalCount == 0) {
            return json(['code' => 200, 'msg' => '没有需要处理的订单', 'data' => []]);
        }

        foreach ($orders as $index => $order) {
            $num = $index + 1;

            // 调用微信查询订单
            $payHelper = new PayHelper();
            $resData = $payHelper->getOrderStatus($order['orderno']);

            // 判断是否查到信息
            if ($resData['status'] !== true || !isset($resData['openid']) || $resData['openid'] == "") {
                $logs[] = "[{$num}/{$totalCount}] 订单号:{$order['orderno']} (ID:{$order['id']}) → 未从微信端查到信息，跳过";
                $skipCount++;
                continue;
            }

            $wxOpenid = $resData['openid'];

            // 通过openid查询用户
            $user = Db::name('user')->where('openid', $wxOpenid)->field('id, openid, phone, nickname')->find();

            if (empty($user)) {
                $logs[] = "[{$num}/{$totalCount}] 订单号:{$order['orderno']} (ID:{$order['id']}) → openid({$wxOpenid})在用户表中未找到对应用户，跳过";
                $errorCount++;
                continue;
            }

            $realUserId = $user['id'];

            // 比对userid
            if (intval($order['userid']) === intval($realUserId)) {
                
                $matchCount++;
                continue;
            }

            // userid不一致，记录问题订单
            $oldUserId = $order['userid'];

            $record = [
                'order_id' => $order['id'],
                'orderno' => $order['orderno'],
                'status' => $order['status'],
                'old_userid' => $oldUserId,
                'correct_userid' => $realUserId,
                'wx_openid' => $wxOpenid,
                'order_phone' => $order['phone'],
                'order_nickname' => $order['nickname'],
                'user_phone' => $user['phone'],
                'user_nickname' => $user['nickname'],
            ];
            $fixedRecords[] = $record;

            $logs[] = "[{$num}/{$totalCount}] 订单号:{$order['orderno']} (ID:{$order['id']}) → userid不一致! 当前: {$oldUserId}, 正确: {$realUserId} (openid: {$wxOpenid})";
        }

        return json([
            'code' => 200,
            'msg' => '执行完毕',
            'data' => [
                'total_all' => $totalAll,
                'page' => $page,
                'num' => $num,
                'total_pages' => $totalPages,
                'current_count' => $totalCount,
                'skip' => $skipCount,
                'match' => $matchCount,
                'error' => $errorCount,
                'problem_count' => count($fixedRecords),
                'problem_records' => $fixedRecords,
                'logs' => $logs,
            ]
        ]);
    }
}
