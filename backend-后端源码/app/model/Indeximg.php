<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Indeximg extends Model
{
    //

    protected  $table = 'zxjc_indeximg';

    protected $append = ['headimgurl'];

    public function getHeadimgurlAttr($value,$data){
        $single_imgsid = $this->getAttr('imgsid');
        if($single_imgsid != null){
            $source = new Source();
            $source = $source->where('status',1)->field('id,url,thumbnail,thumbwidth,thumbheight,fileurl,width,height,suffix')->find(intval($single_imgsid));
            if($source != ""){
                return $source['fileurl'];
                //return $source;
            }
        }
        return "";
    }


}
