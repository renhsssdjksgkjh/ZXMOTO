<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Store extends Model
{
    //

    protected  $table = 'zxjc_store';

    protected $append = ['url'];

    public function getUrlAttr($value,$data){
        $id = $this->imgsid;
        if($id != null){
            $url = new Source();
            $url = $url->where('status',1)->find(intval($id));
            if(!empty($url)){
                return $url->url;
            }
        }
        return "";
    }





}
