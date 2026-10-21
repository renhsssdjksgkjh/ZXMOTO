<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Productaddition extends Model
{
    //商品规格价目表

    protected  $table = 'zxjc_goods_addition';

    protected $append = ['cate','img'];

    public function getCateAttr($value,$data){
        $cateid = $this->getAttr('cateid');
        if($cateid != ""){
            $paddcate = new Productadditioncate();
            $paddcate = $paddcate->find(intval($cateid));
            if(!empty($paddcate)){
                return $paddcate['name'];
            }
        }
        return "";
    }

    public function getImgAttr($value,$data){
        $single_imgsid = $this->getAttr('sid');
        if($single_imgsid != null){
            $source = new Source();
            $source = $source->where('status',1)->field('id,url,thumbnail,thumbwidth,thumbheight,fileurl,width,height,suffix')->find(intval($single_imgsid));
            if($source != ""){
                return $source;
            }
        }
        return [];
    }





}
