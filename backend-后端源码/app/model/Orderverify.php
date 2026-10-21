<?php

namespace app\model;

use think\Model;

class Orderverify extends Model
{

    protected  $table = 'zxjc_orderverify';

//    public function getTypeAttr(int $name)
//    {
//        $data=[0=>'已驳回',   1=>'已通过', 2=>'待审核'];
//        return $data[$name];
//    }
    public function getOrderMsgAttr(int $id)
    {
        $order= new Order();
        $orderMsg=$order->where('id',$id)->select();
        return $orderMsg;
    }

    public function getTreatysidsAttr($treatysids)
    {
        if ($treatysids === null) {
            return [];
        }
        $intArray = array_map('intval', explode(',', $treatysids));
        $source=new Source();
        $data=[];
       foreach ($intArray as $value){
        $msg=$source->where('id',$value)->field("id,url")->find();
           if ($msg) {
               $data[] = $msg; // 添加到结果数组
           }
       }
        return $data;
    }

    public function getSidAttr(int $sid)
    {
        $store=new Store();
        return $store->where('id',$sid)->field('id,name')->select();
    }

}