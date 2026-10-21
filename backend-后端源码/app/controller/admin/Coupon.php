<?php

namespace app\controller\admin;

use app\BaseController;
//use app\controller\Qrcode;
use app\model\Qrcode;
use yfhelper\PayHelper;
use yfhelper\PayHelperCoupon;

class Coupon extends BaseController
{
    public function index(){

        return 'hello!';
    }

    //$keyword ID/订单号/退款号/用户ID/预留手机号/预留身份证号
    public function getOrderList($keyword = "",$goodId="",$code="",$status="",$page=1,$num=10){
        $map = [];

        $map_key = [];

        $coupon=new \app\model\Coupon();
        if ($goodId !==""){
            $map[]=['goodId','=',$goodId];
        }
        if ($code!==""){
            $map[]=['code','=',$code];
        }
        if($status !== ""){
            $map[] = ['status','=',$status];
        }
        $condition_map = [];
        if($keyword !== ""){
            $map_key[] = ['orderCode','like',"%$keyword%"];
            $map_key[] = ['id','like',"%$keyword%"];
            $map_key[] = ['userId','=',$keyword];
            $map_key[] = ['name','like',"%$keyword%"];
            $map_key[] = ['phone','=',$keyword];
            $map_key[] = ['idnumber','=',$keyword];
            foreach ($map_key as $condition){
                $tmp_map = $map;
                array_push($tmp_map,$condition);
                array_push($condition_map,$tmp_map);
            }
        }

        if(empty($condition_map)){
            //无关键词
            $data = $coupon->where($map);
        }else{
            //有关键词
            $data = $coupon->whereOr($condition_map);
        }
        $count = $data->count();
        $data = $data->limit(($page-1)*$num,$num)->select();
        $datas = [];
        foreach ($data as $k) {
            $product = \app\model\Product::where('id', intval($k['goodId']))->where('status', 1)->find();

            if ($product) {
                $k["goodName"] = $product->name;
            } else {
                $k["goodName"] = "商品不存在";
            }
            $datas[] = $k;
        }

//        $datas=[];
//            foreach ($data as $k){
//                $good=new \app\model\Product();
//               $good->where('id',intval($k['goodId']))->where('status',1)->find();
//                $k["goodName"]=$good->name;
//                $datas[]=$k;
//            }
        $this->success("查询订单信息列表成功！共".count($data)."条数据。(总计：$count 条数据)",[
            'data' => $datas,
            'count' => $count

        ],1);
    }

    public function getCouponGood(){
        $goods=new \app\model\Product();
        $cate=new \app\model\Productcate();
//        $cateId=$cate->where('catename',"核销券")->find()['id'];
        $data=$goods->where('type',4)->where('status',1)->select();
        $this->success("查询商品列表成功！",[
            'data' => $data,
        ],1);
    }

    public function getOrderById($id){
        $coupon=new \app\model\Coupon();
        $data=$coupon->find($id);
        $this->success("查询订单成功！",[
            'data' => $data,
        ],1);
    }
    public function upOrderById($id = "",$name="",$phone="",$status="",$idnumber=""){
        if ($id===""){
            $this->error("订单id不能为空",[],0);
        }

        $coupon=new \app\model\Coupon();
        $data=$coupon->find($id);
        $output_info = "";
//        $this->success('',[$data->payMoney]);
        if (empty($data)){
            $this->error("订单不存在",[],0);
        }
        if ($name!==""){
            $data->code=$name;
        }
        if ($phone!==""){
            $data->phone=$phone;
        }
        if ($idnumber!==""){
            $data->idnumber=$idnumber;
        }
        if ($status!==""){
            $status=intval($status);

            if ($status==5){

                if (intval($data['status'])!=0){
                    //发起退款
                    $flag = true;
                    //执行退款逻辑
                    if($data->orderCode != "" && $data->refundno == ""){
                        $data->refundno = $coupon->generateOutRefundNo(); //额外生成退款编号
                    }
                    $data->refundmoney=$data->payMoney;
                    //TODO 开始退款，此处为微信方面的退款逻辑 事务
                    //后续只需要验证微信支付的退款订单是否完全匹配此处status=7的退款订单即可
                    $pay = new PayHelperCoupon();
//                    $this->success('',[$data->paymoney,$data->refundmoney]);
                    $res = $pay->WeChatCouponRefund($data->payMoney,$data->refundmoney,$data->orderCode,$data->refundno);
//                    //TODO 解读res回复内容
                    if($res !== false){
                        //读取res内容
                        $output_info= json_encode($res);
                    }
                    $data['status']=$status;

                }else{
                    $this->success("该订单用户还未完成支付，无法退款",[$data['status']]);
                }
            }
            if ($status==2){

                    $data['status']=$status;


            }
            if ($status==3){
                if (intval($data['status'])==1){
                    //生成二维码
                    $rq=new \app\controller\Qrcode();
                    $data['url']=$rq->download('https://jcxcx.cqzxmoto.com/public/qrcode.html?code='.$data->code.'&name='.$data->name.'&phone='.$data->phone.'&state=1');
                }
                $data['status']=$status;
            }
            if ($status==4){
                $url= $data->url;
                if(file_exists($url)){
                    unlink($url);
                }
                $rq=new \app\controller\Qrcode();
                $data->url=$rq->download('https://jcxcx.cqzxmoto.com/public/qrcode.html?code='.$data->code.'&name='.$data->name.'&phone='.$data->phone.'&state=0');
                $data['status']=$status;
            }

        }

       $res= $coupon->where('id',$id)->update($data->toArray());

        if ($res){
            $this->success("修改成功",[
                $coupon->find($id),
                'massager' => $output_info
            ],1);
        }
    }

}