<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Productversion extends Model
{
    //商品规格价目表

    protected  $table = 'zxjc_goods_version';


    protected $append = ['img','priceid'];

    public function setPriceidAttr($value)
    {
        if($value != "" && is_numeric($value)){

            $pricekv = $this->getAttr('pricekv');
            $kv = json_decode($pricekv);


            foreach ($kv as $item){
                if($item->priceid === $value){
                    $this->setAttr('sid',$item->sid);
                }
            }
            return $value;
        }else{
            return $value;
        }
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





/*
    public function getPricekvimgsAttr($value,$data){
        $single_imgsid = $this->getAttr('pricekvsids');
        if($single_imgsid != null){
            $source = new Source();
            $source = $source
                ->where('id','in',$single_imgsid)
                ->where('status',1)->field('id,url,thumbnail,thumbwidth,thumbheight,fileurl,width,height,suffix')
                ->select();
            return $source;
        }
        return [];
    }

    public function getPricekvjsonAttr($value,$data){
        $pricekv = $this->getAttr('pricekv');
        $pricekv = json_decode($pricekv);
        return $pricekv;
    }

*/


}
