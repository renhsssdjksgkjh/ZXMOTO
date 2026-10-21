<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;
use yfhelper\PayHelper;


class RefundPay extends Command
{


    protected function configure()
    {
        $this->setName('refund:pay')
            ->setDescription("更新退款信息");
    }
    protected function execute(Input $input, Output $output)
    {
        if (!defined('ROOT_PATH')) {
            define('ROOT_PATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
        }


//        $rootPath = app()->getRootPath();
        $output->writeln('开始同步订单...');
        $payHelper = new PayHelper();
        $batchSize = 20; // 小批量，防止阻塞
        $page=1;
        while (true){
            $order = Db::name('order')
                ->where('status', 7)
                ->order('id', 'asc')
                ->page($page, $batchSize)
                ->select()
                ->toArray();
            if (empty($order)){
                break;
            }
            foreach ($order as $v){
                $resData = $payHelper->getOrderStatus($v['orderno']);
                if ($resData['status'] !== false) {
                    $this_order = new \app\model\Order();
                    if (isset($resData['openid']) && $resData['openid'] != "") {
                        if ($resData['tradestate']=="REFUND"){
                            $this_order->where('id',$v['id'])->update(['status'=>9]);
                        }elseif ($resData['tradestate']=="SUCCESS"){
                            $refundno=$this_order->generateOutRefundNo();
                            $payHelper->WeChatRefund($v['paymoney'],$v['refundmoney'],$v['orderno'],$refundno);
                            Db::name('order')
                                ->where('id', $v['id'])->update(['refundno'=>$refundno]);
                        }
                    }
                }
            }

            $page++;

            if ($page % 10 == 0) {
                gc_collect_cycles();
            }

        }
        $output->writeln('订单同步完成');

    }

}