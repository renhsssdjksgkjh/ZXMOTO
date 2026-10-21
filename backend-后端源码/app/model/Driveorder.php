<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Driveorder extends Model
{
    //

    protected  $table = 'zxjc_driveorder';

    protected $append = ['store_name'];

    public function getStoreNameAttr($value,$data){
        $storeid = $this->storeid;
        $store = new Store();
        $storename =$store->where('id',$storeid)->where('status',"<>",0)->value('name');
        return $storename;
    }




}
