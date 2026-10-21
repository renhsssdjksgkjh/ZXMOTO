<?php

//namespace app\command;
//
//use think\console\Command;
//use think\console\Input;
//use think\console\Output;
//use think\facade\Db;
//
//class CreattimeUp extends Command
//{
//    protected function configure()
//    {
//        $this->setName("creattime:up")
//            ->setDescription("Update status to 0 for records older than 7 days");
//    }
//    protected function execute(Input $input, Output $output)
//    {
//        $table="order";
//        $statusField = 'status';
//        $createTimeField = 'createtime';
//        $batchSize = 100;
//        $sleepTime = 1;         //间隔时间
//        // 计算7天前的日期时间
//        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));
//        $total = Db::name($table)
//            ->where($statusField, 1)
//            ->where($createTimeField, '<', $sevenDaysAgo)
//            ->count();
//        if (!$total) {
//            $output->writeln("No records need update");
//            return;
//        }
//        $page = 1;
//        $totalPages = ceil($total / $batchSize);
//        $updated = 0;
//        while ($page <= $totalPages) {
//            // 获取当前批次ID
//            $ids = Db::name($table)
//                ->where($statusField, 1)
//                ->where($createTimeField, '<', $sevenDaysAgo)
//                ->order($createTimeField, 'ASC')
//                ->page($page, $batchSize)
//                ->column('id');
//            if (empty($ids)) {
//                break;
//            }
//
//            // 更新状态
//            $result = Db::name($table)
//                ->where('id', 'in', $ids)
//                ->update([$statusField => 5]);
//
//            $updated += $result;
//
//
//            $page++;
//
//            // 批次间隔
//            if ($page <= $totalPages) {
//                sleep($sleepTime);
//            }
//
//        }
//        $output->writeln("Completed! Total updated: {$updated} records");
//    }
//}


namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

class CreattimeUp extends Command
{
    protected function configure()
    {
        $this->setName("creattime:up")
            ->setDescription("Update status to 0 for records older than 7 days");
    }

    protected function execute(Input $input, Output $output)
    {
        $table = "order";
        $statusField = 'status';
        $createTimeField = 'createtime';
        $batchSize = 20; // 小批量，防止阻塞
        $sleepTime = 2;  // 每批间隔，单位秒
        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

        $lastId = 0;
        $updated = 0;

        while (true) {
            // 查询当前批次的订单（需要priceid来恢复库存）
            $orders = Db::name($table)
                ->where($statusField, 1)
                ->where($createTimeField, '<', $sevenDaysAgo)
                ->where('id', '>', $lastId)
                ->order('id', 'asc')
                ->limit($batchSize)
                ->field('id,pid,priceid')
                ->select();

            if (empty($orders)) {
                break;
            }

            $ids = [];
            foreach ($orders as $order) {
                $ids[] = $order['id'];

                // 恢复SKU库存（如果有库存管理）
                if (!empty($order['priceid'])) {
                    $priceInfo = Db::name('goods_price')->where('id', intval($order['priceid']))->find();
                    if ($priceInfo && $priceInfo['stock'] !== null) {
                        Db::name('goods_price')->where('id', intval($order['priceid']))->inc('stock', 1)->update();
                        // 同步恢复商品总库存
                        if (!empty($order['pid'])) {
                            $goodsStock = Db::name('goods')->where('id', intval($order['pid']))->value('stock');
                            if ($goodsStock !== null) {
                                Db::name('goods')->where('id', intval($order['pid']))->inc('stock', 1)->update();
                            }
                        }
                    }
                }
            }

            // 批量更新订单状态
            $result = Db::name($table)
                ->where('id', 'in', $ids)
                ->update([
                    $statusField => 5,
                    'closetime'  => date("Y-m-d H:i:s", strtotime('now')),
                    'remote'     => 0
                ]);

            $updated += $result;
            $lastId = max($ids);

            // 间隔，防止阻塞
            sleep($sleepTime);
        }

        $output->writeln("Completed! Total updated: {$updated} records");
    }
}