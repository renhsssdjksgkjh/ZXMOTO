<?php
namespace app\controller\admin;

use app\BaseController;


use app\model\Dealtask;
use app\model\Productaddition;
use app\model\Productcateprice;
use app\model\Productversion;
use app\model\Source;
use PHPExcel_Cell;
use PHPExcel_IOFactory;
use \think\facade\Db;
use think\facade\View;

use app\model\Score;
use app\model\Setting;
use yfhelper\PayHelper;

class Order extends BaseController
{
    
    protected $middleware = [
        \app\middleware\CheckWebToken::class => ['only' => ['getOrderList','getOrderListByStoreId','getOrderRefundList',
            'getOrderRefundListByStoreId', 'updateOrderByOidStoreid',  'updateOrderByOid','updateTreatyByOid']]
    ];

    private static function checkPower($aid,$powerid){
        $admin = new \app\model\Admin();
        $admin = $admin->find($aid);
        if(empty($admin) ){
            return false;
        }
        $powerlist = isset($admin['powerlist']) && is_array($admin['powerlist'])?$admin['powerlist']:[];
        if(in_array('*',$powerlist)){
            return true;
        }
        if(in_array($powerid,$powerlist)){
            return true;
        }else{
            return false;
        }
    }
    
    public function index()
    {
        $table="order";
        $statusField = 'status';
        $createTimeField = 'createtime';
        $batchSize = 100;
        $sleepTime = 1;         //间隔时间
        // 计算7天前的日期时间
        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));
        $total = Db::name($table)
            ->where($statusField, 1)
            ->where($createTimeField, '<', $sevenDaysAgo)
            ->count();
        if (!$total) {

            return 222;
        }
        $page = 1;
        $totalPages = ceil($total / $batchSize);
        $updated = 0;
        while ($page <= $totalPages) {
            // 获取当前批次ID
            $ids = Db::name($table)
                ->where($statusField, 1)
                ->where($createTimeField, '<', $sevenDaysAgo)
                ->order($createTimeField, 'ASC')
                ->page($page, $batchSize)
                ->column('id');

            if (empty($ids)) {
                break;
            }
            // 更新状态
            $result = Db::name($table)
                ->where('id', 'in', $ids)
                ->update([$statusField => 5]);

            $updated += $result;


            $page++;

            // 批次间隔
            if ($page <= $totalPages) {
                sleep($sleepTime);
            }
        }
        return 1;
    }



    //数据迁移
//    public function migrate(){
//        $order = new \app\model\Order();
//        $data = $order->where("status",4)->where("verifytype",0)->field('id,treatysids,storeid')->select();
////        $data = Db::name('order')->where("status",4)->where("verifytype",0)->field('id,treatysids,storeid')->select();
//        foreach ($data as $list){
//
//            $orderverifyData=[
//                'oid'       => $list->id,
//                'sid'       =>  intval($list->storeid),
//                'treatysids'=> $list->treatysids
//            ];
//
//            $orderverify=new \app\model\Orderverify();
//             $datas = $orderverify->where('oid',$list->id)
//                        ->where('treatysids',$list->treatysids)
//                        ->where('status',1)
//                        ->find();
//            if (empty($datas)){
//                $orderverify->save($orderverifyData);
//            }
//        }
//        $newOrderverifyData= $orderverify->select();
//         $this->success("数据插入成功",[
//            'data'      =>  $newOrderverifyData
//        ],1);
//    }

    /**
     * 查询订单信息列表
     * @param int $aid
     * @param string $keyword ID/订单号/退款号/用户ID/订单商品信息/预留手机号/预留身份证号
     */
    public function getOrderList($aid,$keyword = "",$pid="",$datetime="",$enddatetime="",$sortfield="",$status="",$page=1,$num=10,$excel = 0,$export_type = ""){

        $power_flag = self::checkPower($aid,14);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }

        $map = [];
        $map_key = [];
        $order = new \app\model\Order();
        $exporttype = 1;//1 maintenance 导出有维护按钮的订单 2 normal 导出没有维护按钮的订单

        // 导出时按export_type过滤show_popup
        if($excel != 0 && $export_type !== ""){
            if($export_type === "maintenance"){
                $exporttype = 1;
                // 导出有维护按钮的订单（产品show_popup开启）
                $popup_pids = Db::name('goods')->where('show_popup',1)->column('id');
                if(!empty($popup_pids)){
                   // $data = $data->where('pid','in',$popup_pids);
                    $map[] = ['pid','in',$popup_pids];

                }else{
                    $this->success("没有符合条件的数据可导出。",['data' => '','count' => 0],1);
                    return;

                }
            }elseif($export_type === "normal"){
                $exporttype = 2;
                // 导出没有维护按钮的订单（产品show_popup关闭）
                $popup_pids = Db::name('goods')->where('show_popup',1)->column('id');
                if(!empty($popup_pids)){
                    $map[] = ['pid','not in',$popup_pids];
                }
            }
        }

        if($pid != ""){
            $map[] = ['pid','=',$pid];
        }

        $data =$order;

        if($datetime !=="" ){
            $datetime_format = date("Y-m-d H:i:s", strtotime($datetime));
            $map[] = ['createtime','>=',$datetime_format];
        }

        if($enddatetime !== ""){
            $enddatetime_format = date("Y-m-d H:i:s", strtotime($enddatetime.' + 1day'));
            $map[] = ['createtime','<',$enddatetime_format];
        }

        if($status !== ""){
            $map[] = ['status','=',$status];
        }

        $condition_map = [];
        if($keyword !== ""){
            $map_key[] = ['orderno','like',"%$keyword%"];
            $map_key[] = ['id','like',"%$keyword%"];
            $map_key[] = ['userid','like',"$keyword%"];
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
            $keywordtype = 0;
            $data = $data->where($map);
        }else{
            //有关键词
            $keywordtype = 1;
            $data = $data->whereOr($condition_map);
        }

        if($sortfield != ""){
            // 白名单校验排序字段，防止SQL注入
            $allowedSortFields = ['id', 'createtime', 'sortnum', 'lock_sort', 'status', 'money', 'paymoney', 'locktime', 'id desc', 'createtime desc', 'sortnum desc', 'lock_sort desc', 'status desc', 'money desc', 'paymoney desc', 'locktime desc', 'id asc', 'createtime asc', 'sortnum asc', 'lock_sort asc'];
            if(in_array(strtolower(trim($sortfield)), array_map('strtolower', $allowedSortFields))){
                $data = $data->order($sortfield);
            }
        }
        if($excel == 0){
            $count = $data->count();
            $data = $data->limit(($page-1)*$num,$num)->select();
            $this->success("查询订单信息列表成功！共".count($data)."条数据。(总计：$count 条数据)",[
                'data' => $data,
                'count' => $count
            ],1);
        }else{
            //导出表格
            $dealtask_model = new Dealtask();
            $taskid = $dealtask_model->insertGetId([
                'name' => '订单数据导出任务',
                'status' => 1,
                'aid' => $aid,
                'exporttype' => $exporttype,
                'keywordtype' => $keywordtype,
                'condition' => $keywordtype===0?json_encode($map):json_encode($condition_map),
                'sortfield' => $sortfield
            ]);
            if($taskid != "" && $taskid>0){
                $this->success("导出订单信息列表发起成功！详请请稍后进入下载中心下载。",[
                    'taskid' =>   $taskid
                ],1);
            }else{
                $this->error('创建导出任务失败!',null,402);
            }
        }

    }


    public function getStoreListByOrder(){
        $store = new \app\model\Store();
        $data=$store->where('status','<>',0)->select();
        $this->success('查询改成',['data'=>$data]);
    }

    /*
    public function dealStoreaccountTest(){
        $store_model = new  \app\model\Store();
        $stores = $store_model->select();
        foreach ($stores as $store){
            $admin_model = new \app\model\Admin();
            $admin_model->insert([
                'username' => 'store'.$store['id'],
                'pwd' => rand(100000,999999),
                'storeids' => $store['id'],
                'status' => 1,
                'roleids' => 2
            ]);
        }
    }
    */


    /**
     * 查询订单信息列表
     * @param int $aid
     * @param string $keyword ID/订单号/退款号/用户ID/订单商品信息/预留手机号/预留身份证号
     */
    public function getOrderListByStoreId($aid,$sid,$keyword = "",$pid="",$datetime="",$enddatetime="",$sortfield="",$status="",$page=1,$num=10,$excel = 0,$export_type = ""){
        $power_flag = self::checkPower($aid,17);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }

        $map = [];
        $map_key = [];
        $order = new \app\model\Order();
        $exporttype = 1;
        if($sid != "" && is_numeric($sid)){
            $map[] = ['storeid','=',$sid];
        }else{
            $this->error('sid参数不正确!',null,408);
        }

        if($excel != 0 && $export_type !== ""){
            if($export_type === "maintenance"){
                $exporttype = 1;
                // 导出有维护按钮的订单（产品show_popup开启）
                $popup_pids = Db::name('goods')->where('show_popup',1)->column('id');
                if(!empty($popup_pids)){
                    // $data = $data->where('pid','in',$popup_pids);
                    $map[] = ['pid','in',$popup_pids];

                }else{
                    $this->success("没有符合条件的数据可导出。",['data' => '','count' => 0],1);
                    return;
                }
            }elseif($export_type === "normal"){
                $exporttype = 2;
                // 导出没有维护按钮的订单（产品show_popup关闭）
                $popup_pids = Db::name('goods')->where('show_popup',1)->column('id');
                if(!empty($popup_pids)){
                    //$data = $data->where('pid','not in',$popup_pids);
                    $map[] = ['pid','not in',$popup_pids];
                }
            }
        }

        if($pid != ""){
            $map[] = ['pid','=',$pid];
        }

        $data =$order;
        /*
        if($datetime !==""){
            $map[] = ['createtime','like',$datetime."%"];
        }*/

        if($datetime !=="" ){
            $datetime_format = date("Y-m-d H:i:s", strtotime($datetime));
            $map[] = ['createtime','>=',$datetime_format];
        }

        if($enddatetime !== ""){
            $enddatetime_format = date("Y-m-d H:i:s", strtotime($enddatetime.' + 1day'));
            $map[] = ['createtime','<',$enddatetime_format];
        }


        if($status !== ""){
            $map[] = ['status','=',$status];
            //$data =$data->where('status',$status);
        }

        $condition_map = [];
        if($keyword !== ""){
            $map_key[] = ['orderno','like',"%$keyword%"];
            $map_key[] = ['id','like',"%$keyword%"];
            $map_key[] = ['userid','like',"$keyword%"];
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
            $keywordtype = 0;
            $data = $data->where($map);
        }else{
            //有关键词
            $keywordtype = 1;
            $data = $data->whereOr($condition_map);
        }

        if($sortfield != ""){
            $allowedSortFields = ['id', 'createtime', 'sortnum', 'lock_sort', 'status', 'money', 'paymoney', 'locktime', 'id desc', 'createtime desc', 'sortnum desc', 'lock_sort desc', 'status desc', 'money desc', 'paymoney desc', 'locktime desc', 'id asc', 'createtime asc', 'sortnum asc', 'lock_sort asc'];
            if(in_array(strtolower(trim($sortfield)), array_map('strtolower', $allowedSortFields))){
                $data = $data->order($sortfield);
            }
        }


        if($excel == 0){
            $count = $data->count();
            $data = $data->limit(($page-1)*$num,$num)->select();

            $this->success("查询订单信息列表成功！共".count($data)."条数据。(总计：$count 条数据)",[
                'data' => $data,
                'count' => $count
            ],1);

        }else{

            //$data_sql = $data->fetchSql()->select();
            $dealtask_model = new Dealtask();
            $taskid = $dealtask_model->insertGetId([
                'name' => '订单数据导出任务',
                'status' => 1,
                'aid' => $aid,
                'exporttype' => $exporttype,
                'keywordtype' => $keywordtype,
                'condition' => $keywordtype===0?json_encode($map):json_encode($condition_map),
                'sortfield' => $sortfield
            ]);
            if($taskid != "" && $taskid>0){
                $this->success("导出订单信息列表发起成功！详请请稍后进入下载中心下载。",[
                    'taskid' =>   $taskid
                ],1);
            }else{
                $this->error('创建导出任务失败!',null,402);
            }



            //导出表格
//            $data = $data->select();
//            $count = count($data);
 //           $url = $this->generateExcelTest($data,$aid,$export_type);
//            if($url !== ""){
//                $this->success("导出订单信息列表成功！详请访问链接或进入下载中心下载。共导出".count($data)."条数据。",[
//                    'data' => $url,
//                    'count' => $count
//                ],1);
//            }
        }
    }

    /**
     * 查询退款申请列表
     * @param $aid
     */
    public function getOrderRefundList($aid,$pid="",$page=1,$num=10){
        $power_flag = self::checkPower($aid,15);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }

        $data = [];
        $order = new \app\model\Order();
        //1待付款 2已付款 3.待提车 4.已完成 5订单关闭 6申请退款 7退款通过，订单关闭 8退款拒绝，订单关闭
        $data =$order->where('status',6);
        if($pid!=""){
            $data = $data->where('pid',$pid);
        }


        $count = $data->count();

        $data = $data->order('updatetime','asc');
        $data = $data->limit(($page-1)*$num,$num)->select();
        $this->success("查询退款订单信息列表成功！共".count($data)."条数据。(总计：$count 条数据)",[
            'data' => $data,
            'count' => $count
        ],1);
    }

    /**
     * 查询退款申请列表
     * @param $aid
     */
    public function getOrderRefundListByStoreId($aid,$sid,$pid="",$page=1,$num=10){
        $power_flag = self::checkPower($aid,18);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }
        $data = [];
        $order = new \app\model\Order();
        //1待付款 2已付款 3.待提车 4.已完成 5订单关闭 6申请退款 7退款通过，订单关闭 8退款拒绝，订单关闭
        $data =$order->where('status',6)->where('storeid','=',$sid);
        if($pid!=""){
            $data = $data->where('pid',$pid);
        }


        $count = $data->count();

        $data = $data->order('updatetime','asc');
        $data = $data->limit(($page-1)*$num,$num)->select();
        $this->success("查询退款订单信息列表成功！共".count($data)."条数据。(总计：$count 条数据)",[
            'data' => $data,
            'count' => $count
        ],1);
    }



    /**
     * @param int $oid
     * @param string $colorid
     * @param $vid
     * @param $addids
     * @return \think\response\View
     */
    public function edit($oid,$colorid="",$vid="",$addids="",$storeid="",$otherinfo="",$nickname="",$idnumber="",$phone=""){

        if($colorid == "" && $otherinfo == "" && $storeid == ""  && $nickname=="" && $idnumber=="" && $phone==""){
            return view('',[
                'oid' => $oid
            ]);
        }else{

            $order = new \app\model\Order();
            $order =  $order->find($oid);
            if(empty($order)){
                echo '订单不存在！';
                return;
            }
            $tips ="";
            if($colorid !== "" && $colorid>0 ){
                $tips .= "颜色 ";
                $order->priceid  = $colorid;
                switch ($colorid){
                    case 1:
                    case 5:
                    default:
                        $color_str = "珠光白";
                        break;
                    case 2:
                    case 6:
                        $color_str = "闪光黑";
                        break;
                    case 3:
                    case 7:
                        $color_str = "猛男粉";
                        break;
                    case 4:
                    case 8:
                        $color_str = "荧光绿";
                        break;
                }
                //$color_str = "ZX500RR".$color_str;
                $color_str = "ZX500RR";
                $order->name = $color_str;

            }

            if($vid !== "" ){
                $tips .= "版本号 ";
                $order->versionid  = $vid;
            }

            if($addids !== "" ){
                $tips .= "轮毂等自定义添加项ID ";
                $order->additionids  = $addids;
            }






            //根据配置重新算出价格/或清空添加件
            $price = 0;
            $version = new Productversion();
            if($vid!== "" && is_numeric($vid)){
                $version = $version->find(intval($vid));
                if(!empty($version)){
                    $price = $version->price;
                }
            }

            if($colorid>=5 && $colorid <=8){
                if($colorid>=7 && $colorid <=8){
                    //用户可能修改了轮毂
                    $addtion = new  Productaddition();
                    if($addids !=="" && is_numeric($addids)){
                        $addtion = $addtion->find(intval($addids));
                        if(!empty($addtion)){
                            $price = $price + $addtion->addpay;
                        }
                    }
                }else{
                    $order->additionids = null;
                }

            }

            if($price > 0){
                $order->money = $price;
            }


            if($storeid !== "" ){
                $tips .= "门店id ";
                $order->storeid  = $storeid;
            }

            if($otherinfo !== ""   ){
                $tips .= "备注 ";
                $order->otherinfo  = $otherinfo;
            }


            if( $nickname !== ""){
                $tips .= "购车人姓名 ";
                $order->nickname  = $nickname;
            }

            if( $idnumber !== ""){
                $tips .= "购车人姓名 ";
                $order->idnumber  = $idnumber;
            }

            if( $phone !== ""){
                $tips .= "购车人电话 ";
                $order->phone  = $phone;
            }

            $order->remote=0;
            $order->save();
            echo '修改'.$tips.'信息成功！';
        }
    }


    /**
     * 19.门店更新旗下某个订单信息由已锁定变成已完成（需订单前置状态为3）
     */
    public function updateOrderByOidStoreid($aid,$sid, $oid,$treatysids=""){
        $power_flag = self::checkPower($aid,19);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }

        $order  = new  \app\model\Order();
        $order =  $order->find(intval($oid));
        $old_status = $order->status;
        if($old_status !== 3){
            $this->error('订单前置状态需为已锁车状态！',null,401);
        }
        //订单状态更新为4【已完成】，则使用户获得积分，变更order表的have_get_score字段，并更新score表，以及用户的score字段值
        //去除设置的返订单的比例
        $scorerate = new Setting();
        $scorerate = $scorerate->where('field','scorerate')->where('sysfield',1)->where('status',1)->value('value');
        $scorerate =  floatval($scorerate);
        if($scorerate > 0 && $scorerate <=1){
            $order_total_moneny = $order->money >0 ?$order->money  :0;
            //开始派发积分
            $order->have_get_score = intval(floor($order_total_moneny * $scorerate)); //向下取整
            //找出用户最新的积分
            $user = new \app\model\User();
            $user = $user->find(intval($order->userid));
            $user_last_score = $user->score;

            $score_table = new Score();
            $score_data = [
                'userid' => $order->userid,
                'item' => 1 ,//增加积分
                'score' => $order->have_get_score,
                'lastscore' => $user_last_score + $order->have_get_score,
                'otherinfo' => "完成订单获得积分",
                'adminid' => $aid
            ];
            $score_table->insert($score_data);
            $user->score = $user_last_score + $order->have_get_score;
            $user->save();
        }

        $order->status = 4;
        //执行变更订单状态
        if($treatysids != ""){
            $order->treatysids = $treatysids;
        }
        $order->finishtime = date("Y-m-d H:i:s", strtotime('now'));
        $order->remote=0;
        $order->save();
        $this->success("管理员更新订单信息成功！",$order,1);
    }



    /**
     * 管理员更新某个订单信息  1待付款 2已付款 3.待提车 4.已完成 5订单关闭(1=>5) 6申请退款 7退款通过，订单关闭 8退款拒绝(弃用)
     * refundmoney为管理员在订单前置状态为2,3,4,6,8时填写的退款金额，为不能大于顾客实际支付金额的正数。其他状态本参数将忽略
     * 订单状态留空则不改变，请告知管理员：status=7订单退款（含部分退款）将收回全部已发放给用户的积分奖励，且订单将永久关闭，请谨慎操作
     * @param int $aid
     * @param int $oid
     * @param int|null $status 订单状态  2 => 3  2,3=>4   2,3,4,6,8=>7 6=>8【2，7】    【管理员传值status限3,4,7,8/(2,7)】  未来允许3=>2 去除排名。下单时间挪到现在
     * @param string $otherinfo 订单备注
     * @param $refundmoney
     * @param string $getcartime 预计交付日期，如2025-01-20
     * @param string $idnumber
     */
    public function updateOrderByOid($aid, $oid, $status = null, $otherinfo = "",$refundmoney = "",$getcartime = "",$idnumber="",    $colorid="",$vid="",$addids="",$storeid="",$nickname="",$phone="",$treatysids=""){
        $power_flag = self::checkPower($aid,16);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }

        $order  = new  \app\model\Order();
        $order =  $order->find(intval($oid));
        $output_info = "";

        $flag_sort = false;

        $flag_cancelsort = false;

        $flag_closeorder = false;


        if(in_array(intval($status),[2,3,4,5,7])){ //弃用状态8，改为回退到2或者7
            //管理员更新订单状态，检查订单前置状态
            $old_status = $order->status;
            $flag = false;

            if(intval($status) == 5){
                $need_status  = [1];
                if(in_array($old_status,$need_status)){
                    $flag = true;
                    $flag_closeorder = true;
                }
            }


            if(intval($status) == 2){
                $need_status  = [6,3];
                if(in_array($old_status,$need_status)){
                    $flag = true;
                    if($old_status === 3){
                        $flag_cancelsort = true;
                    }
                }
            }

            if(intval($status) == 3){
                $need_status  = [2];
                if(in_array($old_status,$need_status)){
                    $flag = true;
                    $flag_sort = true;
                }
            }
            if(intval($status) == 4){
                $need_status  = [2,3];
                if(in_array($old_status,$need_status)){
                    $flag = true;
                }

            }
            if(intval($status) == 7){
                $need_status  = [2,3,4,6];
                if(in_array($old_status,$need_status)){
                    $flag = true;
                    //执行退款逻辑
                    if($order->orderno != "" && $order->refundno == ""){
                        $order->refundno = $order->generateOutRefundNo(); //额外生成退款编号
                    }

                    if($refundmoney!= "" && $refundmoney>0 && $refundmoney<= $order->paymoney){
                        //合法
                        $order->refundmoney = $refundmoney;
                    }else{
                        if($refundmoney== ""){
                            //取默认值
                            $order->refundmoney = $order->paymoney;
                        }else{
                            $this->error('退款金额填写有误，退款金额refundmoney不能大于顾客实际实付的金额paymoney，且为正数。请检查后重试。',null,403);
                        }
                    }
                    //TODO 开始退款，此处为微信方面的退款逻辑 事务
                    //后续只需要验证微信支付的退款订单是否完全匹配此处status=7的退款订单即可
                    $pay = new PayHelper();
                    $res = $pay->WeChatRefund($order->paymoney,$order->refundmoney,$order->orderno,$order->refundno);
                    //TODO 解读res回复内容
                    if($res !== false){
                        //读取res内容
                        $output_info .= json_encode($res);
                    }

                    //退款需要扣除用户已经获得的积分数，若扣除积分数后积分小于0，则可后续通知管理员。
                    //开始扣除已派发的积分
                    $diff_score = $order->have_get_score;

                    if($diff_score>0){
                        //已经发放的积分大于0才继续操作积分
                        Score::updateScoreByUid($order->userid,$diff_score,2,"订单退款后扣除已派发的积分",$aid);
                    }

                }
            }
            /* 弃用状态8
            if(intval($status) == 8){
                $need_status  = [6];
                if(in_array($old_status,$need_status)){
                    $flag = true;
                    //拒绝退款逻辑，通知用户退款被拒绝
                }
            }*/

            if(!$flag){
                $this->error('该订单更新状态所需的前置状态不对。无法更新为指定的状态。',null,401);
            }elseif (intval($status) == 4){
                //订单状态更新为4【已完成】，则使用户获得积分，变更order表的have_get_score字段，并更新score表，以及用户的score字段值
                //去除设置的返订单的比例
                $scorerate = new Setting();
                $scorerate = $scorerate->where('field','scorerate')->where('sysfield',1)->where('status',1)->value('value');
                $scorerate =  floatval($scorerate);
                if($scorerate > 0 && $scorerate <=1){
                    $order_total_moneny = $order->money >0 ?$order->money  :0;
                    //开始派发积分
                    $order->have_get_score = intval(floor($order_total_moneny * $scorerate)); //向下取整

                    if($order->have_get_score >0 ){
                        Score::updateScoreByUid($order->userid,$order->have_get_score,1,"完成订单获得积分",$aid);
                    }
                }

            }

            $order->status = intval($status);
        }




        //执行变更订单备注
        if($otherinfo != ""){
            $order->otherinfo = $otherinfo;
        }

        //执行变更预计交付时间
        if($getcartime != ""){
            $order->getcartime = $getcartime;
        }

        //变客户预留信息：身份号、称呼、电话号
        if($idnumber != "" ){
            if(strlen($idnumber) != 18){
                $this->error('请填写正确的18位身份证号',null,407);
            }
            $order->idnumber = $idnumber;
        }

        if($nickname != ""){
            if(strlen($nickname) <=1){
                $this->error('请填写完整的用户姓名',null,407);
            }
            $order->nickname = $nickname;
        }

        if($phone != ""){
            if(strlen($phone) != 11 || !is_numeric($phone)){
                $this->error('更改的手机号必须为11位数字',null,407);
            }
            $order->phone = $phone;
        }

        //变更门店
        if($storeid != "" && is_numeric($storeid)){
            $order->storeid = $storeid;
        }

        //执行变更订单状态
        if($treatysids != ""){
            $order->treatysids = $treatysids;
        }


        //变更商品选择颜色、版本、添加件(重新算价 并更新money)


        //首先看看是以商品价格为准，还是颜色价格为准，还是具体的版本价格为准：
        /*
        $pid = $order->pid;
        $product = new \app\model\Product();
        $product = $product->find(intval($pid));
        $base_price = $product->price;
        */
        if($colorid != "" || $vid != "" || $addids!=""){ //【colorid、vid、addids】必须全部传完
            $price = 0;
            //根据配置重新算出价格/或清空添加件
            if($vid != "" && is_numeric($vid) ){
                $version = new Productversion();
                $version = $version->find(intval($vid));
                $price = $version->price;
            }
            if($price == 0){
                //如果此时价格还为0，则是因为商品颜色旗下没有具体的版本，则以颜色的标价为实际价格
                if($colorid != "" && is_numeric($colorid)  ){
                    $color = new Productcateprice();
                    $color = $color->find(intval($colorid));
                    $price = $color->price;
                }
            }

            if($addids !=="" ){
                $addtion = new  Productaddition();
                $addpay = $addtion->where('id','in',$addids)->where('status',1)->sum('addpay');
                $price = $price + $addpay;
            }

            if($price > 0 ){
                //更改配置成功，核算出最终订单总价
                $order->money = $price;
                $order->priceid = $colorid;
                $order->versionid = $vid;
                $order->additionids = $addids;
            }
        }


        // 使用事务保护锁车排序生成和保存的原子性
        Db::startTrans();
        try {
            //2->3
            if($flag_sort === true){
                //更新锁车排名
                $order2 = new  \app\model\Order();
                $sortnum = $order2->where('pid',$order->pid)->max('sortnum');
                if(is_numeric($sortnum)  && $sortnum > 0 ){
                    $order->sortnum = $sortnum+1;
                }

                // 生成同商品lock_sort（悲观锁防并发）
                $maxLockSort = Db::name('order')->where('pid', $order->pid)->lock(true)->max('lock_sort');
                $newLockSort = ($maxLockSort ? $maxLockSort : 0) + 1;
                $order->lock_sort = $newLockSort;
                $order->lock_time = date("Y-m-d H:i:s");

                // 计算预计发货时间
                $goodsId = intval($order->pid);
                $productName = Db::name('goods')->where('id', $goodsId)->value('name');
                if($productName){
                    $deliveryDate = \app\service\DeliveryRule::getExpectedDeliveryDate($productName, $newLockSort, $goodsId);
                    $order->expected_delivery_date = $deliveryDate !== '' ? $deliveryDate : null;
                }
            }

            //3->2
            if($flag_cancelsort === true){
                //取消锁车排名，更新下单时间为现在的时间(24小时锁车重新计时)
                $order->sortnum = 0 ;
                $order->lock_sort = null;
                $order->lock_time = null;
                $order->expected_delivery_date = null;
                $order->createtime = date("Y-m-d H:i:s", strtotime('now'));
            }

            //1->5
            if($flag_closeorder === true){
                $order->closetime = date("Y-m-d H:i:s", strtotime('now'));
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
                }
                */
            }

            if(intval($status) == 4){
                $order->finishtime = date("Y-m-d H:i:s", strtotime('now'));
                $data=[
                    'oid'       =>  intval($oid),
                    'sid'       =>  $order->storeid,
                    'type'      =>  2,
                    'treatysids'=>  $treatysids

                ];
                $orderverify=new \app\model\Orderverify();
                $orderverify->save($data);
            }
            $order->save();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            $this->error('操作失败：'.$e->getMessage(),null,500);
            return;
        }

        // 锁车成功后发送短信通知（仅商品开启弹窗时发送）
        if($flag_sort === true){
            $showPopup = Db::name('goods')->where('id', intval($order->pid))->value('show_popup');
            if ($showPopup) {
                try {
                    \app\service\SmsService::sendLockSms($order);
                    $output_info .= ' sms_sent:true';
                } catch (\Exception $e) {
                    $output_info .= ' sms_sent:false reason:'.$e->getMessage();
                }
            } else {
                $output_info .= ' sms_skipped:popup_disabled';
            }
        }

        // 退款通过：将ip限制表中对应的退款申请记录(action=2)更新为退款通过(action=3)
        if(intval($status) == 7){
            try {
                Db::name('order_ip_limit')
                    ->where('oid', intval($oid))
                    ->where('action', 2)
                    ->update(['action' => 3]);
            } catch (\Exception $e) {
                // IP记录失败不阻塞
            }
        }

        $this->success("管理员更新订单信息成功！output:".$output_info,$order,1);
    }



    /**
     * 84.超管更新某个已完成订单信息的凭证
     * @param int $aid
     * @param int $oid
     * @param string $treatysids
     */
    public function updateTreatyByOid($aid, $oid,$treatysids=""){
        //验证管理员是否越权
        $power_flag = self::checkPower($aid,84);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }


        $order  = new  \app\model\Order();
        $order =  $order->where('status',4)->find(intval($oid));
        //参数有效性验证
        if($treatysids == ""){
            $this->error('需要上传凭证资源列表，请检查后重试。',null,402);
        }
        if(!empty($order)){
            $order->treatysids = $treatysids;
            $order->save();
            $this->success("管理员更新订单信息成功！",$order,1);
        }else{
            $this->error('未找到订单或者变更的订单状态不为已完成状态（只允许超管主动变更已完成状态的订单）。请检查后重试。',null,403);
        }
    }

    /**
     * 88.超管回退已完成订单信息的凭证（到已锁车）状态
     * @param int $aid
     * @param int $oid
     * @param string $treatysids
     */
    public function backTreatyByOid($aid, $oid){
        //验证管理员是否越权
        $power_flag = self::checkPower($aid,88);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }
        $order  = new  \app\model\Order();
        $order =  $order->where('status',4)->find(intval($oid));
        //参数有效性验证
        if(!empty($order)){
            $order->treatysids = '';
            $order->status = 3;
            $order->save();
            $this->success("管理员更新订单信息成功！",$order,1);
        }else{
            $this->error('未找到该已完成状态的订单。请检查后重试。',null,403);
        }
    }



    private function checkPowerByAid($aid,$powerid){
        return true;
    }



    public function mytest()
    {


/*
        $now = time();
        //(1)过时的待支付订单会被主动关闭
        $delay_nopay_order = new \app\model\Order();
        $delay_nopay_order->where('status',1)
            ->where('createtime','<',date("Y-m-d H:i:s", strtotime('- 30 minutes',$now)))
            ->update([
                'status' => 5,
                'closetime' => date("Y-m-d H:i:s", strtotime('now',$now))
            ]);
        //(2)过时没锁车的已支付的订单会被主动锁车，并生成排名
        $delay_nolock_order = new \app\model\Order();
        $nolock_orders_ids = $delay_nolock_order->where('status',2)
            ->where('createtime','<',date("Y-m-d H:i:s", strtotime('- 3 days',$now)))
            ->column('id');
        foreach ($nolock_orders_ids as $oid){
            //自动为已经锁车完成但没有获得排名的生成排名
            $current_sortnum = $delay_nolock_order->where('status',3)->max('sortnum');
            $delay_nolock_order->where('id',$oid)->update([
                'status' => 3,
                'locktime' => date("Y-m-d H:i:s", strtotime('now')),
                'sortnum' => $current_sortnum+1
            ]);
        }
*/


        //(3)审核通过但未退款的订单，会被触发退款
        $all_norefund_order = new \app\model\Order();
        $all_norefund_order = $all_norefund_order->where('status', 3)->where('prepay','<>',null)->where('openid','<>',null)->column('orderno');


        //$all_norefund_order = ['zxwx25030111325999979'];

        foreach ($all_norefund_order as $orderno) {
            $payHelper = new PayHelper();
            //逐个查询订单状态
            $resData = $payHelper->getOrderStatus($orderno);

            if ($resData['status'] !== false) {
                $this_order = new \app\model\Order();
                if(isset($resData['openid']) && $resData['openid']!=""){
                    $paytime = $resData['paytime'];
                    $openid = $resData['openid'];
                    $tradestate = $resData['tradestate'];
                    $stateinfo = $resData['stateinfo'];
                    $this_order = $this_order->where('orderno',$orderno)->find();
                    $this_order->paytime = date("Y-m-d H:i:s" ,strtotime($paytime));
                    $this_order->openid = $openid;
                    $this_order->stateinfo = $stateinfo;
                    $this_order->tradestate = $tradestate;
                    $this_order->save();
                }


                //微信方面的支付状态：SUCCESS--支付成功
                //REFUND--转入退款
                //NOTPAY--未支付
                //CLOSED--已关闭
                //REVOKED--已撤销(刷卡支付)
                //USERPAYING--用户支付中
                //PAYERROR--支付失败(其他原因，如银行返回失败)
                //ACCEPT--已接收，等待扣款(委托代扣)


                /*
                if ($tradestate === "SUCCESS") {
                    //进入退款状态
                    $refundno = $payHelper->generateOutRefundNo();

                    $order = new \app\model\Order();
                    $order->refundno = $refundno;
                    $this_order->save();

                    $payHelper->WeChatRefund($this_order->paymoney, $this_order->refundmoney, $this_order->orderno, $this_order->refundno);
                }

                if($tradestate === "REFUND"){


                    $order = new \app\model\Order();
                    $order->status  = 9;
                    $this_order->save();

                }elseif($tradestate === "NOTPAY"){
                    $order = new \app\model\Order();
                    $order->status  = 1;
                    $this_order->save();
                }elseif($tradestate === "CLOSED"){
                    $order = new \app\model\Order();
                    $order->status  = 5;
                    $this_order->save();
                }
                */

            }
        }
    }


/*

//               $norefund_order->where('id',$order['id'])->update([
//                   'paytime' => $paytime,
//                   'openid' => $openid,
//                   'tradestate' => $tradestate,
//                   'stateinfo' => $stateinfo
//               ]);





               if($tradestate !== 'REFUND'){
                   //如果没有退款，且早前生成了退款编号，则再次进行退款
                    if($order['refundno']!=""){
                        $res = $payHelper->WeChatRefund($order['paymoney'],$order['refundmoney'],$order['orderno'],$order['refundno']);
                    }
                   //TODO 解读res回复内容
                   if($res !== false){
                       //读取res内容
                      // $output_info .= json_encode($res);
                       array_push($refund_list_info,$res);
                   }
               }



            }






        }*/

       // $this->success('成功!',$refund_list_info,1);



    //}


    // public function testOrder($status="5",$size=200,$startTime="",$endTime=""){
    //     set_time_limit(0);
    //     // $startTime = date('Y-m-d') . ' 09:30:00';
    //     $startTime = $startTime!="" ? $startTime :'2026-03-21 00:00:00';
    //     $timestamp = time(); // 获取当前时间戳
    //      $endTime = $endTime!="" ?$endTime: date("Y-m-d H:i:s", $timestamp);

    //     $all_norefund_order = new \app\model\Order();
    //     $all_norefund_order = $all_norefund_order
    //         ->where('status', "in",$status)
    //         ->where('openid',null)
    //         ->where('prepay','<>',null)
    //         ->where('getstatus','<>',1)
    //          ->where('createtime','<',$endTime)
    //         ->where('createtime','>',$startTime)
    //         ->order('createtime','asc')
    //         ->limit($size)

    //         ->column('orderno');;
    //     $all_norefund_order2 = new \app\model\Order();
    //     $all_norefund_order2 = $all_norefund_order2
    //         ->where('status', "in",$status)
    //         ->where('openid',null)
    //         ->where('prepay','<>',null)
    //         ->where('getstatus','<>',1)
    //         ->where('createtime','<',$endTime)
    //         ->where('createtime','>',$startTime)
    //         ->order('createtime','asc')
    //         ->limit($size)
    //         ->getLastSql();

    //     var_dump($all_norefund_order2);

    //     $true_data=  [];
    //     $ignore_data = [];


    //     //逐个查询订单状态
    //     foreach ($all_norefund_order as $orderno) {



    //         $payHelper = new PayHelper();
    //         $resData = $payHelper->getOrderStatus($orderno);



    //         if ($resData['status'] !== false) {
    //             $this_order = new \app\model\Order();

    //             if(isset($resData['openid']) && $resData['openid']!=""){
    //                 $paytime = $resData['paytime'];
    //                 $openid = $resData['openid'];
    //                 $tradestate = $resData['tradestate'];
    //                 $stateinfo = $resData['stateinfo'];
    //                 $this_order = $this_order->where('orderno',$orderno)->find();
    //                 $this_order->paytime = date("Y-m-d H:i:s" ,strtotime($paytime));
    //                 $this_order->openid = $openid;
    //                 $this_order->stateinfo = $stateinfo;
    //                 $this_order->tradestate = $tradestate;
    //                 $this_order->getstatus= 1;
    //                 $this_order->save();
    //                 array_push($true_data,$this_order->openid.' '.$orderno.' '.$tradestate.' ') ;
    //             }

    //             if ($tradestate === "SUCCESS") {

    //             }

    //             if($tradestate === "REFUND"){

    //             }elseif($tradestate === "NOTPAY"){

    //             }elseif($tradestate === "CLOSED"){

    //             }

    //         }else{
    //             $this_order = new \app\model\Order();
    //             $this_order = $this_order->where('orderno',$orderno)->find();
    //             $this_order->getstatus= 1;
    //             // $this_order->tradestate = "CLOSED";
    //             $this_order->save();
    //             array_push($ignore_data,$orderno);
    //         }
    //     }



    //     $all_norefund_order2 = new \app\model\Order();
    //     $all_norefund_order2 = $all_norefund_order2
    //              ->where('status', 'in',$status)
    //              ->where('openid',null)
    //              ->where('prepay','<>',null)
    //              ->where('getstatus','<>',1)
    //              ->where('createtime','<',$endTime)
    //              ->where('createtime','>',$startTime)
    //              ->order('createtime','asc')
    //         ->column('orderno');
    //     $data=[
    //         "status"    =>  $status,
    //         "resData_false"  =>   $ignore_data,
    //         "resData_true"  =>   $true_data,
    //     ];

    //     $this->success("成功,还剩条数：".count($all_norefund_order2),$data);
    // }

    //     public function testOrder($status="2,3",$size=200,$startTime="",$endTime=""){
    //     set_time_limit(0);
    //     // $startTime = date('Y-m-d') . ' 09:30:00';
    //     $startTime = $startTime!="" ? $startTime :'2026-03-21 00:00:00';
    //     $timestamp = time(); // 获取当前时间戳
    //      $endTime = $endTime!="" ?$endTime: date("Y-m-d H:i:s", $timestamp);

    //     $all_norefund_order = new \app\model\Order();
    //     $all_norefund_order = $all_norefund_order
    //         ->where('status', "in",$status)
    //         ->where('openid',null)
    //         ->where('prepay','<>',null)
    //         ->where('getstatus','<>',1)
    //          ->where('createtime','<',$endTime)
    //         ->where('createtime','>',$startTime)
    //         ->order('createtime','asc')
    //         ->limit($size)

    //         ->column('orderno');;
    //     $all_norefund_order2 = new \app\model\Order();
    //     $all_norefund_order2 = $all_norefund_order2
    //         ->where('status', "in",$status)
    //         ->where('openid',null)
    //         ->where('prepay','<>',null)
    //         ->where('getstatus','<>',1)
    //         ->where('createtime','<',$endTime)
    //         ->where('createtime','>',$startTime)
    //         ->order('createtime','asc')
    //         ->limit($size)
    //         ->getLastSql();

    //     var_dump($all_norefund_order2);

    //     $true_data=  [];
    //     $ignore_data = [];


    //     //逐个查询订单状态
    //     foreach ($all_norefund_order as $orderno) {



    //         $payHelper = new PayHelper();
    //         $resData = $payHelper->getOrderStatus($orderno);



    //         if ($resData['status'] !== false) {
    //             $this_order = new \app\model\Order();

    //             if(isset($resData['openid']) && $resData['openid']!=""){
    //                 $paytime = $resData['paytime'];
    //                 $openid = $resData['openid'];
    //                 $tradestate = $resData['tradestate'];
    //                 $stateinfo = $resData['stateinfo'];
    //                 $this_order = $this_order->where('orderno',$orderno)->find();
    //                 $this_order->paytime = date("Y-m-d H:i:s" ,strtotime($paytime));
    //                 $this_order->openid = $openid;
    //                 $this_order->stateinfo = $stateinfo;
    //                 $this_order->tradestate = $tradestate;
    //                 $this_order->getstatus= 1;
    //                 $this_order->gettime =  date("Y-m-d H:i:s" ,time());
    //                 $this_order->save();
    //                 array_push($true_data,$this_order->openid.' '.$orderno.' '.$tradestate.' ') ;
    //             }

    //             if ($tradestate === "SUCCESS") {

    //             }

    //             if($tradestate === "REFUND"){

    //             }elseif($tradestate === "NOTPAY"){

    //             }elseif($tradestate === "CLOSED"){

    //             }

    //         }else{
    //             $this_order = new \app\model\Order();
    //             $this_order = $this_order->where('orderno',$orderno)->find();
    //             $this_order->getstatus= 1;
    //             $this_order->gettime= date("Y-m-d H:i:s" ,time());
    //             // $this_order->tradestate = "CLOSED";
    //             $this_order->save();
    //             Db::name('order_err')->insert(
    //                 [
    //                     'orderno'   =>  $orderno,
    //                     'msg'       => "订单未支付，但已锁车或以完成"
    //                 ]
    //             );
    //             array_push($ignore_data,$orderno);
    //         }
    //     }



    //     $all_norefund_order2 = new \app\model\Order();
    //     $all_norefund_order2 = $all_norefund_order2
    //              ->where('status', 'in',$status)
    //              ->where('openid',null)
    //              ->where('prepay','<>',null)
    //              ->where('getstatus','<>',1)
    //              ->where('createtime','<',$endTime)
    //              ->where('createtime','>',$startTime)
    //              ->order('createtime','asc')
    //         ->column('orderno');
    //     $data=[
    //         "status"    =>  $status,
    //         "resData_false"  =>   $ignore_data,
    //         "resData_true"  =>   $true_data,
    //     ];

    //     $this->success("成功,还剩条数：".count($all_norefund_order2),$data);
    // }
        public function testOrder($status="4,6,7,9",$size=200,$startTime="",$endTime=""){
        set_time_limit(0);
        // $startTime = date('Y-m-d') . ' 09:30:00';
        $startTime = $startTime!="" ? $startTime :'2026-03-21 00:00:00';
        $timestamp = time(); // 获取当前时间戳
         $endTime = $endTime!="" ?$endTime: date("Y-m-d H:i:s", $timestamp);

        $all_norefund_order = new \app\model\Order();
        $all_norefund_order = $all_norefund_order
            ->where('status', "in",$status)
            ->where('openid',null)
            ->where('prepay','<>',null)
            ->where('getstatus','<>',1)
             ->where('createtime','<',$endTime)
            ->where('createtime','>',$startTime)
            ->order('createtime','asc')
            ->limit($size)

            ->column('orderno');;
        $all_norefund_order2 = new \app\model\Order();
        $all_norefund_order2 = $all_norefund_order2
            ->where('status', "in",$status)
            ->where('openid',null)
            ->where('prepay','<>',null)
            ->where('getstatus','<>',1)
            ->where('createtime','<',$endTime)
            ->where('createtime','>',$startTime)
            ->order('createtime','asc')
            ->limit($size)
            ->getLastSql();

        var_dump($all_norefund_order2);

        $true_data=  [];
        $ignore_data = [];


        //逐个查询订单状态
        foreach ($all_norefund_order as $orderno) {



            $payHelper = new PayHelper();
            $resData = $payHelper->getOrderStatus($orderno);



            if ($resData['status'] !== false) {
                $this_order = new \app\model\Order();

                if(isset($resData['openid']) && $resData['openid']!=""){
                    $paytime = $resData['paytime'];
                    $openid = $resData['openid'];
                    $tradestate = $resData['tradestate'];
                    $stateinfo = $resData['stateinfo'];
                    $this_order = $this_order->where('orderno',$orderno)->find();
                    $this_order->paytime = date("Y-m-d H:i:s" ,strtotime($paytime));
                    $this_order->openid = $openid;
                    $this_order->stateinfo = $stateinfo;
                    $this_order->tradestate = $tradestate;
                    $this_order->getstatus= 1;
                    $this_order->gettime =  date("Y-m-d H:i:s" ,time());
                    $this_order->save();
                    
                    array_push($true_data,$this_order->openid.' '.$orderno.' '.$tradestate.' ') ;
                }

                if ($tradestate === "SUCCESS") {

                }

                if($tradestate === "REFUND"){

                }elseif($tradestate === "NOTPAY"){

                }elseif($tradestate === "CLOSED"){

                }

            }else{
                $this_order = new \app\model\Order();
                $this_order = $this_order->where('orderno',$orderno)->find();
                $this_order->getstatus= 1;
                $this_order->gettime= date("Y-m-d H:i:s" ,time());
                // $this_order->tradestate = "CLOSED";
                $this_order->save();
            Db::name('order_err')->insert(
                        [
                            'orderno'   =>  $orderno,
                            'msg'       => "未支付"
                        ]
                    );
                array_push($ignore_data,$orderno);
            }
        }
        $all_norefund_order2 = new \app\model\Order();
        $all_norefund_order2 = $all_norefund_order2
                 ->where('status', 'in',$status)
                 ->where('openid',null)
                 ->where('prepay','<>',null)
                 ->where('getstatus','<>',1)
                 ->where('createtime','<',$endTime)
                 ->where('createtime','>',$startTime)
                 ->order('createtime','asc')
            ->column('orderno');
        $data=[
            "status"    =>  $status,
            "resData_false"  =>   $ignore_data,
            "resData_true"  =>   $true_data,
        ];

        $this->success("成功,还剩条数：".count($all_norefund_order2),$data);
    }

// public function testOrder(){
//         set_time_limit(0);
//         // $startTime = date('Y-m-d') . ' 09:30:00';
//          $startTime = '2026-03-22 00:00:00';
//         // $endTime=date('Y-m-d') . ' 18:39:00';

//         $all_norefund_order = new \app\model\Order();
//         $all_norefund_order = $all_norefund_order->where('status', 5)
//             ->where('openid',null)
//             ->where('prepay','<>',null)
//             ->where('getstatus','<>',1)
//             // ->where('createtime','<',$endTime)
//             ->where('createtime','>',$startTime)
//             ->order('createtime','asc')
//             ->limit(200)
//             ->column('orderno');
//         $data=  [];
//         $ignore_data = [];
        

//         //逐个查询订单状态
//         foreach ($all_norefund_order as $orderno) {



//             $payHelper = new PayHelper();
//             $resData = $payHelper->getOrderStatus($orderno);



//             if ($resData['status'] !== false) {
//                 $this_order = new \app\model\Order();

//                 if(isset($resData['openid']) && $resData['openid']!=""){
//                     $paytime = $resData['paytime'];
//                     $openid = $resData['openid'];
//                     $tradestate = $resData['tradestate'];
//                     $stateinfo = $resData['stateinfo'];
//                     $this_order = $this_order->where('orderno',$orderno)->find();
//                     $this_order->paytime = date("Y-m-d H:i:s" ,strtotime($paytime));
//                     $this_order->openid = $openid;
//                     $this_order->stateinfo = $stateinfo;
//                     $this_order->tradestate = $tradestate;
//                     $this_order->getstatus= 1;
//                     $this_order->save();
//                     array_push($data,$this_order->openid.' '.$orderno.' '.$tradestate.' ') ;
//                 }

                

//                 //微信方面的支付状态：SUCCESS--支付成功
//                 //REFUND--转入退款
//                 //NOTPAY--未支付
//                 //CLOSED--已关闭
//                 //REVOKED--已撤销(刷卡支付)
//                 //USERPAYING--用户支付中
//                 //PAYERROR--支付失败(其他原因，如银行返回失败)
//                 //ACCEPT--已接收，等待扣款(委托代扣)

//                 if ($tradestate === "SUCCESS") {

//                 }

//                 if($tradestate === "REFUND"){

//                 }elseif($tradestate === "NOTPAY"){

//                 }elseif($tradestate === "CLOSED"){

//                 }

//             }else{
//                 $this_order = new \app\model\Order();
//                 $this_order = $this_order->where('orderno',$orderno)->find();
//                 $this_order->getstatus= 1;
//                 // $this_order->tradestate = "CLOSED";
//                 $this_order->save();
//                 array_push($ignore_data,$orderno);
//             }
            
            
            
//         }


//         var_dump($data);
//         var_dump($ignore_data);
        
//         $all_norefund_order2 = new \app\model\Order();
//         $all_norefund_order2 = $all_norefund_order2->where('status', 5)
//             ->where('openid',null)
//             ->where('prepay','<>',null)
//             ->where('getstatus','<>',1)
//             // ->where('createtime','<',$endTime)
//             ->where('createtime','>',$startTime)
//             ->order('createtime','asc')
//             ->column('orderno');


//         $this->success("成功,还剩条数：".count($all_norefund_order2),$data);
//     }

//     public function testOrdera(){
//         set_time_limit(0);
//           $startTime = '2026-03-22 00:00:00';
//         // $endTime=date('Y-m-d') . ' 24:00:00';

//         $all_norefund_order = new \app\model\Order();
//         $all_norefund_order = $all_norefund_order->where('status', 'in','2,3')
//             ->where('openid',null)
//             ->where('prepay','<>',null)
//             ->where('getstatus','<>',1)
//             // ->where('createtime','<',$endTime)
//             ->where('createtime','>',$startTime)
//             ->order('createtime','asc')
//             ->limit(200)
//             ->column('orderno');
//         $data=  [];
//         $ignore_data = [];


//         //逐个查询订单状态
//         foreach ($all_norefund_order as $orderno) {



//             $payHelper = new PayHelper();
//             $resData = $payHelper->getOrderStatus($orderno);



//             if ($resData['status'] !== false) {
//                 $this_order = new \app\model\Order();

//                 if(isset($resData['openid']) && $resData['openid']!=""){
//                     $paytime = $resData['paytime'];
//                     $openid = $resData['openid'];
//                     $tradestate = $resData['tradestate'];
//                     $stateinfo = $resData['stateinfo'];
//                     $this_order = $this_order->where('orderno',$orderno)->find();
//                     $this_order->paytime = date("Y-m-d H:i:s" ,strtotime($paytime));
//                     $this_order->openid = $openid;
//                     $this_order->stateinfo = $stateinfo;
//                     $this_order->tradestate = $tradestate;
//                     $this_order->getstatus= 1;
//                     $this_order->save();
//                     array_push($data,$this_order->openid.' '.$orderno.' '.$tradestate.' ') ;
//                 }



//                 //微信方面的支付状态：SUCCESS--支付成功
//                 //REFUND--转入退款
//                 //NOTPAY--未支付
//                 //CLOSED--已关闭
//                 //REVOKED--已撤销(刷卡支付)
//                 //USERPAYING--用户支付中
//                 //PAYERROR--支付失败(其他原因，如银行返回失败)
//                 //ACCEPT--已接收，等待扣款(委托代扣)

//                 if ($tradestate === "SUCCESS") {

//                 }

//                 if($tradestate === "REFUND"){

//                 }elseif($tradestate === "NOTPAY"){

//                 }elseif($tradestate === "CLOSED"){

//                 }

//             }else{
//                 $this_order = new \app\model\Order();
//                 $this_order = $this_order->where('orderno',$orderno)->find();
//                 $this_order->getstatus= 1;
//                 // $this_order->tradestate = "CLOSED";
//                 $this_order->save();
//                 array_push($ignore_data,'err:'.$orderno);
//             }



//         }


//         var_dump($data);
//         var_dump($ignore_data);

//         $all_norefund_order2 = new \app\model\Order();
//         $all_norefund_order2 = $all_norefund_order2->where('status', 'in','5,6,7,8,9')
//             ->where('openid',null)
//             ->where('prepay','<>',null)
//             ->where('getstatus','<>',1)
//             // ->where('createtime','<',$endTime)
//             ->where('createtime','>',$startTime)
//             ->order('createtime','asc')
//             ->column('orderno');


//         $this->success("成功,还剩条数：".count($all_norefund_order2),$data);
//     }
    
    
//      public function testOrder3(){
//         $order_list = array("zxwx260321140337301764",
//             "zxwx260321122423706359",
//             "zxwx260321122323700371",
//             "zxwx260321122341702180",
//             "zxwx260321122240696028",
//             "zxwx260321121741666151",
//             "zxwx260321121324640462",
//             "zxwx260321121029622963",
//             "zxwx260321120216573627",
//             "zxwx260321115933557356",
//             "zxwx260321104012081254",
//             "zxwx260321104014081464",
//             "zxwx260321103336041681",
//             "zxwx260321103333041331",
//             "zxwx260321103332041254",
//             "zxwx260321103333041355",
//             "zxwx260321102857013725",
//             "zxwx260321101234915429");
//         $alldata = [];
//         foreach ($order_list as $orderno) {
//             $payHelper = new PayHelper();
//             //逐个查询订单状态
//             $resData = $payHelper->getOrderStatus($orderno);
//             if ($resData['status'] !== false) {
//                 $this_order = new \app\model\Order();
//                 if(isset($resData['openid']) && $resData['openid']!=""){
//                     $paytime = $resData['paytime'];
//                     $openid = $resData['openid'];
//                     $tradestate = $resData['tradestate'];
//                     $stateinfo = $resData['stateinfo'];

//                     $myinfo =  "orderno:".$orderno." ".'openid:'.$resData['openid']." tradestate:".$tradestate." ";
//                     array_push($alldata,$myinfo);
//                 }

//                 //微信方面的支付状态：SUCCESS--支付成功
//                 //REFUND--转入退款
//                 //NOTPAY--未支付
//                 //CLOSED--已关闭
//                 //REVOKED--已撤销(刷卡支付)
//                 //USERPAYING--用户支付中
//                 //PAYERROR--支付失败(其他原因，如银行返回失败)
//                 //ACCEPT--已接收，等待扣款(委托代扣)

//             }
//         }

//         var_dump($alldata);
//     }
    
//     public function testOrder4(){
//         $order_list = array("zxwx260321140337301764",
//             "zxwx260321122423706359",
//             "zxwx260321122323700371",
//             "zxwx260321122341702180",
//             "zxwx260321122240696028",
//             "zxwx260321121741666151",
//             "zxwx260321121324640462",
//             "zxwx260321121029622963",
//             "zxwx260321120216573627",
//             "zxwx260321115933557356",
//             "zxwx260321104012081254",
//             "zxwx260321104014081464",
//             "zxwx260321103336041681",
//             "zxwx260321103333041331",
//             "zxwx260321103332041254",
//             "zxwx260321103333041355",
//             "zxwx260321102857013725",
//             "zxwx260321101234915429");
//         $err_list=[];
//         foreach ($order_list as $orderno){
// //            $orderData=Db::table('temp_csv_orders')->where('orderno','=',$orderno)->find();
// //            if (!empty($orderData)){
//                 $payHelper = new PayHelper();
//                 $resData = $payHelper->getOrderStatus($orderno);
//                 if (isset($resData['openid'])){
//                     $User=new \app\model\User();
//                     $userData=$User->where('openid','=',$resData['openid'])->find();

//                     if (empty($userData)){
//                         $err_list[] = "{$orderno}：的用户{$resData['openid']}不存在";
//                       continue;
//                     }
//                           Db::table('temp_csv_orders')
//                         ->insert(['orderno'=>$orderno,'openid'=>$resData['openid'],'nickname'=>$userData['nickname'],'phone'=>$userData['phone'],'idnumber'=>$userData['idnumber'],'realname'=>$userData['realname']]);
//                 }

// //            }
         
//         }
//         var_dump($err_list);

//     }



















    /**************************************管理员面板*****************************************/





    /**
     * 管理员主动关闭某个订单（退款）
     * @param $aid
     * @param $oid
     */
    public function closeOrderAndRefundByOid($aid,$oid){


        $this->success("关闭订单成功！",null,1);
    }


    /**
     * 通过手机号进行查询
     */
//    public function user($phone=""){
//
//        $user = new  \app\model\User();
//        $user = $user->where('phone',$phone)
//            ->whereOr('openid',$phone)
//            ->field('id,openid,phone,nickname ,realname ,idnumber ')->where('status',1)->find();
//
//        $order = new \app\model\Order();
//        $order = $order->where('userid',$user['id'])->whereOr('phone',$phone)->field('id,name,phone,orderno,createtime,status,nickname,idnumber,otherinfo,storeid,priceid,sortnum')->select();
//
//
//
//        return view('',[
//            'user' => $user,
//            'order' => $order
//        ]);
//
//
//    }

    /**
     * @param string $orderno
     */
//    public function order($keyword = ""){
//        $order = new \app\model\Order();
//        $order = $order->where('orderno',$keyword)->whereOr('phone',$keyword)->field('id,name,phone,orderno,createtime,status,nickname,idnumber,otherinfo,storeid,openid,priceid,versionid,additionids,sortnum')->select();
//        return view('',[
//            'order' => $order
//        ]);
//    }

    /**
     * 申请退款列表
     */
//    public function refund(){
//        $order = new \app\model\Order();
//        $order = $order->field('id,name,phone,orderno,createtime,status,nickname,idnumber,otherinfo,storeid,priceid,sortnum')->where('status',6)->select();
//        return view('',[
//            'order' => $order
//        ]);
//    }

    /**
     *
     */
    public function allorder($status = ""){
        $order = new \app\model\Order();
        $order = $order->field('id,name,phone,orderno,createtime,status,nickname,idnumber,otherinfo,storeid,priceid,versionid,additionids,sortnum')->where('pid',3);

            if(is_numeric($status)){
                $order = $order->where('status',$status);
            }
        $order = $order->select();
        return view('',[
            'order' => $order
        ]);
    }


    public function cancelrefund($oid){
        $order = new \app\model\Order();
        $order = $order->where('status',6)->find($oid);
        if(empty($order)){
            echo '没有找到该订单信息或订单不属于正在申请退款状态！';
        }else{
            $order->status = 2 ;
            $order->save();
            echo '已将'.$order['nickname'].'（'.$order['orderno'].'）的订单回退到已付款状态。';
        }
    }



//    public function orderdata(){
//        $order = new \app\model\Order();
//
//        $data = [];
//        for($i= 1;$i<=9;$i++){
//            $num = $order->where('status',$i)->count('id');
//            array_push($data,[
//                'status' => $i,
//                'num' => $num
//            ]);
//        }
//
//
//        return view('',[
//            'order' => $data
//        ]);
//    }

    public function orderdata2(){
        $order = new \app\model\Order();

        $data = [];
        for($i= 1;$i<=9;$i++){
            $num = $order->where('status',$i)->where('pid',3)->count('id');
            array_push($data,[
                'status' => $i,
                'num' => $num
            ]);
        }


        return view('',[
            'order' => $data
        ]);
    }







    // public function getWxOrderInfo($orderno){
    //     $payHelper = new PayHelper();
    //     //逐个查询订单状态
    //     $resData = $payHelper->getOrderStatus($orderno);

    //     if ($resData['status'] !== false) {
    //         $this_order = new \app\model\Order();
    //         if (isset($resData['openid']) && $resData['openid'] != "") {
    //             var_dump($resData) ;
    //             return;
    //         }
    //     }
    //     echo '未从微信端查到信息！';
    //     return;
    // }

// public function getWxOrderInfo($orderno){
//         $payHelper = new PayHelper();
//         //逐个查询订单状态
//         $resData = $payHelper->getOrderStatus($orderno);

//         if ($resData['status'] !== false) {
//             $this_order = new \app\model\Order();
//             if (isset($resData['openid']) && $resData['openid'] != "") {
//                 var_dump($resData) ;
//                 if (isset($resData['tradestate']) &&$resData['tradestate']=='SUCCESS'){
// //                    var_dump($resData) ;
//                     return json_encode([
//                         'status'    => true,
//                         'payOpenid' => $resData['openid']
//                     ]);
//                 }
//                 return json_encode([
//                     'status'    => false,
//                     'payOpenid' => $resData['openid']
//                 ]);
//             }
//         }
//         echo '未从微信端查到信息！';
//         return json_encode([
//             'status'    => false,
//         ]);
//     }


 public function getWxOrderInfo($orderno){
        $payHelper = new PayHelper();
        //逐个查询订单状态
        $resData = $payHelper->getOrderStatus($orderno);

        if ($resData['status'] !== false) {
            $this_order = new \app\model\Order();
            if (isset($resData['openid']) && $resData['openid'] != "") {
                var_dump($resData) ;
                return ;
            }
        }
        var_dump($resData) ;
        echo '未从微信端查到信息！';
        return;
    }

    /**
     * 获取微信支付状态
     * @author john
     * @param int $orderno 订单id
     */
    public function getWxOrderInfoByNom($orderno){
        $payHelper = new PayHelper();
        //逐个查询订单状态
        $resData = $payHelper->getOrderStatus($orderno);

        if ($resData['status'] !== false) {
            $this_order = new \app\model\Order();
            if (isset($resData['openid']) && $resData['openid'] != "") {
                return [
                    'status'   =>   true,
                    'tradestate' => $resData['tradestate'],
                    'payOpenid' =>  $resData['payOpenid']
                ];
            }
        }

        return ['status'   =>   false,];
    }











    public function dealData(){
        $order = new \app\model\Order();
        $order = $order->where('status', 'in',[5])
            ->where('getstatus',0)
            ->where('prepay','<>',null)
            ->where('openid',null)
            ->where('sortnum',0)
            ->column('orderno');

        foreach ($order as $orderno) {
            $payHelper = new PayHelper();
            //逐个查询订单状态
            $resData = $payHelper->getOrderStatus($orderno);
            if ($resData['status'] !== false) {
                $this_order = new \app\model\Order();
                if (isset($resData['openid']) && $resData['openid'] != "") {
                    $paytime = $resData['paytime'];
                    $openid = $resData['openid'];
                    $tradestate = $resData['tradestate'];
                    $stateinfo = $resData['stateinfo'];

                    //微信方面的支付状态：SUCCESS--支付成功
                    //REFUND--转入退款
                    //NOTPAY--未支付
                    //CLOSED--已关闭
                    //REVOKED--已撤销(刷卡支付)
                    //USERPAYING--用户支付中
                    //PAYERROR--支付失败(其他原因，如银行返回失败)
                    //ACCEPT--已接收，等待扣款(委托代扣)

                    $status = 2 ;

                    if($tradestate == "REFUND"){
                        $status = 9;
                    }

                    /*
                    $order3 = new \app\model\Order();
                    $sortnum = $order3->where('orderno',$orderno)->where('openid',$openid)->max('sortnum');
                    if($tradestate == "SUCCESS" && $sortnum>0){
                        $status = 3;
                    }elseif ($tradestate == "SUCCESS" && $sortnum == 0){
                        $status = 2;
                    }

                    */


                    if($tradestate == "NOTPAY"){
                        $status = 1;
                    }

                    if($tradestate == "CLOSED"){
                        $status = 5;

                    }



                    $same_order = new \app\model\Order();
                    $same_order->where('orderno',$orderno)->update([
                        'paytime' => date("Y-m-d H:i:s", strtotime($paytime)),
                        'openid' => $openid,
                        'stateinfo' => $stateinfo,
                        'tradestate' => $tradestate,
                        'status' => $status,
                        'getstatus' => 1,
                        'gettime' => date("Y-m-d H:i:s", strtotime('now'))
                    ]);
                }
            }
        }

    }


    public function dealNopayOrder(){
        $now = time();

        //(1)过时的待支付订单会被主动关闭
        $delay_nopay_order = new \app\model\Order();

        /*
        $delay_nopay_order->where('status',1)
            ->where('createtime','<',date("Y-m-d H:i:s", strtotime('- 30 minutes',$now)))
            ->update([
                'status' => 5,
                'closetime' => date("Y-m-d H:i:s", strtotime('now',$now))
            ]);
        */

        $order = $delay_nopay_order->where('status',1)
            ->where('pid',3)
            ->where('getstatus',0)
            ->where('createtime','<',date("Y-m-d H:i:s", strtotime('- 30 minutes',$now)))
            ->column('orderno');

        foreach ($order as $orderno) {
            $payHelper = new PayHelper();
            //逐个查询订单状态
            $resData = $payHelper->getOrderStatus($orderno);
            if ($resData['status'] !== false) {
                $this_order = new \app\model\Order();
                if (isset($resData['openid']) && $resData['openid'] != "") {
                    $paytime = $resData['paytime'];
                    $openid = $resData['openid'];
                    $tradestate = $resData['tradestate'];
                    $stateinfo = $resData['stateinfo'];

                    //微信方面的支付状态：SUCCESS--支付成功
                    //REFUND--转入退款
                    //NOTPAY--未支付
                    //CLOSED--已关闭
                    //REVOKED--已撤销(刷卡支付)
                    //USERPAYING--用户支付中
                    //PAYERROR--支付失败(其他原因，如银行返回失败)
                    //ACCEPT--已接收，等待扣款(委托代扣)

                    $status = 5;

                    if ($tradestate == "SUCCESS") {
                        $status = 2;
                    }


                    if ($tradestate == "REFUND") {
                        $status = 9;
                    }

                    if ($tradestate == "NOTPAY") {
                        $status = 5;
                    }

                    if ($tradestate == "CLOSED") {
                        $status = 5;
                    }

                    $same_order = new \app\model\Order();
                    $same_order->where('orderno', $orderno)->update([
                        'paytime' => date("Y-m-d H:i:s", strtotime($paytime)),
                        'openid' => $openid,
                        'stateinfo' => $stateinfo,
                        'tradestate' => $tradestate,
                        'status' => $status,
                        'getstatus' => 1,
                        'gettime' => date("Y-m-d H:i:s", strtotime('now')),
                        'remote'    =>0,
                    ]);
                    echo '更新订单：' . $orderno . ":" . $tradestate . " status:" . $tradestate . 'paytime:' . date("Y-m-d H:i:s", strtotime($paytime)) . "<br/>";
                } else {

                    $same_order = new \app\model\Order();
                    $same_order->where('orderno', $orderno)->update([
                       // 'status' => 5,
                        'getstatus' => 1,
                        'gettime' => date("Y-m-d H:i:s", strtotime('now')),
                        'remote'    =>0,
                    ]);

                    echo '关闭订单：' . $orderno.'\n';
                }
            }else{
                $same_order = new \app\model\Order();
                $same_order->where('orderno', $orderno)->update([
                    'status' => 5,
                    'getstatus' => 1,
                    'remote'    =>0,
                    'gettime' => date("Y-m-d H:i:s", strtotime('now'))
                ]);
                echo '关闭订单：' . $orderno."<br/>";
            }

        }


    }


    /**
     * 生成订单表格
     * @param array $data
     * @param string $aid
     * @return string
     */
    public function generateExcelTest($data=[],$aid="",$export_type=""){
        $total = count($data);
        if($total>10000){
            $this->error('数据有误，暂不支持导出大于10000行的数据！(总计'.$total.'条数据。)',null,403);
        }
        if($aid === ""){
            $this->error('管理员id参数必须有值。',null,405);
        }

        $admin_model = new \app\model\Admin();
        $admin = $admin_model->find(intval($aid));
        $admin_name = $admin->username;
        $current_time = date("Y-m-d H:i:s", strtotime('now'));
        $current_date = date("Y-m-d", strtotime('now'));


        set_time_limit(0);
        if($export_type === "maintenance"){
            $path = ROOT_PATH.'public/uploads/excel/template/order_tmp_maintenance.xlsx';
        }else{
            $path = ROOT_PATH.'public/uploads/excel/template/order_tmp.xlsx';
        }
        // 检查文件是否存在
        if (!file_exists($path)) {
            //文件不存在
            $this->error('文件不存在('.$path.')，请检查后重试！',null,501);
        }
        $generate_path_folder = ROOT_PATH.'public/uploads/excel/download/';

        $yearMonthDir = date('Y-m'); // 例如：2023-04
        $targetDir = $generate_path_folder . $yearMonthDir; // 完整的目标目录路径
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true); // 第三个参数为true时，会尝试创建所有父目录
        }


        $rand_string  = uniqid();
        $sourceFile_name="订单数据导出".$total."条(".$current_date.")-".$rand_string ;
        $desc = $sourceFile_name." By:".$admin_name;
        $suffix = ".xlsx";
        $sourceFile = $sourceFile_name.$suffix;

        $new_path = $targetDir.'/'.$sourceFile;
        if (!copy($path, $new_path)) {
            $this->error('复制文件时出错，请检查后重试！',null,502);
        }

        /** PHPExcel_IOFactory */
        require_once  ROOT_PATH.'extend/PHPExcel/PHPExcel/IOFactory.php';
        //判断xls还是xlxs
        $type = substr($path,-4);
        if($type == '.xls'){
            $inputFileType = 'Excel5';
        }elseif ($type == 'xlsx'){
            $inputFileType = 'Excel2007';
        }else{
            $this->error('读取表格文件失败，文件格式不正确！',null,402);
        }
        $reader = PHPExcel_IOFactory::createReader($inputFileType);
        $PHPExcel = $reader->load($new_path);
        $sheet = $PHPExcel->getSheet(0);
        //$total_rows_num = $sheet->getHighestRow();

        //导出
        $objWriter = PHPExcel_IOFactory::createWriter($PHPExcel,$inputFileType);
        $objActSheet = $PHPExcel->setActiveSheetIndex(0);

        $PHPExcel->getProperties()->setCreator($admin_name);
        $PHPExcel->getProperties()->setTitle($sourceFile_name);
        $PHPExcel->getProperties()->setSubject($desc);
        $status_name = [
            '待支付',
            '已支付',
            '已锁车',
            '已完成',
            '订单关闭',
            '申请退款中',
            '退款审核通过',
            '退款拒绝',
            '退款到账'
        ];
        $createtepyData=[
            '1'     =>  '小程序内正常订单',
            '2'     =>  '非正常类型导入订单'
        ];
        for ($i=0;$i<$total;$i++){
            $row = $data[$i];

            $objActSheet->setCellValue('A'.($i+2),$row['id']);
            $objActSheet->setCellValue('B'.($i+2),$row['sortnum']);

            $objActSheet->setCellValue('C'.($i+2),$row['orderno']);
            $objActSheet->setCellValue('D'.($i+2),$row['name']);

            $objActSheet->setCellValue('E'.($i+2),$row['colorname']);
            $objActSheet->setCellValue('F'.($i+2),$row['versionname']);
            $objActSheet->setCellValue('G'.($i+2),$row['additionnames']);

            $objActSheet->setCellValue('H'.($i+2),$row['createtime']);

            $objActSheet->setCellValue('I'.($i+2),$row['nickname']);
            $objActSheet->setCellValue('J'.($i+2),$row['phone']);

            $objActSheet->setCellValue('K'.($i+2),"'".$row['idnumber']);

            $objActSheet->setCellValue('L'.($i+2),$row['store_name']);
            $objActSheet->setCellValue('M'.($i+2),$row['otherinfo']);
            $objActSheet->setCellValue('N'.($i+2),isset($createtepyData[$row['createtype']]) ? $createtepyData[$row['createtype']] : '未知');

            $status_name_current = $row['status']>=1 && $row['status']<=9?$status_name[$row['status']-1] : "未知状态";
            $objActSheet->setCellValue('O'.($i+2),$status_name_current);
            $objActSheet->setCellValue('P'.($i+2),$row['lock_time']);

            if($export_type === "maintenance"){
                $objActSheet->setCellValue('Q'.($i+2), isset($row['lock_sort']) ? $row['lock_sort'] : '');
                $objActSheet->setCellValue('R'.($i+2), isset($row['expected_delivery_date']) ? $row['expected_delivery_date'] : '');
            }
        }
        $objWriter->save($new_path);

        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $rootUrl = $protocol . '://' . $host;

        $file_url = $rootUrl.'/public/uploads/excel/download/'.$yearMonthDir.'/'.$sourceFile;

        $dealtask_model = new Dealtask();
        $dealtask_model->insert([
            'name' => '订单数据导出任务',
            'desc' => $desc,
            'url' => $file_url,
            'updatetime' =>$current_time,
            'dealtime' => $current_time,
            'finishtime' => $current_time,
            'status' => 3,
            'aid' => $aid
        ]);
        return $file_url;
        /*
        $filename = '订单导入模板.xlsx'; //basename($path);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        */
    }


    /**
     * 管理员下载订单导入模板文件
     */
    public function downloadExcelTemplate()
    {
        $path = ROOT_PATH.'public/uploads/excel/template/ordertmp.xlsx';
        // 检查文件是否存在
        if (file_exists($path)) {
            $filename = '订单导入模板.xlsx'; //basename($path);
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . filesize($path));
            readfile($path);
        }else{
            //文件不存在
            $this->error('文件不存在('.$path.')，请检查后重试！',null,401);
        }
    }


    /**
     * 由表格文件ID导入订单
     * @param int $fileid
     * @param int $adminid
     */
    public function createOrderByFileid($fileid,$adminid){
        $source_model = new Source();
        $is_exist = $source_model->where('status',1)->where('type',3)->find($fileid);
        if($is_exist == "" || empty($is_exist)){
            $this->error('读取表格文件失败，未找到该文件！',null,401);
        }
        //读取表格信息
        $path = ROOT_PATH.$is_exist['fileurl'];
        //得到数据列
        /** PHPExcel_IOFactory */
        require_once  ROOT_PATH.'extend/PHPExcel/PHPExcel/IOFactory.php';
        //判断xls还是xlxs
        $type = substr($path,-4);
        if($type == '.xls'){
            $inputFileType = 'Excel5';
        }elseif ($type == 'xlsx'){
            $inputFileType = 'Excel2007';
        }else{
            $this->error('读取表格文件失败，文件格式不正确！',null,402);
        }

        //TODO 开始处理表格数据
        $reader = PHPExcel_IOFactory::createReader($inputFileType);
        $PHPExcel = $reader->load($path);
        $sheet = $PHPExcel->getSheet(0);

        //将数据重新整理
        //得到第一行的数据
        //$highestColumn = $sheet->getHighestColumn(); // 取得总列数
       // $highestColumn = PHPExcel_Cell::columnIndexFromString($highestColumn);
        $title_arr = ['orderno','name','pid','priceid','createtime','nickname','phone','idnumber','storeid','otherinfo','status','sortnum','userid'];


        for($i=0;$i<count($title_arr);$i++){
            $asciiValue = ord('A') + $i;
            $char = chr($asciiValue);
            $cell_value = $sheet->getCell($char.'1')->getValue();
            if($cell_value != $title_arr[$i]){
                $this->error($char.'1为固定值：'.$cell_value,null,401);
            }
        }
        $err_list = [];
        $err_row_list = [];
        $suc_row_num = 0;

        $totalRows = $sheet->getHighestRow();
        for ($k=2;$k<=$totalRows;$k++){
            $rowData = [];
            for ($j=0;$j<count($title_arr);$j++){
                $asciiValue = ord('A') + $j;
                $char = chr($asciiValue);
                $cell_value = $sheet->getCell($char.$k)->getValue();
                $rowData[$title_arr[$j]] = $cell_value;
            }

            //todo 处理行数据
            $userid = $rowData['userid'];
            if($userid == ""){
                //找出userid来
                $user_model = new \app\model\User();
                $user = $user_model->where('phone',$rowData['phone'])->where('status',1)->find();
                if(empty($user)){
                    //没有用户则创建用户
                    if($rowData['phone'] != ""){
                        $userid = $user_model->insertGetId([
                            'phone' => $rowData['phone'],
                            'nickname' => $rowData['nickname'],
                            'realname' => $rowData['nickname'],
                            'idnumber' => $rowData['idnumber'],
                            'status' => 1
                        ]);
                    }else{
                        //未找到用户，忽略此行数据
                        $err_string = '第'.$k.'行，创建用户时检测到手机号为空，忽略本行数据。';
                        array_push($err_list,$err_string);
                        array_push($err_row_list,$k);
                        continue;
                    }
                }else{
                    //存在用户则直接赋值
                    $userid = $user->id;
                }

                //检测有没相同订单号
                $order_model = new  \app\model\Order();
                $order_is_exist = $order_model->where('orderno',$rowData['orderno'])->find();
                if(!empty($order_is_exist)){
                    $err_string = '第'.$k.'行，创建订单时检测到订单号已有重复数据，忽略本行数据。';
                    array_push($err_list,$err_string);
                    array_push($err_row_list,$k);
                    continue;
                }

                //开始导入订单
                //'orderno','name','pid','priceid','createtime','nickname','phone','idnumber','storeid','otherinfo','status','sortnum','userid'


                if($rowData['orderno'] == ""){
                    $err_string = '第'.$k.'行，未填写订单号，忽略本行数据。';
                    array_push($err_list,$err_string);
                    array_push($err_row_list,$k);
                    continue;
                }



                if(strlen($rowData['phone']) != 11){
                    $err_string = '第'.$k.'行，手机号('.$rowData['phone'].')需为11位数字，忽略本行数据。';
                    array_push($err_list,$err_string);
                    array_push($err_row_list,$k);
                    continue;
                }

                if(strlen($rowData['idnumber']) != 18){
                    $err_string = '第'.$k.'行，身份证号('.$rowData['idnumber'].')需为18位，忽略本行数据。';
                    array_push($err_list,$err_string);
                    array_push($err_row_list,$k);
                    continue;
                }



                $sortnum = $order_model->where('pid',$rowData['pid'])->max('sortnum');
                $sortnum = $sortnum + 1;

                $createtime = \PHPExcel_Shared_Date::ExcelToPHP($rowData['createtime']);
                $createtime = gmdate("Y-m-d H:i:s",$createtime) ;
                $insertData = [
                    'userid' => $userid,
                    'orderno' => $rowData['orderno'],
                    'pid' => $rowData['pid'],
                    'name' => $rowData['name'],
                    'priceid' => $rowData['priceid'],
                    'createtime' => $createtime,
                    'paytime' => $createtime ,
                    'nickname' => $rowData['nickname'],
                    'phone' => $rowData['phone'],
                    'idnumber' => $rowData['idnumber'],
                    'storeid' => $rowData['storeid'],
                    'otherinfo' => $rowData['otherinfo'],
                    'status' => in_array($rowData['status'],[1,2,3,4,5,6,7,8,9])?$rowData['status']:5,
                    'sortnum' => $sortnum,
                    'createtype' => 2
                ];

                if($rowData['status'] == 3){
                    $insertData['locktime'] = $createtime;
                }
                $res = $order_model->insert($insertData);
                if($res){
                    $suc_row_num ++ ;
                }

            }else{
                $user = new \app\model\User();
                $user = $user->find(intval($userid));
                if(empty($user)){
                    //未找到用户，忽略此行数据
                    $err_string = '第'.$k.'行，未找到指定userid为（'.$userid.'）的用户，忽略本行数据。';
                    array_push($err_list,$err_string);
                    array_push($err_row_list,$k);
                    continue;
                }
            }
        }

//        foreach ($sheet->getRowIterator(2) as $row){
//            $cellIterator = $row->getCellIterator();
//            $cellIterator->setIterateOnlyExistingCells(false);//遍历所有单元格
//        }

        $this->success('读取文件成功！共导入成功'.$suc_row_num.'条数据，导入失败'.count($err_row_list).'条数据。',[
            'suc_num' => $suc_row_num,
            'err_info' => $err_list,
            'err_row' => $err_row_list
        ],1);

    }

    /**
     * 批量导入订单（直接上传Excel文件）
     * 表头：orderno, name, pid, priceid, createtime, nickname, phone, idnumber, storeid, otherinfo, status, sortnum, userid
     */
    public function importOrderByFile(){
        $file = $this->request->file('file');
        if(empty($file)){
            $this->error('请上传文件',null,400);
        }

        $path = $file->getRealPath();
        $ext = strtolower(pathinfo($file->getOriginalName(), PATHINFO_EXTENSION));

        require_once ROOT_PATH.'extend/PHPExcel/PHPExcel/IOFactory.php';

        if($ext == 'xls'){
            $inputFileType = 'Excel5';
        }elseif($ext == 'xlsx'){
            $inputFileType = 'Excel2007';
        }else{
            $this->error('文件格式不正确，请上传xls或xlsx文件',null,400);
        }

        $reader = \PHPExcel_IOFactory::createReader($inputFileType);
        $PHPExcel = $reader->load($path);
        $sheet = $PHPExcel->getSheet(0);

        $title_arr = ['orderno','name','pid','priceid','createtime','nickname','phone','idnumber','storeid','otherinfo','status','sortnum','userid'];

        // 校验表头
        for($i=0;$i<count($title_arr);$i++){
            $asciiValue = ord('A') + $i;
            $char = chr($asciiValue);
            $cell_value = $sheet->getCell($char.'1')->getValue();
            if($cell_value != $title_arr[$i]){
                $this->error('表头格式不正确，'.$char.'1应为：'.$title_arr[$i].'，实际为：'.$cell_value,null,401);
            }
        }

        $err_list = [];
        $suc_row_num = 0;
        $totalRows = $sheet->getHighestRow();

        if($totalRows < 2){
            $this->error('文件中没有数据',null,400);
        }

        for ($k=2;$k<=$totalRows;$k++){
            $rowData = [];
            for ($j=0;$j<count($title_arr);$j++){
                $asciiValue = ord('A') + $j;
                $char = chr($asciiValue);
                $cell_value = $sheet->getCell($char.$k)->getValue();
                $rowData[$title_arr[$j]] = $cell_value;
            }

            $userid = $rowData['userid'];
            if($userid == ""){
                $user_model = new \app\model\User();
                $user = $user_model->where('phone',$rowData['phone'])->where('status',1)->find();
                if(empty($user)){
                    if($rowData['phone'] != ""){
                        $userid = $user_model->insertGetId([
                            'phone' => $rowData['phone'],
                            'nickname' => $rowData['nickname'],
                            'realname' => $rowData['nickname'],
                            'idnumber' => $rowData['idnumber'],
                            'status' => 1
                        ]);
                    }else{
                        $err_list[] = '第'.$k.'行，创建用户时检测到手机号为空，忽略本行数据。';
                        continue;
                    }
                }else{
                    $userid = $user->id;
                }
            }else{
                $user = new \app\model\User();
                $user = $user->find(intval($userid));
                if(empty($user)){
                    $err_list[] = '第'.$k.'行，未找到指定userid为（'.$userid.'）的用户，忽略本行数据。';
                    continue;
                }
            }

            $order_model = new \app\model\Order();
            $order_is_exist = $order_model->where('orderno',$rowData['orderno'])->find();
            if(!empty($order_is_exist)){
                $err_list[] = '第'.$k.'行，订单号已有重复数据，忽略本行数据。';
                continue;
            }

            if($rowData['orderno'] == ""){
                $err_list[] = '第'.$k.'行，未填写订单号，忽略本行数据。';
                continue;
            }

            if(strlen($rowData['phone']) != 11){
                $err_list[] = '第'.$k.'行，手机号('.$rowData['phone'].')需为11位数字，忽略本行数据。';
                continue;
            }

            if(strlen($rowData['idnumber']) != 18){
                $err_list[] = '第'.$k.'行，身份证号('.$rowData['idnumber'].')需为18位，忽略本行数据。';
                continue;
            }

            $sortnum = $order_model->where('pid',$rowData['pid'])->max('sortnum');
            $sortnum = $sortnum + 1;

            $createtime = \PHPExcel_Shared_Date::ExcelToPHP($rowData['createtime']);
            $createtime = gmdate("Y-m-d H:i:s",$createtime);
            $insertData = [
                'userid' => $userid,
                'orderno' => $rowData['orderno'],
                'pid' => $rowData['pid'],
                'name' => $rowData['name'],
                'priceid' => $rowData['priceid'],
                'createtime' => $createtime,
                'paytime' => $createtime,
                'nickname' => $rowData['nickname'],
                'phone' => $rowData['phone'],
                'idnumber' => $rowData['idnumber'],
                'storeid' => $rowData['storeid'],
                'otherinfo' => $rowData['otherinfo'],
                'status' => in_array($rowData['status'],[1,2,3,4,5,6,7,8,9])?$rowData['status']:5,
                'sortnum' => $sortnum,
                'createtype' => 2
            ];

            if($rowData['status'] == 3){
                $insertData['locktime'] = $createtime;
            }
            $res = $order_model->insert($insertData);
            if($res){
                $suc_row_num++;
            }
        }

        $this->success('导入完成', [
            'success_count' => $suc_row_num,
            'fail_count' => count($err_list),
            'fail_rows' => $err_list,
        ], 1);
    }

    /**
     * 单个维护订单排序和预计发货时间
     */
    public function updateDeliveryInfo($oid, $delivery_sort = null, $expected_delivery_date = null){
        if(empty($oid)){
            $this->error('缺少订单ID',null,400);
        }

        $order = Db::name('order')->where('id', intval($oid))->find();
        if(empty($order)){
            $this->error('订单不存在',null,404);
        }

        $updateData = [];

        // 从POST获取参数，区分"未传"和"传空值清除"
        $delivery_sort_input = $this->request->post('delivery_sort', '__NOT_SET__');
        $expected_delivery_date_input = $this->request->post('expected_delivery_date', '__NOT_SET__');

        if($delivery_sort_input !== '__NOT_SET__'){
            if($delivery_sort_input !== null && $delivery_sort_input !== ''){
                $delivery_sort_val = intval($delivery_sort_input);
                // 校验同商品内唯一性（排除自身）
                $exists = Db::name('order')
                    ->where('delivery_sort', $delivery_sort_val)
                    ->where('pid', $order['pid'])
                    ->where('id', '<>', intval($oid))
                    ->find();
                if($exists){
                    $this->error('生产序号已重复，请重新输入',null,400);
                }
                $updateData['delivery_sort'] = $delivery_sort_val;
            }else{
                $updateData['delivery_sort'] = null;
            }
        }

        if($expected_delivery_date_input !== '__NOT_SET__'){
            if($expected_delivery_date_input !== null && $expected_delivery_date_input !== ''){
                // 校验日期格式
                if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expected_delivery_date_input)){
                    $this->error('预计发货时间格式不正确，请使用YYYY-MM-DD格式',null,400);
                }
                $updateData['expected_delivery_date'] = $expected_delivery_date_input;
            }else{
                $updateData['expected_delivery_date'] = null;
            }
        }

        if(empty($updateData)){
            $this->error('没有需要更新的字段',null,400);
        }

        Db::name('order')->where('id', intval($oid))->update($updateData);
        $this->success('更新成功');
    }

    /**
     * 批量导入订单排序和预计发货时间（Excel）
     * 部分导入：成功的入库，失败的生成Excel供下载查看
     */
    public function importDeliveryInfo(){
        $file = $this->request->file('file');
        if(empty($file)){
            $this->error('请上传文件',null,400);
        }

        $path = $file->getRealPath();
        $ext = strtolower(pathinfo($file->getOriginalName(), PATHINFO_EXTENSION));

        require_once ROOT_PATH.'extend/PHPExcel/PHPExcel/IOFactory.php';

        if($ext == 'xls'){
            $inputFileType = 'Excel5';
        }elseif($ext == 'xlsx'){
            $inputFileType = 'Excel2007';
        }else{
            $this->error('文件格式不正确，请上传xls或xlsx文件',null,400);
        }

        $reader = \PHPExcel_IOFactory::createReader($inputFileType);
        $PHPExcel = $reader->load($path);
        $sheet = $PHPExcel->getSheet(0);
        $totalRows = $sheet->getHighestRow();

        if($totalRows < 2){
            $this->error('文件中没有数据',null,400);
        }

        // 解析数据：A=订单编号, B=生产序号
        $importData = [];
        $failRows = [];
        $sortValues = [];     // 文件内已收集的生产序号，按商品分组（用于文件内查重）
        $ordernoValues = [];  // 文件内已收集的订单编号（用于文件内查重）

        for($k = 2; $k <= $totalRows; $k++){
            $orderno = trim((string)$sheet->getCell('A'.$k)->getValue());
            $delivery_sort = trim((string)$sheet->getCell('B'.$k)->getValue());

            if(empty($orderno)){
                continue; // 跳过空行
            }

            // 校验订单编号在文件内不重复
            if(in_array($orderno, $ordernoValues)){
                $failRows[] = [
                    'orderno' => $orderno,
                    'delivery_sort' => $delivery_sort,
                    'reason' => "订单编号 {$orderno} 在文件内重复"
                ];
                continue;
            }
            $ordernoValues[] = $orderno;

            // 校验订单编号存在
            $order = Db::name('order')->where('orderno', $orderno)->find();
            if(empty($order)){
                $failRows[] = [
                    'orderno' => $orderno,
                    'delivery_sort' => $delivery_sort,
                    'reason' => "订单编号 {$orderno} 不存在"
                ];
                continue;
            }

            // 校验生产序号在同商品内唯一
            $pid = $order['pid'];
            if($delivery_sort !== ''){
                $delivery_sort_int = intval($delivery_sort);
                // 文件内同商品不重复
                if(isset($sortValues[$pid]) && in_array($delivery_sort_int, $sortValues[$pid])){
                    $failRows[] = [
                        'orderno' => $orderno,
                        'delivery_sort' => $delivery_sort,
                        'reason' => "生产序号 {$delivery_sort_int} 在文件内同商品中重复"
                    ];
                    continue;
                }
                $sortValues[$pid][] = $delivery_sort_int;

                // 与数据库中同商品的订单不冲突（排除当前订单自身）
                $conflict = Db::name('order')
                    ->where('delivery_sort', $delivery_sort_int)
                    ->where('pid', $pid)
                    ->where('orderno', '<>', $orderno)
                    ->find();
                if($conflict){
                    $failRows[] = [
                        'orderno' => $orderno,
                        'delivery_sort' => $delivery_sort,
                        'reason' => "生产序号 {$delivery_sort_int} 已被同商品订单 {$conflict['orderno']} 使用"
                    ];
                    continue;
                }
            }

            $importData[] = [
                'orderno' => $orderno,
                'order_id' => $order['id'],
                'delivery_sort' => $delivery_sort !== '' ? intval($delivery_sort) : null,
            ];
        }

        if(empty($importData) && empty($failRows)){
            $this->error('文件中没有有效数据',null,400);
        }

        // 批量更新成功的数据
        $successCount = 0;
        if(!empty($importData)){
            Db::startTrans();
            try{
                foreach($importData as $item){
                    Db::name('order')->where('id', $item['order_id'])->update([
                        'delivery_sort' => $item['delivery_sort'],
                    ]);
                }
                Db::commit();
                $successCount = count($importData);
            }catch(\Exception $e){
                Db::rollback();
                $this->error('导入失败：'.$e->getMessage(),null,500);
            }
        }

        // 如果有失败数据，生成失败Excel文件
        $failFileUrl = '';
        if(!empty($failRows)){
            $failFileUrl = $this->generateFailExcel($failRows);
        }

        $this->success('导入完成', [
            'success_count' => $successCount,
            'fail_count' => count($failRows),
            'fail_rows' => $failRows,
            'fail_file_url' => $failFileUrl
        ], 1);
    }

    /**
     * 生成导入失败数据的Excel文件
     */
    private function generateFailExcel($failRows){
        require_once ROOT_PATH.'extend/PHPExcel/PHPExcel/IOFactory.php';

        $PHPExcel = new \PHPExcel();
        $sheet = $PHPExcel->setActiveSheetIndex(0);

        // 表头
        $sheet->setCellValue('A1', '订单编号');
        $sheet->setCellValue('B1', '生产序号');
        $sheet->setCellValue('C1', '失败原因');

        // 表头加粗
        $headerStyle = [
            'font' => ['bold' => true],
        ];
        $sheet->getStyle('A1:C1')->applyFromArray($headerStyle);

        // 设置列宽
        $sheet->getColumnDimension('A')->setWidth(25);
        $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->getColumnDimension('C')->setWidth(40);

        // 写入数据
        for($i = 0; $i < count($failRows); $i++){
            $row = $failRows[$i];
            $sheet->setCellValue('A'.($i+2), $row['orderno']);
            $sheet->setCellValue('B'.($i+2), $row['delivery_sort']);
            $sheet->setCellValue('C'.($i+2), $row['reason']);
        }

        // 保存文件
        $yearMonthDir = date('Y-m');
        $downloadDir = ROOT_PATH.'public/uploads/excel/download/'.$yearMonthDir;
        if(!file_exists($downloadDir)){
            mkdir($downloadDir, 0777, true);
        }

        $fileName = '导入失败数据_'.date('Ymd_His').'_'.uniqid().'.xlsx';
        $filePath = $downloadDir.'/'.$fileName;

        $objWriter = \PHPExcel_IOFactory::createWriter($PHPExcel, 'Excel2007');
        $objWriter->save($filePath);

        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        return $protocol.'://'.$host.'/public/uploads/excel/download/'.$yearMonthDir.'/'.$fileName;
    }


}
