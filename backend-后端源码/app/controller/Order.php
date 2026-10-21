<?php
namespace app\controller;

use app\BaseController;
use app\model\Notify;
//use think\Db;
use app\model\Productcateprice;
use think\Exception;
use think\facade\Db;
use yfhelper\PayHelper;

class Order extends BaseController
{
        // 控制器中间件：只对当前控制器生效
//    protected $middleware = [
//        \app\middleware\CheckMiniAppToken::class  => ['only' => ['getOrderList','getOrderInfoByOid','createOrder','payOrderByOid','refundApplyByOid','lockorder','cancelOrderByOid','updateOrderInfo']]
//    ];

    protected $middleware = [
        \app\middleware\CheckMiniAppToken::class  => ['only' => ['getOrderList','getOrderInfoByOid','createOrder','payOrderByOid','refundApplyByOid','lockorder','cancelOrderByOid','updateOrderInfo','getDeliveryPopupInfo']]  //
    ];
    
    
    public function index()
    {

        return 'hello order!';
    }


    /**
     * 校验支付回调信息，支付成功则更新Join表报名状态(仅微信平台调用)
     */
    public function dealWeChatNotify(){
        //获取返回的xml
        $testxml = file_get_contents("php://input");
        $xml = simplexml_load_string($testxml, 'SimpleXMLElement', LIBXML_NOCDATA);
        $jsonxml = json_decode(json_encode($xml), true);
        $info = [];//复制一份JSON数据进行处理和存储
        foreach ($jsonxml as $k => $v){
            $info[$k] = $v;
        }
        if(isset($info['result_code'])&& isset($info['return_code']) && $info['result_code']=="SUCCESS" && $info['return_code']=="SUCCESS"){
            //验签名
            $payHelper = new PayHelper();
            $isRight = $payHelper->dealWeChatNotify($info);
            if($isRight){
                //支付成功:验证签名成功的回调
                //幂等性检查：如果该订单号已有成功回调记录，直接返回成功
                $existNotify = (new Notify())->where('outtradeno', $info['out_trade_no'])->where('paymode', 1)->find();
                if(!empty($existNotify)){
                    echo '<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>';
                    return;
                }
                //开始处理数据
                $notify = new  Notify();
                $notify->insert([
                    'info' => json_encode($info),
                    'outtradeno' => $info['out_trade_no'],
                    'paymode' => 1
                ]);
                //执行处理逻辑
                //{"appid":"wxe77f205afa5296d0","attach":"\u5145\u503c","bank_type":"ABC_CREDIT","cash_fee":"100","fee_type":"CNY",
                //"is_subscribe":"N","mch_id":"1520138181","nonce_str":"1cwp8076oqnnjt67d34xc2zg60wxas2z",
                //"openid":"oLy-H6xTfFPmE5z1M3ZoeLD9Hbk0","out_trade_no":"zxwx25021619241705057","result_code":"SUCCESS",
                //"return_code":"SUCCESS","sign":"28D227CB231F79EC9041E7F7B85A613D","time_end":"20250216192449",
                //"total_fee":"100","trade_type":"JSAPI","transaction_id":"4200002569202502168092556797"}



                $order_model = new \app\model\Order();
                $order = $order_model->where('orderno', $info['out_trade_no'])->where('status',1)->find();
                //   $order = $order_model->where('orderno', $info['out_trade_no'])->where('status','in','1,5')->find();

                if($order != ""){
                    $order->status = 2;
                    $timestamp = time(); // 获取当前时间戳
                    $datetime_string = date("Y-m-d H:i:s", $timestamp); // 将时间戳转换为日期时间字符串
                    $order->updatetime = $datetime_string;
                    $order->paytime = $datetime_string;
                    $order->remote=0;
                    $order->save();

                }else{
                    $orderClosed = $order_model->where('orderno', $info['out_trade_no'])->where('status',5)->find();
                    $user_model=new \app\model\User();

                    $orderUser=$order_model->where('orderno', $info['out_trade_no'])->find();
                    $user=$user_model->find(intval($orderUser->uid));
                    $data=[
                        'orderno'   =>  $info['out_trade_no'],
                        'payOpenid' =>  $info['openid'],
                        'status'    =>  $orderUser->status,
                        'useropenid'=>  $user->openid
                    ];
                    Db::name('err_order')->insert($data);

                    if ($orderClosed !=''){
                        $order->status = 2;
                        $timestamp = time(); // 获取当前时间戳
                        $datetime_string = date("Y-m-d H:i:s", $timestamp); // 将时间戳转换为日期时间字符串
                        $order->updatetime = $datetime_string;
                        $order->paytime = $datetime_string;
                        $order->remote=0;
                        $order->save();
                    }
                }
            }
        }else{
            $notify_model5 = new  Notify();
            $notify_model5->info = "wx:回调问题".$info['result_code'];
            $notify_model5->save();
        }
        echo '<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>';
    }





    /**
     * 处理退款到账回调
     */
    public function dealWeChatRefundNotify(){
        //获取返回的xml
        $testxml = file_get_contents("php://input");
        //得到json对象
        $jsonxml = json_decode(json_encode(simplexml_load_string($testxml, 'SimpleXMLElement', LIBXML_NOCDATA)));
        $info = [];//复制一份JSON数据进行处理和存储
        foreach ($jsonxml as $k => $v){
            $info[$k] = $v;
        }
        if(isset($info['return_code']) && $info['return_code']=="SUCCESS"){
            //得到解密后的退款提醒
            $payHelper = new PayHelper();
            $refund_info = $payHelper->dealWeChatRefundNotify($info);
            if(isset($refund_info['out_refund_no']) && isset($refund_info['out_trade_no'])){
                //回调通过验证
                $out_trade_no = $refund_info['out_trade_no'];//订单号
                $out_refund_no = $refund_info['out_refund_no'];//退款号

                $notify = new Notify();
                $notify->insert([
                    'info' => json_encode($refund_info),
                    'outtradeno' => $out_trade_no,
                    'paymode' => 2 //退款
                ]);

                if(isset($refund_info['refund_status']) && $refund_info['refund_status'] == "SUCCESS" ){
                    //退款成功
                    $finishtime = $refund_info['success_time'];

                    //继续完成订单逻辑
                    $order = new \app\model\Order();
                    $order = $order->where('status',7)->where('refundno',$out_refund_no)->find();
                    if($order == ""){
                        //TODO 记录错误
                        echo '<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>';
                        return;
                    }

                    Db::startTrans();
                    try{
                        $order->refundtime = $finishtime;
                        $order->status = 9 ;//退款到账
                        $order->remote=0;
                        // $order->lock_time=null;
                        // $order->lock_sort=null;
                        // $order->expected_delivery_date=null;
                        // $order->sortnum=0;
                        // 恢复SKU库存（如果有库存管理）
                        /*
                        if($order->priceid){
                            $priceInfo = Db::name('goods_price')->where('id', intval($order->priceid))->find();
                            if($priceInfo && $priceInfo['stock'] !== null){
                                Db::name('goods_price')->where('id', intval($order->priceid))->inc('stock', 1)->update();
                                // 同步恢复商品总库存
                                if($order->pid){
                                    $goodsStock = Db::name('goods')->where('id', intval($order->pid))->value('stock');
                                    if($goodsStock !== null){
                                        Db::name('goods')->where('id', intval($order->pid))->inc('stock', 1)->update();
                                    }
                                }
                            }
                        }*/

                        $order->save();
                        Db::commit();
                    }catch(\Exception $e){
                        Db::rollback();
                        // 记录退款处理异常，便于排查
                        $notify_err = new Notify();
                        $notify_err->insert([
                            'info' => json_encode(['error' => $e->getMessage(), 'out_refund_no' => $out_refund_no]),
                            'outtradeno' => $out_trade_no,
                            'paymode' => 3 // 3=退款处理异常
                        ]);
                    }

                }else{
                    //退款失败，记录异常

                }
            }else{
                //记录异常

            }
        }
        echo '<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>';


    }



    /**
     * 获取购车订单列表
     * @param $id
     */
    public function getOrderList($id){
         $headers = getallheaders();
        if(isset($headers['Request-Uid']) &&  $headers['Request-Uid']!=$id){
            $this->error('非法请求！',null,401);
        }
        
        $now = time();

        //(1)过时的待支付订单会被主动关闭
        $delay_nopay_order = new \app\model\Order();
        $delay_nopay_order->where('status',1)
            ->where('createtime','<',date("Y-m-d H:i:s", strtotime('- 16 minutes',$now)))
            ->update([
                'status' => 5,
                'closetime' => date("Y-m-d H:i:s", strtotime('now',$now))
            ]);
        //todo:定时检测没有从微信端获取数据的订单且状态为关单状态5的订单 是否存在已支付现象


        //(2)过时没锁车的已支付的订单会被主动锁车，并生成排名
        $delay_nolock_order = new \app\model\Order();
        $nolock_orders_ids = $delay_nolock_order->where('status',2)
            ->where('createtime','<',date("Y-m-d H:i:s", strtotime('- 1 days',$now)))
            ->field('id,pid')
            ->select();


        foreach ($nolock_orders_ids as $oid){
            Db::startTrans();
            try {
                //自动为已经锁车完成但没有获得排名的生成排名
                $current_sortnum = $delay_nolock_order->where('status',3)->where('pid',$oid->pid)->max('sortnum');

                // 生成同商品lock_sort（悲观锁防并发）
                $maxLockSort = Db::name('order')->where('pid', $oid->pid)->lock(true)->max('lock_sort');
                $newLockSort = ($maxLockSort ? $maxLockSort : 0) + 1;

                // 获取商品名称用于计算预计发货时间
                $goodsId = intval($oid->pid);
                $productName = Db::name('goods')->where('id', $goodsId)->value('name');
                $expectedDate = '';
                if($productName){
                    $expectedDate = \app\service\DeliveryRule::getExpectedDeliveryDate($productName, $newLockSort, $goodsId);
                }

                $delay_nolock_order->where('id',$oid->id)->update([
                    'status' => 3,
                    'locktime' => date("Y-m-d H:i:s", strtotime('now')),
                    'sortnum' => $current_sortnum+1,
                    'lock_sort' => $newLockSort,
                    'lock_time' => date("Y-m-d H:i:s"),
                    'expected_delivery_date' => $expectedDate !== '' ? $expectedDate : null,
                    'remote'    =>  0
                ]);
                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                continue;
            }

            // 商品开启弹窗时才发送短信
            $showPopup = Db::name('goods')->where('id', intval($oid->pid))->value('show_popup');
            if ($showPopup) {
                try {
                    $orderObj = Db::name('order')->where('id', $oid->id)->find();
                    if($orderObj && !empty($orderObj['phone'])){
                        $orderModel = new \app\model\Order();
                        $orderModel = $orderModel->find($oid->id);
                        \app\service\SmsService::sendLockSms($orderModel);
                    }
                } catch (\Exception $e) {
                    // 短信失败不阻塞
                }
            }
        }

        $data = [];
        $order = new \app\model\Order();
        $data =  $order->where('userid',$id)->order('createtime','desc')->select();
        // 小程序列表页只需要4个追加属性，减少不必要的数据库查询
        $data->each(function($item) {
            $item->append(['url', 'model', 'store_name', 'showprice', 'show_popup']);
        });
        $coupon=new \app\model\Coupon();
        $couponDate=$coupon->where('userId',$id)->order('createtime','desc')->select();
//        if (!empty($couponDate)){
            foreach ($couponDate as $k){
                $k['money']=$k['payMoney'];
                $k['paymoney']=$k['payMoney'];
                $k['store_name']=$k['storeName'];
                $k['orderno']=$k['orderCode'];
                $goods=new \app\model\Product();
                $goodData=$goods->find($k['goodId']);
                $k['showprice']=$goodData ? $goodData->showprice : '';
                $k['goodInfo']=$goodData ? $goodData->info : '';
//            $k['money']=$k['payMoney'];
//            $k['coupon']=1;
                $data->push($k);
            }
//        }

        $this->success("获取购车订单列表成功！,共拉取到".count($data)."条数据。",[
            'data' => $data,
            'count' => count($data)
        ],1);
    }



    /**
     * 获取某购车订单详细信息
     * @param $oid
     */
    public function getOrderInfoByOid($oid){
        $data = [];
        $order = new \app\model\Order();
        $data = $order->where('id',$oid)->find();
        $headers = getallheaders();
        if(isset($headers['Request-Uid']) && !empty($data) &&  $headers['Request-Uid']!= $data->userid){
            $this->error('非法请求！',null,401);
        }
        
        $this->success("请求成功！",$data,1);
    }



    /**
     * 购买产品，返回预支付ID
     * @param int $id
     * @param int $storeid
     * @param int $pid
     * @param null|int $priceid 类型价格id（若有则填写）
     * @param null|int $vid 版本id（若有则填写）
     * @param null|int|string $addids 添加件（如轮毂） ids 多个用,分开
     * @param string $name
     * @param int $money
     * @param int $paymoney
     *  @param string $idnumber
     * @param string $otherinfo
     * @param string $nickname
     * @param string $phone
     */
//    public function createOrder($id,$storeid,$pid,$priceid=null,$vid=null,$addids="",$name="",$money=0,$paymoney=0,$idnumber="",$otherinfo="",$nickname="",$phone=""){
//        // 校验商品是否需要颜色和版本
//        $productInfo = Db::name('goods')->where('id', $pid)->find();
//
//        if (empty($priceid)){
//            $this->error("提交失败，请重新提交", null, 403);
//        }
//
//        if(!empty($productInfo)){
//            // 检查商品是否有颜色配置
//            $colorCount = Db::name('goods_price')->where('gid', $pid)->where('status', 1)->count();
//            if($colorCount > 0 && empty($priceid)){
//                $this->error('请选择颜色', null, 403);
//            }
//            // 检查所选颜色是否有版本配置
//            if(!empty($priceid)){
//                $colorInfo = Db::name('goods_price')->where('id', $priceid)->where('status', 1)->find();
//                if(!empty($colorInfo) && !empty($colorInfo['versionids'])){
//                    if(empty($vid)){
//                        $this->error('请选择版本', null, 403);
//                    }
//                }
//            }
//        }
//
//        // 参数校验前置，避免扣库存后才发现参数无效
//        if($paymoney == 0){
//            $this->error('paymoney应该大于0。',null,403);
//        }
//
//        $user = new \app\model\User();
//        $user = $user->find(intval($id));
//        if(empty($user) || empty($user->openid)){
//            $this->error('未找到用户，请检查用户信息且保证openid有值。',null,402);
//        }
//
//        $order = new  \app\model\Order();
//        $order->userid = $id;
//        $order->storeid = $storeid;
//        $order->pid = $pid;
//        if($priceid != null){
//            $order->priceid = $priceid;
//        }
//        if($vid != null){
//            $order->versionid = $vid;
//        }
//        if($addids != null){
//            $order->additionids = $addids;
//        }
//
//        $order->orderno = $order->generateOutTradeNo();
//        $order->name = $name;
//        $order->money = $money;
//        $order->paymoney = $paymoney;
//        $order->otherinfo = $otherinfo;
//        $order->nickname = $nickname;
//        $order->phone = $phone;
//        $order->have_get_score = 0;
//        $order->status = 1;
//        $order->idnumber = $idnumber;
//        $order->ip = $this->request->ip();
//
//        // 使用事务包裹库存扣减+订单创建+预支付
//        Db::startTrans();
//        try {
//            // 库存校验和原子扣减
//            $skuStockDeducted = false;
//            if($priceid != null){
//                $priceInfo = Db::name('goods_price')->where('id', intval($priceid))->find();
//
//                if($priceInfo && $priceInfo['stock'] !== null){
//                    $decResult = Db::name('goods_price')
//                        ->where('id', intval($priceid))
//                        ->where('stock', '>', 0)
//                        ->dec('stock', 1)
//                        ->update();
//                    if($decResult === 0){
//                        Db::rollback();
//                        $this->error('该颜色已售罄，无法下单。',null,406);
//                    }
//                    $skuStockDeducted = true;
//                    Db::name('goods')
//                        ->where('id', intval($pid))
//                        ->where('stock', '>', 0)
//                        ->dec('stock', 1)
//                        ->update();
//                }
//            }
//            if(!$skuStockDeducted){
//                $goodsStock = Db::name('goods')->where('id', intval($pid))->value('stock');
//                if($goodsStock !== null){
//                    $decResult = Db::name('goods')
//                        ->where('id', intval($pid))
//                        ->where('stock', '>', 0)
//                        ->dec('stock', 1)
//                        ->update();
//                    if($decResult === 0){
//                        Db::rollback();
//                        $this->error('该商品已售罄，无法下单。',null,406);
//                    }
//                }
//            }
//
//            $payHelper = new PayHelper();
//            $res = $payHelper->getWeChatPrepayid($order->paymoney,"订购商品".$order->name,$this->request->ip(),$user->openid,$order->orderno);
//
//            if($res){
//                $order->prepay = json_encode($res);
//                $order->save();
//                Db::commit();
//                $this->success("请求成功！",[
//                    'oid' => $order->id,
//                    'prepay' => $res
//                ],1);
//            }else{
//                Db::rollback();
//                $this->error('请求预支付ID失败，请检查后重试',null,401);
//            }
//        } catch (\think\exception\HttpResponseException $e) {
//            // error/success 抛出的响应异常，直接向上传递
//            throw $e;
//        } catch (\Exception $e) {
//            Db::rollback();
//            $this->error('下单失败，请重试：'.$e->getMessage(),null,500);
//        }
//    }


    public function createOrder($id,$storeid,$pid,$priceid=null,$vid=null,$addids="",$name="",$money=0,$paymoney=0,$idnumber="",$otherinfo="",$nickname="",$phone=""){

        //验证请求人和操作用户id是否同一人，解决水平越权问题
        $headers = getallheaders();
        $request_uid = $headers['Request-Uid'] ?? '';
        $request_uid = intval($request_uid);
        if($request_uid != intval($id)){
           $this->error('请求非法，请检查后重试！',null,401);
        }



        if (empty($priceid)){
            $this->error("提交失败，请重新提交", null, 403);
        }

        // 1. 商品基础校验
        $productInfo = Db::name('goods')->where('id', $pid)->find();
        if(empty($productInfo)){
            $this->error('商品不存在', null, 403);
        }

        // 2. 颜色必选校验
        $colorCount = Db::name('goods_price')->where('gid', $pid)->where('status', 1)->count();
        if($colorCount > 0 && empty($priceid)){
            $this->error('请选择颜色', null, 403);
        }

        // 3. 版本必选校验
        if(!empty($priceid)){
            $colorInfo = Db::name('goods_price')->where('id', $priceid)->where('status', 1)->find();
            if(!empty($colorInfo) && !empty($colorInfo['versionids'])){
                if(empty($vid)){
                    $this->error('请选择版本', null, 403);
                }
            }
        }

        // 4. 支付金额校验,todo 仔细校验
        if($paymoney <= 0){
            $this->error('支付金额必须大于0',null,403);
        }



        // 5. 用户校验
        $user = \app\model\User::find(intval($id));
        if(empty($user) || empty($user->openid)){
            $this->error('未找到用户或openid为空',null,402);
        }
        $order = new \app\model\Order();
        $order->userid = $id;
        $order->storeid = $storeid;
        $order->pid = $pid;
        $order->priceid = $priceid ?? 0;
        $order->versionid = $vid ?? 0;
        $order->additionids = $addids ?? "";
        $order->orderno = $order->generateOutTradeNo();
        $order->name = $name;
        $order->money = $money;
        $order->paymoney = $paymoney;
        $order->otherinfo = $otherinfo;
        $order->nickname = $nickname;
        $order->phone = $phone;
        $order->have_get_score = 0;
        $order->status = 1;
        $order->idnumber = $idnumber;
        $order->ip = $this->request->ip();
        $order->prepay = '';


        //判断颜色对应库存：
        if($priceid != null){
            $priceInfo = new Productcateprice();
            $priceInfo = $priceInfo->find(intval($priceid));
            if(!empty($priceInfo)){
                //找到颜色的库存信息 判断库存
                $decResult = $priceInfo['left_stock'];
                if(is_numeric($decResult) && $decResult <= 0){
                    $this->error('该颜色已售罄，无法下单。',null,406);
                }
            }
        }
        $order->save();
        if(!$order->id){
            Db::rollback();
            $this->error('订单创建失败',null,500);
        }
        $this->success("请求成功",[
            'oid' => $order->id,
            'prepay' => ''//$res
        ],1);

    }








    /**
     * 支付待支付状态的订单（返回预支付ID唤起支付）
     * @param $id
     * @param $oid
     */
    public function payOrderByOid($id,$oid){
        //验证请求人和操作用户id是否同一人，解决水平越权问题
        $headers = getallheaders();
        $request_uid = $headers['Request-Uid'] ?? '';
        $request_uid = intval($request_uid);
        if($request_uid != intval($id)){
            $this->error('请求非法，请检查后重试！',null,401);
        }

        $user = new \app\model\User();
        $user = $user->find(intval($id));
        if($user == "" || $user->openid == ""){
            $this->error('未找到用户，请检查用户信息且保证openid有值。',null,402);
        }

        $order_model = new \app\model\Order();
        $order = $order_model->where('status',1)->where('userid',$id)->find($oid);
        if($order == "" || empty($order)){
            $this->error('未找到该待支付的订单信息，请刷新后重试。',[
                'order' => $order
            ],401);
        }


        // 每次重新生成订单号和预支付信息，避免prepay_id过期（有效期2小时）
        $order->orderno = $order->generateOutTradeNo();
        $payHelper =  new PayHelper();
        $res = $payHelper->getWeChatPrepayid($order->paymoney,"订购商品".$order->name,$this->request->ip(),$user->openid,$order->orderno);
        if($res){
            $order->ip = $this->request->ip();
            $order->prepay = json_encode($res);
            $order->remote=0;
            $order->save();

            $this->success("请求成功！",[
                'oid' => $oid,
                'prepay' => $res
            ],1);
        }else{
            $this->error('请求预支付ID失败，请检查后重试',null,403);
        }



    }
    // public function payOrderByOid($id,$oid){
    //     $user = new \app\model\User();
    //     $user = $user->find(intval($id));
    //     if($user == "" || $user->openid == ""){
    //         $this->error('未找到用户，请检查用户信息且保证openid有值。',null,402);
    //     }

    //     $order_model = new \app\model\Order();
    //     $order = $order_model->where('status',1)->where('userid',$id)->find($oid);
    //     if($order == "" || empty($order)){
    //         $this->error('未找到该待支付的订单信息，请刷新后重试。',[
    //             'order' => $order
    //         ],401);
    //     }

    //     $endTime = date("Y-m-d H:i:s", time());// 15分钟

    //     //TODO 关闭
    //     if (time() > strtotime($order->createtime) + 900){
    //         $adminOrder=app(\app\controller\admin\Order::class);
    //         $wxRes=$adminOrder->getWxOrderInfo($order->orderno);
    //         $wxRes=json_decode($wxRes);
    //         if ($wxRes['status']){
    //             if ($order->openid == $wxRes['payOpenid']){
    //                 $order->status  = 2;
    //                 $order->save();
    //             }else{
    //                 $data=[
    //                     'orderno'   =>   $order->orderno  ,
    //                     'payOpenid' =>  $wxRes['payOpenid'],
    //                     'status'    =>  $order->status,
    //                     'useropenid'=>  $user->openid
    //                 ];
    //                 Db::name('err_order')->insert($data);
    //             }
    //         }elseif ($wxRes['status']==false && !isset($wxRes['payOpenid'])){
    //             $order->status  = 5;
    //             $order->closetime =$endTime;
    //             $order->save();
    //             if($order->priceid){
    //                 $priceInfo = Db::name('goods_price')->where('id', intval($order->priceid))->find();
    //                 if($priceInfo && $priceInfo['stock'] !== null){
    //                     Db::name('goods_price')->where('id', intval($order->priceid))->inc('stock', 1)->update();
    //                     // 同步恢复商品总库存
    //                     if($order->pid){
    //                         $goodsStock = Db::name('goods')->where('id', intval($order->pid))->value('stock');
    //                         if($goodsStock !== null){
    //                             Db::name('goods')->where('id', intval($order->pid))->inc('stock', 1)->update();
    //                         }
    //                     }
    //                 }
    //             }
    //             $this->error('订单超时已关闭',null,403);
    //         }

    //     }


    //     // 每次重新生成订单号和预支付信息，避免prepay_id过期（有效期2小时）
    //     $order->orderno = $order->generateOutTradeNo();
    //     $payHelper =  new PayHelper();
    //     $res = $payHelper->getWeChatPrepayid($order->paymoney,"订购商品".$order->name,$this->request->ip(),$user->openid,$order->orderno);
    //     if($res){
    //         $order->ip = $this->request->ip();
    //         $order->prepay = json_encode($res);
    //         $order->remote=0;
    //         $order->save();

    //         $this->success("请求成功！",[
    //             'oid' => $oid,
    //             'prepay' => $res
    //         ],1);
    //     }else{
    //         $this->error('请求预支付ID失败，请检查后重试',null,403);
    //     }



    // }




    /**
     * 发起退款
     * @param $id
     * @param $oid
     */
    public function refundApplyByOid($id,$oid){
        $order = new  \app\model\Order();
        //1待付款 [2已付款 3.已锁单 4.已完成] 5订单取消，订单关闭 6申请退款 7退款通过，订单关闭 8退款拒绝，订单关闭
        $order = $order->where('id',$oid)->where('userid',$id)->where('status','not in','1,5,6,7,8')->find();
        if(empty($order)){
            $this->error('发起退款请求失败，请检查信息是否有误后重试',null,401);
        }else{
            //申请退款
            $order->status = 6;
            $order->save();

            // 记录IP限制（退款申请 action=2） todo ai
            try {
                $ip = $this->request->ip();
                $user = new \app\model\User();
                $userInfo = $user->find(intval($id));
                Db::name('order_ip_limit')->insert([
                    'ip' => $ip,
                    'openid' => $userInfo ? ($userInfo->openid ?? '') : '',
                    'oid' => $oid,
                    'action' => 2,
                    'createtime' => date('Y-m-d H:i:s'),
                ]);
            } catch (\Exception $ipE) {
                // IP记录失败不阻塞
            }

            $this->success("请求成功！");
        }
    }


    /**
     * 用户主动锁单
     * @param $id
     * @param $oid
     */

    // todo ai
    public function lockorder($id,$oid){
        //判断订单是否是该顾客的，且判断该订单是否已支付状态
        $headers = getallheaders();
        $request_uid = $headers['Request-Uid'] ?? '';
        $request_uid = intval($request_uid);
        if($request_uid != intval($id)){
            $this->error('请求非法，请检查后重试！',null,401);
        }

        $order = new  \app\model\Order();
        $order = $order->where('id',$oid)->where('userid',$id)->where('status',2)->find();
        if(!empty($order)){
            Db::startTrans();
            try {
                //存在订单，执行锁单
                $order->status = 3;
                //查询你是第几个锁单的，最大值+1（加锁防并发）
//                $sortnum = Db::name('order')->where('pid',$order->pid)->lock(true)->max('sortnum');
//                if(is_numeric($sortnum)  && $sortnum >= 0 ){
//                    $order->sortnum = $sortnum+1;
//                }

                // 生成同商品lock_sort（悲观锁防并发）
                $maxLockSort = Db::name('order')->where('pid', $order->pid)->lock(true)->max('lock_sort');
                $newLockSort = ($maxLockSort ? $maxLockSort : 0) + 1;

                $order->lock_sort = $newLockSort;
                $order->sortnum = $newLockSort;

                $order->lock_time = date("Y-m-d H:i:s");
//                $order->locktime = date("Y-m-d H:i:s");

                // 计算预计发货时间
                $goodsId = intval($order->pid);
                $productName = Db::name('goods')->where('id', $goodsId)->value('name');
                if($productName){
                    $deliveryDate = \app\service\DeliveryRule::getExpectedDeliveryDate($productName, $newLockSort, $goodsId);
                    $order->expected_delivery_date = $deliveryDate !== '' ? $deliveryDate : null;
                }

                $order->remote=0;
                $order->save();
                Db::commit();
            } catch (\think\exception\HttpResponseException $e) {
                Db::rollback();
                throw $e;
            } catch (\Exception $e) {
                Db::rollback();
                $this->error('锁单失败，请重试！('.$e->getMessage().')',null,500);
                return;
            }

            // 商品开启弹窗时才发送短信
            $showPopup = Db::name('goods')->where('id', intval($order->pid))->value('show_popup');
            if ($showPopup) {
                try {
                    \app\service\SmsService::sendLockSms($order);
                } catch (\Exception $e) {
                    // 短信失败不阻塞主流程
                }
            }

            $this->success('锁单成功！',[
                'lock_sort' => $order->lock_sort,
                'lock_time' => $order->lock_time,
                'expected_delivery_date' => $order->expected_delivery_date ?? ''
            ],1);

        }else{
            $this->error('当前订单状态不正确，请检查后重试！',null,401);
        }
    }


    /**
     * 用户取消待支付订单
     * @param $id
     * @param $oid
     */
    public function cancelOrderByOid($id,$oid){
        //判断订单是否是该顾客的，且判断该订单是否已支付状态
        $headers = getallheaders();
        $request_uid = $headers['Request-Uid'] ?? '';
        $request_uid = intval($request_uid);
        if($request_uid != intval($id)){
            $this->error('请求非法，请检查后重试！',null,401);

        }



        $order = new  \app\model\Order();
        $order = $order->where('id',$oid)->where('userid',$id)->where('status',1)->find();
        if(!empty($order)){
            Db::startTrans();
            //todo ai
            try{
                // 恢复SKU库存（如果有库存管理）
                /*
                if($order->priceid){
                    $priceInfo = Db::name('goods_price')->where('id', intval($order->priceid))->find();
                    if($priceInfo && $priceInfo['stock'] !== null){
                        Db::name('goods_price')->where('id', intval($order->priceid))->inc('stock', 1)->update();
                        // 同步恢复商品总库存
                        if($order->pid){
                            $goodsStock = Db::name('goods')->where('id', intval($order->pid))->value('stock');
                            if($goodsStock !== null){
                                Db::name('goods')->where('id', intval($order->pid))->inc('stock', 1)->update();
                            }
                        }
                    }
                }*/

                //存在订单，执行取消
                $order->status = 5;
                $order->remote=0;
                $order->save();
                Db::commit();

                // 记录IP限制（取消订单 action=1）
                try {
                    $ip = $this->request->ip();
                    $user = new \app\model\User();
                    $userInfo = $user->find(intval($id));
                    Db::name('order_ip_limit')->insert([
                        'ip' => $ip,
                        'openid' => $userInfo ? ($userInfo->openid ?? '') : '',
                        'oid' => $oid,
                        'action' => 1,
                        'createtime' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Exception $ipE) {
                    // IP记录失败不阻塞
                }
            }catch(\Exception $e){
                Db::rollback();
                $this->error('取消订单失败，请重试',null,500);
                return;
            }
            $this->success('取消订单成功！',null,1);
        }else{
            $this->error('当前订单状态不正确，请检查后重试！',null,401);
        }
    }


    /**
     * 用户已支付状态下更改选择的门店或者颜色配置
     * @param $id
     * @param $oid
     * @param string $sid
     * @param string $priceid
     * @param string $vid 版本id（若有则填写）
     * @param null|int|string $addids 添加件（如轮毂） ids 多个用,分开
     * @param string $otherinfo
     * @param  $money
     * @param $idnumber
     * @param $phone
     * @param $nickname
     */
    public function updateOrderInfo($id,$oid,$sid="",$priceid="",$vid="",$addids="",$otherinfo="",$money="",$idnumber="",$phone="",$nickname=""){
        $order_model = new \app\model\Order();
        $order = $order_model->where('status',2)->where('userid',$id)->find(intval($oid));
        if(empty($order)){
            $this->error('没有找到订单，或订单状态不正确（不是已支付状态）！',null,401);
        }
        if($sid !== "" && is_numeric($sid)){
            $order->storeid = $sid;
        }
        if($priceid !== "" && is_numeric($priceid)){
            $order->priceid = $priceid;
        }

        if($vid !== "" && is_numeric($vid) ){
            $order->versionid = $vid;
        }

        //更改时三个参数共进退
        if(($priceid !== "" && is_numeric($priceid)) || ($vid !== "" && is_numeric($vid) ) || $addids !== ""){
            $order->additionids = $addids;
        }



        if($phone !== "" && strlen($phone) == 11 ){
            $order->phone = $phone;
        }

        if($idnumber !== "" && strlen($idnumber) == 18 ){
            $order->idnumber = $idnumber;
        }

        if($nickname !== "" && strlen($nickname) >= 1 ){
            $order->nickname = $nickname;
        }



        if($otherinfo !== ""){
            $order->otherinfo = $otherinfo;
        }

        if($money !== "" && is_numeric($money) ){
            $order->money = $money;
        }

        $order->remote=0;
        $order->save();
        $this->success('更新订单信息成功！',[
            'order' => $order
        ],1);
    }



    /**
     * 获取交期弹窗信息
     * @param $id 用户ID
     * @param $pid 商品ID
     */
    //todo ai
    public function getDeliveryPopupInfo($id, $pid){
        //判断订单是否是该顾客的，且判断该订单是否已支付状态
        $headers = getallheaders();
        $request_uid = $headers['Request-Uid'] ?? '';
        $request_uid = intval($request_uid);
        if($request_uid != intval($id)){
            $this->error('请求非法，请检查后重试！',null,401);
        }

        $oid = $this->request->post('oid', '');

        // 检查商品是否存在
        $product = Db::name('goods')->where('id', intval($pid))->find();
        if(empty($product)){
            $this->error('商品不存在',null,404);
            return;
        }

        $showPopup = !empty($product['show_popup']) ? 1 : 0;

        // 优先按订单ID查询，否则按用户+商品查最近的有效订单
        if(!empty($oid)){
            $order = Db::name('order')
                ->where('id', intval($oid))
                ->where('status', 'not in', '5,9')
                ->find();
        } else {
            $order = Db::name('order')
                ->where('userid', intval($id))
                ->where('pid', intval($pid))
                ->where('status', 'not in', '5,9')
                ->order('createtime', 'desc')
                ->find();
        }

        if(empty($order)){
            $this->success('请求成功', [
                'show_popup' => $showPopup,
                'product_name' => $product['name'],
                'color_name' => null,
                'lock_sort' => null,
                'expected_delivery_date' => null,
                'expected_delivery_date_text' => null,
                'ahead_count' => null
            ], 1);
            return;
        }

        // 获取颜色名称
        $colorName = null;
        if(!empty($order['priceid'])){
            $priceInfo = Db::name('goods_price')->where('id', intval($order['priceid']))->find();
            if($priceInfo){
                $colorName = $priceInfo['name'];
            }
        }

        // 计算同商品前面还有多少辆（基于lock_sort，只统计已锁车的）
        $aheadCount = null;
        $lockSort = !empty($order['lock_sort']) ? intval($order['lock_sort']) : null;
        if($lockSort){
            $aheadCount = Db::name('order')
                ->where('pid', $order['pid'])
                ->where('lock_sort', '<', $lockSort)
                ->where('lock_sort', '>', 0)
                ->where('status', 'in', '2,3')
                ->count();
        }

        // 自动计算预计发货时间
        $expectedDate = $order['expected_delivery_date'] ?? '';
        $expectedDateText = $order['expected_delivery_date_text'] ?? '';
        if(empty($expectedDateText) && $lockSort){
            $expectedDateText = \app\service\DeliveryRule::getExpectedDeliveryDate($product['name'], $lockSort, intval($order['pid']));
        }

        $this->success('请求成功', [
            'show_popup' => $showPopup,
            'product_name' => $product['name'],
            'color_name' => $colorName,
            'lock_sort' => $lockSort,
            'expected_delivery_date' => $expectedDateText,//$expectedDate,
            'expected_delivery_date_text' => $expectedDateText,
            'ahead_count' => $aheadCount
        ], 1);
    }


    /**
     * 获取下单确认弹窗信息
     * @param int $pid 商品ID
     */
    //todo ai
    public function getOrderConfirmPopup($pid){
        $product = Db::name('goods')->where('id', intval($pid))->find();
        if(empty($product)){
            $this->error('商品不存在',null,404);
            return;
        }

        $productName = $product['name'] ?? '';
        $popupType = \app\service\DeliveryRule::getPopupType($productName);

        // 优先使用商品自定义弹窗文案，为空则使用默认规则
        $customContent = '';
        try {
            $customContent = $product['popup_content'] ?? '';
        } catch (\Exception $e) {
            // popup_content字段可能不存在
        }
        $popupContent = !empty(trim($customContent))
            ? trim($customContent)
            : \app\service\DeliveryRule::getPopupContent($popupType);

        // 预计排序：该商品当前最大lock_sort + 1
        $maxLockSort = Db::name('order')->where('pid', intval($pid))->max('lock_sort');
        $expectedSort = ($maxLockSort ? intval($maxLockSort) : 0) + 1;

        $this->success('请求成功', [
            'popup_type' => $popupType,
            'popup_content' => $popupContent,
            'expected_sort' => $expectedSort
        ], 200);
    }


    /**
     * 检查IP下单限制
     * @param int $id 用户ID
     */
    //todo ai
    public function checkIpLimit($id){
        try {
            $ip = $this->request->ip();
            $count = Db::name('order_ip_limit')
                ->where('ip', $ip)
                ->where('createtime', '>', date('Y-m-d H:i:s', strtotime('-24 hours')))
                ->count();

            if($count >= 3){
                $this->success('请求成功', [
                    'frozen' => true,
                    'message' => '由于您的操作过于频繁，您的IP已被冻结，请于24小时后再进行操作。'
                ], 200);
                return;
            }
        } catch (\think\exception\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            // 表不存在等异常时不阻塞，视为未冻结
        }

        $this->success('请求成功', [
            'frozen' => false
        ], 200);
    }
    
    
      /**
     * 验证数据是否合法
     * @param int $goodsId 订单id
     * @param int $priceId 颜色id
     * @param int $Versionids 版本id
     * @author john
     *
     */
    public function checkParameter($goodsId,$priceId,$Versionids){
        if (empty($goodsId)){
            $this->error("未接收到产品信息，无法下单",null,401);
        }
        $priceModel = new \app\model\Price();
        $hasPrice = $priceModel
            ->where('gid', $goodsId)
            ->where('status', 1)
            ->count();
        if ($hasPrice > 0) {
            if (empty($priceId)) {
                $this->error("参数错误", null, 401);
            }
        } else {
            if (!empty($priceId)) {
                $this->error("参数错误", null, 401);
            }
        }
        if (!empty($priceId)) {
            $priceInfo = $priceModel
                ->where('id', $priceId)
                ->where('gid', $goodsId)
                ->where('status', 1)
                ->find();
            if (!$priceInfo) {
                $this->error("规格不存在或已下架", null, 401);
            }
            if (!empty($priceInfo['versionids']) && empty($Versionids)) {
                $this->error("请选择商品版本", null, 401);
            }
            if (empty($priceInfo['versionids']) && !empty($Versionids)) {
                $this->error("版本参数错误，无法下单", null, 401);
            }
        }
        $this->success("参数合法",null,200);
    }
    
    
    /**
     * 判断库存(弃用接口，改为直接请求商品信息来获得库存情况)
     * @author john
     *
     * @param int $goodsId 订单id
     * @param int $priceId 颜色id
     */
      public function getStockNum($goodsId,$priceId){
        $goods=new \app\model\Product();
        $price=new \app\model\Price();
        $orderModel=new \app\model\Order();
        $goodInfo=$goods->find(intval($goodsId));
        $colourNum='';
        $commodityNum='';
        if (empty($goodInfo)){
            return ['status'=> false,'msg'=>"商品不存在"];
        }

        if (!empty($priceId)){
            $priceStock=$price->find(intval($priceId));
            if (empty($priceStock)){
                return ['status'=> false,'msg'=>"颜色不存在"];
            }
            $priceNum=$orderModel
                ->where('priceid',intval($priceId))
                ->where('status','in','2,3,4,6')
                ->count();
            if ($priceStock->stock!==null){
                $colourNum=$priceStock->stock-$priceNum;
            }
            if ( $priceStock->stock!==null && $colourNum <= 0){
                return ['status'=> false,'msg'=>"颜色库存不足"];
            }
        }



        $goodsNum=$orderModel
            ->where('pid',intval($goodsId))
            ->where('status','in','1,2,3,4,6')
            ->count();

        if ($goodInfo->stock !=null){
            $commodityNum=$goodInfo->stock-$goodsNum;
        }
        if ($goodInfo->stock !== null && $goodInfo->stock <= 0) {
            // return ['status'=> false,'msg'=>"商品库存不足"];
        }


        return [
            'status' => true,
            'msg' => "库存充足",
            'goodsNum'=> $commodityNum,
            'priceNum'=> $colourNum
        ];
    }
    
        public function judgeStock($goodsId,$priceId,$Versionids){
        $etStockNum= $this->getStockNum($goodsId,$priceId);
        if (!$etStockNum['status']){
            $this->error($etStockNum['msg'],null,401);
        }
        //商品颜色剩余的数量
        $data=[
            'goodsNum' => $etStockNum['goodsNum'],
            'priceNum' =>  $etStockNum['priceNum']
        ];
        $this->success("库存充足",$data,200);
    }


}
