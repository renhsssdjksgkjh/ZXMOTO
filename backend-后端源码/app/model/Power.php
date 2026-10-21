<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Power extends Model
{
    //

    protected  $table = 'zxjc_power';

    protected $append = ['cate'];

    public function getCateAttr($value,$data){
        $cid = $this->getAttr('cateid');
        $powercate = new Powercate();
        $powercate = $powercate->find(intval($cid));
        if(empty($powercate)){
            return "";
        }else{
            return $powercate->cate;
        }
    }



}
