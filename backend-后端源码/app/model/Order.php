<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Order extends Model
{
    //订单表

    protected  $table = 'zxjc_order';


    //图片url，下单门店，门店属于经销商，下单时间，配置

    protected $append = ['url','model','store_name','store_company','store_phone','showprice','lock_sort_num','showsortnum','treatyimgs','colorname','versionname','additionnames','createtypename','remote','show_popup','expected_delivery_date_text','pay_sort'];

    public function getColornameAttr($value,$data){
        $priceid = $this->priceid;
        if($priceid != "" && is_numeric($priceid)){
            $price = new Productcateprice();
            $price = $price->find(intval($priceid));
            if(!empty($price)){
                return $price->getAttr('name');
            }
        }
        return "";
    }

    public function getVersionnameAttr($value,$data){
        $versionid = $this->versionid;
        if($versionid != "" && is_numeric($versionid)){
            $version = new Productversion();
            //$version->priceid = $this->priceid;
            $versionname = $version->find(intval($versionid));
            if(!empty($versionname)){
                return $versionname->getAttr('name');
            }
        }
        return "";
    }

//    public function getCreatetypeAttr($createtype)
//    {
//
//        if($createtype != "" && is_numeric(intval($createtype))){
//            $data=[
//                '1'     =>  '小程序内正常订单',
//                '2'     =>  '非正常类型导入订单'
//            ];
//            return $data[$createtype];
//        }
//        return "";
//    }

    public function getAdditionnamesAttr($value,$data){
        $additionids = $this->additionids;
        if($additionids != ""){
            $additon = new Productaddition();
            $additons = $additon->where('id','in',$additionids)->column('name');
            if(!empty($additons)){
                return implode(',',$additons);
            }
        }
        return "";
    }


    public function getModelAttr($value,$data){
        $priceid = $this->priceid;
        if($priceid != ""){
            //找到配置名称
            $price = new Productcateprice();
            $price_name = $price->where('status',1)->where('id',$priceid)->value('name');
            return $price_name;
        }
        return "";
    }



    public function getUrlAttr($value,$data){
        //找到订单隶属商品
        $priceid = $this->priceid;
        $order_img_thumbnail_url = "";
        if($priceid != ""){
            //找到这个配置的主图
            $price = new Productcateprice();
            $price_imgsid = $price->where('id',$priceid)->value('imgsid');
            if($price_imgsid != ""){
                $price_img = new Source();
                $price_img = $price_img->where('status',1)->find(intval($price_imgsid));
                if($price_img != ""){
                    $price_img_url = $price_img->url;
                    $order_img_thumbnail_url = $price_img_url;
                }
            }
        }

        if($order_img_thumbnail_url === ""){
            //找到商品的图
            $product = new Product();
            $product =  $product->find(intval($this->pid));
            if($product != ""){
                $product_imgsid = $product->imgsid;
                //取出图片的第一张
                $product_imgsid_arr = explode(',',$product_imgsid);
                if($product_imgsid_arr!=false){
                    $product_first_imgsid = $product_imgsid_arr[0];
                    //以当前商品主图（非子配置分类的图）为订单的图
                    $order_img = new Source();
                    $order_img = $order_img->where('status',1)->find(intval($product_first_imgsid));
                    if($order_img!=""){
                        $price_img_url = $order_img->url;
                        $order_img_thumbnail_url = $price_img_url;
                    }
                }
            }


        }
        return $order_img_thumbnail_url;
    }


    public function getStoreNameAttr($value,$data){
        $storeid = $this->storeid;
        $store = new Store();
        $storename =$store->where('id',$storeid)->where('status',"<>",0)->value('name');
        return $storename;
    }


    public function getStoreCompanyAttr($value,$data){
        $storeid = $this->storeid;
        $store = new Store();
        $company =$store->where('id',$storeid)->where('status',"<>",0)->value('company');
        return $company;
    }

    public function getStorePhoneAttr($value,$data){
        $storeid = $this->storeid;
        $store = new Store();
        $tel =$store->where('id',$storeid)->where('status',"<>",0)->value('phone');
        return $tel;
    }

    public function getShowpriceAttr($value,$data){
        $pid = $this->pid;
        $product = new Product();
        $showprice = $product->where('id',$pid)->value('showprice');
        return $showprice;
    }

    public function getShowsortnumAttr($value,$data){
        $pid = $this->pid;
        $product = new Product();
        $showsortnum = $product->where('id',$pid)->value('showsortnum');
        return $showsortnum;
    }

    public function getShowPopupAttr($value,$data){
        $pid = $this->pid;
        $product = new Product();
        $show_popup = $product->where('id',$pid)->value('show_popup');
        return $show_popup ? 1 : 0;
    }

    public function getExpectedDeliveryDateTextAttr($value,$data){
        // 如果订单已锁车且有lock_sort，自动计算预计发货时间
        $lockSort = $this->getData('lock_sort');
        if(empty($lockSort)){
            return $this->getData('expected_delivery_date') ?? '';
        }
        $pid = intval($this->pid);
        $product = new Product();
        $productName = $product->where('id',$pid)->value('name');
        if($productName){
            return \app\service\DeliveryRule::getExpectedDeliveryDate($productName, intval($lockSort), $pid);
        }
        return '';
    }


    public function getPaySortAttr($value,$data){
        // 计算支付后预估排序号：同商品已锁车数 + 当前订单在未锁车已付款订单中的位置
        $pid = $this->pid;
        $paytime = $this->getData('paytime');
        if(empty($pid) || empty($paytime)){
            return 0;
        }
        // 已锁车的订单数
        $lockedCount = \think\facade\Db::name('order')
            ->where('pid', $pid)
            ->where('lock_sort', '>', 0)
            ->count();
        // 在未锁车已付款订单中，paytime早于或等于当前订单的数量
        $paidBeforeCount = \think\facade\Db::name('order')
            ->where('pid', $pid)
            ->where(function($query){
                $query->where('lock_sort', 0)->whereOr('lock_sort', null);
            })
            ->whereIn('status', [2, 3, 4])
            ->where('paytime', '<=', $paytime)
            ->count();
        return $lockedCount + $paidBeforeCount;
    }

    public function getTreatyimgsAttr($value,$data){
        $treatysids = $this->treatysids;
        if($treatysids != ""){
            $img = new Source();
            $imgs = $img->where('status',1)->where('id','in',$treatysids)->field('id,url,thumbnail,thumbwidth,thumbheight,fileurl,width,height,suffix')->select();
            return $imgs;
        }else{
            return [];
        }
    }




    /**
     * 生成订单退款号
     * @param int $paymode
     * @return string
     */
    public function generateOutRefundNo($paymode=1,$depth=0){
        if($depth > 20){
            throw new Exception('生成退款单号失败：重试次数过多');
        }
        
        $str =  date('ymdHis').substr(strval(time()),-4).rand(1000,9999);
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


    /**
     * 生成订单号
     * @param int $paymode
     * @return string
     */
    public function generateOutTradeNo($paymode=1,$depth=0){
        if($depth > 20){
            throw new Exception('生成订单号失败：重试次数过多');
        }
        $str =  date('ymdHis').substr(strval(time()),-4).rand(1000,9999);
        switch ($paymode){
            case 1:
                $str = 'zxwx'.$str;
                break;
            case 2:
                $str = 'zxzf'.$str;
                break;
            default:
                $str = 'zxqt'.$str;
                break;
        }

        $order = new Order();
        $order = $order->where('orderno',$str)->find();
        if(empty( $order)){
            return $str;
        }else{
            return $this->generateOutTradeNo($paymode,$depth+1);
        }
    }











}
