<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Role extends Model
{
    //

    protected  $table = 'zxjc_role';

    protected $append = ['powerdata'];

    public function getPowerdataAttr($value,$data){
        $powerlist = $this->getAttr('powerlist');
        $power = new Power();
        $powers = $power->where('id','in',$powerlist)->where('status',1)->select();
        return $powers;
    }



}
