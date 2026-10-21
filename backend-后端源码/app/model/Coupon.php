<?php

namespace app\model;

use think\Model;

class Coupon extends Model
{
    protected  $table = 'zxjc_coupon';



    public function generateOutOrderCode($paymode=1,$depth=0){
        if($depth > 10){
            throw new \think\Exception('生成订单号失败：重试次数过多');
        }
        $str =  date('ymdHis').substr(strval(time()),-4).rand(10,99);
        switch ($paymode){
            case 1:
                $str = 'rewx'.$str;
                break;
            case 2:
                $str = 'rezf'.$str;
                break;
            default:
                $str = 'reqt'.$str;
                break;
        }
        $coupon=new Coupon();
        $coupon = $coupon->where('orderCode',$str)->find();
        if(empty( $coupon)){
            return $str;
        }else{
            return $this->generateOutOrderCode($paymode,$depth+1);
        }
    }
    public function generateCode($paymode=1,$depth=0){
        if($depth > 10){
            throw new \think\Exception('生成激活码失败：重试次数过多');
        }
        $str =  date('ymdHis').substr(strval(time()),-4).rand(10,99);
        $coupon=new Coupon();
        $coupon = $coupon->where('code',$str)->find();
        if(empty( $coupon)){
            return $str;
        }else{
            return $this->generateCode($paymode,$depth+1);
        }
    }

    /**
     * 生成订单退款号
     * @param int $paymode
     * @return string
     */
    public function generateOutRefundNo($paymode=1,$depth=0){
        if($depth > 10){
            throw new \think\Exception('生成退款单号失败：重试次数过多');
        }
        $str =  date('ymdHis').substr(strval(time()),-4).rand(10,99);
        switch ($paymode){
            case 1:
                $str = 'rewx'.$str;
                break;
            case 2:
                $str = 'rezf'.$str;
                break;
            default:
                $str = 'reqt'.$str;
                break;
        }
        $order = new Order();
        $order = $order->where('refundno',$str)->find();
        if(empty( $order)){
            return $str;
        }else{
            return $this->generateOutRefundNo($paymode,$depth+1);
        }

    }

}