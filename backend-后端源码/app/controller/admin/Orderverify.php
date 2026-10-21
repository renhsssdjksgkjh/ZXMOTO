<?php

namespace app\controller\admin;

use app\BaseController;
use app\model\Indeximg;
use app\model\Productaddition;
use app\model\Productversion;
use app\model\Source;
use GuzzleHttp\Client;
use think\console\command\Version;
use think\Exception;
use think\facade\Config;
use think\facade\Db;


class Orderverify extends BaseController
{
    public function index(){
        return "hello orderverify!";
    }

    //获取待审核列表(没有上传发票图片，但用户支付完成)
    public function getAuditOrderverify()
    {

        $oid = request()->post('oid');
        $sid = request()->post('sid');

        $orderverify = new \app\model\Orderverify();


        $whereLike = $orderverify->where('type', 2);

        $orderverifyMsg = $this->orderverifyLikeSql($oid, $sid, $whereLike);

        $data = $this->getOne($orderverifyMsg,0);
//        $latestOrder = [];
//        foreach ($orderverifyMsg as $list) {
//            $orderId = $list->orderMsg[0]->id;
//            if ($list->orderMsg[0]->verifytype == 0) {
//                // 如果还没有，或者当前这条更新
//                if (!isset($latestOrder[$orderId]) || strtotime($list->createtime) > strtotime($latestOrder[$orderId]->createtime)) {
//                    $latestOrder[$orderId] = $list;
//                }
//            }
//        }
//        $data= array_values($latestOrder);

        $this->success("获取成功", [
            'data' => $data,
            'count' => sizeof($data)
        ], 1);
    }

    //获得历史审核（已驳回 已通过）列表
    public function getHistoryVerifyList(){

        $oid=request()->post('oid');
        $sid=request()->post('sid');

        $orderverify=new \app\model\Orderverify();
        $whereLike=$orderverify->where('type','<>',2);
        $data=$this->orderverifyLikeSql($oid,$sid,$whereLike);
        $this->success("获取成功",[
            'data'           =>  $data,
            'count'          =>  $data->count()
        ],1);
    }

    //获取审核通过列表
    public function getOkOrderverify(){
        $oid=request()->post('oid');
        $sid=request()->post('sid');
        $orderverify=new \app\model\Orderverify();

        $whereLike=$orderverify->where('type',1);
        $orderverifyMsg=$this->orderverifyLikeSql($oid,$sid,$whereLike);

        $data = $this->getOne($orderverifyMsg,1);
//        $latestOrder = [];
//        foreach ($orderverifyMsg as $list) {
//            $orderId = $list->orderMsg[0]->id;
//            if ($list->orderMsg[0]->verifytype == 1) {
//                // 如果还没有，或者当前这条更新
//                if (!isset($latestOrder[$orderId]) || strtotime($list->createtime) > strtotime($latestOrder[$orderId]->createtime)) {
//                    $latestOrder[$orderId] = $list;
//                }
//            }
//        }
//        $data= array_values($latestOrder);

        $this->success("获取成功",[
            'data'           =>  $data,
            'count'          =>  sizeof($data)
        ],1);
    }

    //获取审核驳回列表
    public function getReturnOrderverify(){
        $oid=request()->post('oid');
        $sid=request()->post('sid');
        $orderverify=new \app\model\Orderverify();

        $whereLike=$orderverify->where('type',0);
        $orderverifyMsg=$this->orderverifyLikeSql($oid,$sid,$whereLike);
        $data = $this->getOne($orderverifyMsg,2);;
//        foreach ($orderverifyMsg as $list){
//            if ($list->orderMsg[0]->verifytype==0){
//                $data[]=$list;
//            }
//        }
        $this->success("获取成功",[
            'data'           =>  $data,
            'count'          =>  sizeof($data)
        ],1);
    }

    //获得全部审核记录列表
    public function getAllOrderverify(){
        $oid=request()->post('oid');
        $sid=request()->post('sid');
        $orderverify=new \app\model\Orderverify();

        $whereLike=$orderverify->where('status',1);
        $data=$this->orderverifyLikeSql($oid,$sid,$whereLike);;
        $this->success("获取成功",[
            'data'           =>  $data,
            'count'          =>  $data->count()
        ],1);
    }



    //获取审核详情（订单信息，审核的发票图片，时间轴）
    public function getOrderverifyDetails(){
        $oid = trim(request()->post('oid',''));//订单id
        $id=trim(request()->post('id',''));//审核表id
        if (empty($oid) && empty($id)) {
            $this->error("订单id或者审核id不能为空!!!!");
        }
        $orderverify=new \app\model\Orderverify();
        $data=$orderverify->where('oid',intval($oid))
                          ->where('id',intval($id))
                          ->field("id, oid as orderMsg,type,reason,createtime,status,treatysids")
                          ->find();
        if (!$data) {
            $this->error("未找到对应的审核记录");
        }
        //时间轴
        $timeMsg=$orderverify->where('oid',intval($oid))
                             ->order('createtime', 'desc')
                             ->hidden(['sid','treatysids'])
                             ->select();
        $data->setAttr('timeMsg', $timeMsg);
        $this->success("查询成功",[
            'data'          =>  $data
        ],1);
    }

    //通过审核
    public function traverseOrderverify(){
        $oid = trim(request()->post('oid',''));//订单id
        $aid=trim(request()->post('aid',''));
        $order=new \app\model\Order();
        $orderverify=new \app\model\Orderverify();
        $orderMsg=$order->where('id',intval($oid))->where('verifytype',0)->find();

        $orderverifyMsg=$orderverify->field("id,oid,createtime,treatysids as imgs")
                                    ->where('oid',intval($oid))
                                    ->order('createtime','DESC')
                                    ->find();
        if (!$orderMsg){
            $this->error("订单不存在");
        }
        $orderData=[
            'verifytype'    =>  1,
            'verifyid'      =>  intval($aid),
            'remote'        =>  0

        ];
        $orderverifyData=[
            'oid'           => $orderMsg->id,
            'sid'           =>  intval($orderMsg->storeid),
            'treatysids'    =>  $orderverifyMsg->imgs,
            'type'          =>  1,
        ];
        $order->where('id',intval($oid))->update($orderData);
        $orderverify->save($orderverifyData);
        $this->success("审核通过",[],1);
    }

    //申请审核驳回
    public function rejectOrderverify(){
        $oid = trim(request()->post('oid',''));//订单id
        $aid=trim(request()->post('aid',''));
        $reason=request()->post('reason');

        if (empty($reason)){$this->error("驳回信息不能为空!!!");}

        $order=new \app\model\Order();
        $orderverify=new \app\model\Orderverify();
        //获取订单详细
        $orderMsg=$order->where('id',intval($oid))->where('verifytype',0)->find();
        //获取最新审核信息
        $orderverifyMsg=$orderverify->field("id,oid,createtime,treatysids as imgs")
            ->where('oid',intval($oid))
            ->order('createtime','DESC')
            ->find();
        if (!$orderMsg){
            $this->error("订单不存在");
        }
        $orderData=[
            'verifyid'      =>  intval($aid),
            'verifytype'     =>  2,
            'remote'        =>  0
        ];
        $orderverifyData=[
            'oid'           => $orderMsg->id,
            'sid'           =>  intval($orderMsg->storeid),
            'treatysids'    =>  $orderverifyMsg->imgs,
            'type'          =>  0,
            'reason'        =>  $reason
        ];
        $order->where('id',intval($oid))->update($orderData);
        $orderverify->save($orderverifyData);
        $this->success("驳回审核",[],1);
    }

    //上传审核发票
    public function upOrderverifyInvoice(){
        $index=new \app\controller\Index($this->app);
        $aid=request()->post('aid');
        $odid=request()->post('id');
        if (empty($odid)){
            return json([
                'code'          =>  100,
                'msg'           =>  "请输入审核id",
            ]);
        }

        try {

            $orderverify=new \app\model\Orderverify();
            $orderverifyMsg=$orderverify->field("id,oid,createtime,treatysids,sid as source")
                ->where('id',$odid)
                ->where('type','<>',1)
                ->order('createtime','DESC')
                ->find();
            if (!$orderverifyMsg){
                return json([
                    'code'          =>  100,
                    'msg'           =>  "该审核已通过，无需再次上传发票!!!",
                ]);
            }

            $source = $this->reorganizeFiles($_FILES['source']);


            $sids=[];
            //保存资源路径
            foreach ($source as $list){
                $sourceModel=new Source();
                $msg=$index->imageuploader($list);
                if (empty($msg)) {$this->error("背景图片上传失败，请重新上传");}
                $msg['adminid']=intval($aid);
                $sourceModel->save($msg);
                $sid=$sourceModel->id;
                $sids[]=$sid;
            }

            //新增图片信息
//            foreach ($sids as $id){
//                $indexImg= new Indeximg();
//                $indexImgData=[
//                    'imgsid'    =>  intval($id)
//                ];
//                $indexImg->save($indexImgData);
//
//            }
            $idString = implode(',', $sids);
            //修改审核记录
            $orderverifyData=[
                'oid'           =>  $orderverifyMsg->oid,
                'sid'           =>  $orderverifyMsg->source,
                'type'          =>  2,
                'treatysids'    =>  $idString
            ];
            $orderverify->save($orderverifyData);
            //修改订单信息
            $order=new \app\model\Order();
            $orderData=[
                'treatysids'    =>  $idString,
                'verifytype'     =>  0,
                'remote'        =>  0
            ];
            $order->where('id',intval($orderverifyMsg->oid))->update($orderData);

            return json([
                'code'          =>  200,
                'msg'           =>  "上传成功",
            ]);
        }catch (\Exception $e){
            return json([
                'code'          => 100,
                'msg'           => '上传错误',
                'data'          => $e->getMessage()
            ]);
        }
    }

    //多图片上传
    private function reorganizeFiles(array $files)
    {
        $reorganized = [];
        $fileCount = count($files['name']);

        for ($i = 0; $i < $fileCount; $i++) {
            $reorganized[] = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i]
            ];
        }

        return $reorganized;
    }

//    public function getOrderverifyListByStoreId(){
//        $oid=request()->post('oid');
//        if (!intval($oid)>0){
//            return json([
//                'code'  =>  100,
//                'msg'   =>  '请输入正确的订单id'
//            ]);
//        }
//        $order = new \app\model\Order();
//        $data=$order->where('oid',$oid)->select();
//
//    }
    //查询时的拼装
    private function orderverifyLikeSql($oid,$sid,$whereLike){
//        $order=new \app\model\Order();
//        //
//        $orderMsg=$order->where('verifytype',intval($verifytype))->select();
        $data=[];
//        foreach ($orderMsg as $list){
//
//            $oid= $list->id;
//        }
        $whereLike->where('status',1);
        if (!empty($sid)){
//            $sid = intval($sid);
                $whereLike->where('sid','in',$sid);
        }

        if (!empty($oid)){
//            $oid = intval($oid);
//            if ($oid>0){
                $whereLike->where('oid',$oid);
//            }

        }

           return $whereLike->field('id,oid as orderMsg , type,reason,createtime,status,treatysids')
//                            ->limit(($page-1)*$num,$num)
                            ->select();

    }

    protected function getOne($orderverifyMsg,$type)
    {
        $latestOrder = [];
        foreach ($orderverifyMsg as $list) {
            $orderId = $list->orderMsg[0]->id;
            if ($list->orderMsg[0]->verifytype == intval($type)) {
                // 如果还没有，或者当前这条更新
                if (!isset($latestOrder[$orderId]) || strtotime($list->createtime) > strtotime($latestOrder[$orderId]->createtime)) {
                    $latestOrder[$orderId] = $list;
                }
            }
        }
        return array_values($latestOrder);
    }

//    public function geturl(){
//        $config = Config::get('cms.dynamicsUrl');
//        $client = new Client(['timeout' => 30, 'verify' => false]);// 禁用SSL证书验证]);  // 30秒超时
//        try {
//            $response =$client->get($config['url']);
//
//            // 解析响应JSON
//            $data = json_decode($response->getBody()->getContents(), true);
//
//
//            if (empty($data['gatewayUrl'])) {
//                throw new Exception('获取动态路径失败!!!');
//            }
//            if (empty($data['tokenUrl'])) {
//                throw new Exception('获取动态路径失败!!!');
//            }
//            return $data;
//        }catch (\Exception $e){
//            throw new Exception('认证服务不可用: ' . $e->getMessage());
//        }
//    }
    public function geturl(){
        $config = Config::get('cms.dynamicsUrl');
        $client = new Client([
            'timeout' => 30,
            'verify' => false  // 禁用SSL证书验证
        ]);
        $response = $client->get('https://apigateway.yonyoucloud.com/open-auth/dataCenter/getGatewayAddress?tenantId=zkiv52ci');
        $data = json_decode($response->getBody()->getContents(), true);



//        if (empty($data['gatewayUrl']) || empty($data['tokenUrl'])) {
//            throw new Exception('获取动态路径失败!!!');
//        }
        return $data['data']['gatewayUrl'];

//        try {
//
//        } catch (\Exception $e) {
//            throw new Exception('认证服务不可用: ' . $e->getMessage());
//        }
    }



    public function getToKen()
    {
        $config =Config::get('cms.auth');
        $client = new Client(['timeout' => 30,'verify' => false]);
        try {
            //获取毫秒级时间戳
            $dateTime = new \DateTime();
            $milliTimestamp = $dateTime->getTimestamp() * 1000 + (int)($dateTime->format('u') / 1000);


            $appKey=$config['appKey'];
            $appSecret=$config['appSecret'];
            $timestamp=$milliTimestamp;
            $signature=$this->generateSignature($appKey,$appSecret,$timestamp);
//            ?suiteKey=2312313-21fb-4156-8b73-12323&suiteTicket=121212121212&tenantId=test1&timestamp=1547192727928&signature=7OzDhux%2FyJQt%2B9K2GK4E8YuX%2Fl30NYcnsbEO8D%2F0jCc%3D

            $url=$config['url'].'?appKey='.$appKey.'&timestamp='.$timestamp.'&signature='.$signature;

            $response =$client->get($url);
            $data = json_decode($response->getBody()->getContents(), true);

            // 检查令牌是否存在
//            if (empty($data['access_token'])) {
//                throw new Exception('获取token失败!!!');
//            }
            return $data['data']['access_token'];
        }catch (\Exception $e){
            throw new Exception('无法获取token: ' . $e->getMessage());
        }
    }

    protected function generateSignature(
        string $appKey,
        string $appSecret,
        int $timestamp
    ): string {
        // 1. 构建参数数组并排除空值
        $params = [
            'appKey'    => $appKey,
            'timestamp' => (string)$timestamp,  // 转为字符串确保类型一致
        ];

        // 2. 按参数名升序排序
//        ksort($params);

        // 3. 拼接参数名和参数值（关键修正）
        $message = '';
        foreach ($params as $key => $value) {
            // 如需跳过空值可加: if ($value !== '' && $value !== null)
            $message .= $key . $value;
        }

        // 4. HmacSHA256 加密（返回二进制）
        $hmac = hash_hmac('sha256', $message, $appSecret, true);

        // 5. Base64 编码
        $base64 = base64_encode($hmac);

        // 6. URLEncode
        return urlencode($base64);
    }

    //远程发送
    public function syncData(array $dataList){
        if (empty($dataList)) {
            throw new Exception('发送数据不能为空');
        }

        $accessToken = $this->getToKen();
        $apiConfig = Config::get('cms.api');
        $apiUrl=$apiConfig['url'].'?access_token='.$accessToken;
        $client = new Client([
            'timeout' => 15, // 请求超时时间
            'verify' => false,
            'headers' => [
                'Content-Type' => 'application/json',
                // 如果需要双重认证可添加：'Authorization' => 'Bearer ' . $accessToken
            ]
        ]);
        $response = $client->post($apiUrl, [
            'query' => [
                'access_token' => $accessToken  // URL参数
            ],
            'json' => [  // 关键修改：使用json参数自动编码
                'data' => $dataList  // 根据CMS要求添加外层结构
            ]
        ]);
//        if (!$response->getStatusCode() === 200){
//            return '发送失败';
//        }
        return  json_decode($response->getBody()->getContents(), true);
    }

    //获取dms店铺数据
    public function getNewList(){

        $accessToken = $this->getToKen();
        $apiUrl='https://c1.yonyoucloud.com/iuap-api-gateway/yonbip/digitalModel/merchant/newlist?access_token='.$accessToken;
        $client = new Client([
            'timeout' => 15, // 请求超时时间
            'verify' => false,
            'headers' => [
                'Content-Type' => 'application/json',
                // 如果需要双重认证可添加：'Authorization' => 'Bearer ' . $accessToken
            ]
        ]);
        $response = $client->post($apiUrl, [
            'query' => [
                'access_token' => $accessToken  // URL参数
            ],
            'json' => [  // 关键修改：使用json参数自动编码
                'data' => [
                    'pageSize'      =>  10000,
                    'pageIndex'     =>  2
                ]  // 根据CMS要求添加外层结构
            ]
        ]);
//        if (!$response->getStatusCode() === 200){
//            return '发送失败';
//        }
        return  json_decode($response->getBody()->getContents(), true);
    }


    public function orderText(){
//        $goodsVersionData=Productversion::select()->toArray();
        $data=\app\model\Order::where('id','<',4)->where('remote',0)->select()->toArray();
//        if (empty($data)){
//            return '数据为空';
//        }
//
//        foreach ($data as $value){
//            $goodsName='';
//            foreach ($goodsVersionData as $k){
//                if ($value['pid']==$k['id']){
//                    $goodsName=$k['name'];
//                    break;
//                }
//            }
//            if (empty($value['dmsId'])){
//                $datas=$this->montageData($value,'Insert',$goodsName);
//            }else{
//                $datas=$this->montageData($value,'Update',$goodsName);
//            }
//            $msg=$this->syncData($datas);
//            if (!empty($msg)){
//                $value['dmsDocument']=$msg['data']['code'];
//                $value['remote']=1;
//                \app\model\Order::where('id',$value['id'])->update($value);
//            }
//            sleep(2);
//        }



        // 一次性获取所有商品版本数据（）
//        $goodsVersionData = Productversion::select()->toArray();
//        $goodsVersionMap = array_column($goodsVersionData, 'name', 'id');
        $batchSize = 2; // 每批处理100条记录
        $page = 1;
        $storeData=$this->getNewList();


        if ($storeData['code']!=200){
            return json([
                'code'          => 100,
                'msg'           => '获取门店信息失败',
                'data'          => []
            ]);
        }
        $result = array_map(function($item) {
            // 处理数组
            if (!isset($item['id']) || !isset($item['code']) ||
                !isset($item['shortname']) || !isset($item['belongOrgCode'])) {
                return null;
            }

            // 获取 shortname 值
            $shortname = '';
            if (is_array($item['shortname']) && isset($item['shortname']['simplifiedName'])) {
                $shortname = $item['shortname']['simplifiedName'];
            } elseif (is_object($item['shortname']) && property_exists($item['shortname'], 'simplifiedName')) {
                $shortname = $item['shortname']->simplifiedName;
            }
            if (strpos($shortname, '-SH') !== false) {
                return null;
            }
            return [
                'id' => $item['id'],
                'code' => $item['code'],
                'shortname' => $shortname,
                'belongOrgCode' => $item['belongOrgCode']
            ];
        }, $storeData['data']);

        // 过滤掉 null 值
        $result = array_filter($result, function($item) {
            return $item !== null;
        });
        $datas=[];
//        do {
            // 分批查询订单数据
//            $data = \app\model\Order::where('status', '3')
//                ->where('remote', 0)
//                ->where('name','<>','内测专用商品（勿拍）')
////                ->whereNotNull('dmsId')
//                ->page($page, $batchSize)
//                ->select()
//                ->toArray();

//            if (empty($data)) {
//                break;
//            }

            // 处理当前批次数据
            $data=$this->processBatchData($data,$result);

//            $page++;
//            $datas[]=$data;
            // 每批处理完后稍作休息
            usleep(100000); // 休息0.1秒

//        } while (true);

        //获取dms上面的店铺

//        $datas = $this->getSKUList();
        return json($data);
//        return '上传成功';
    }

    //实际方法
    private function processBatchData($data,$storeData)
    {
        $updateData = [];

        foreach ($data as $value) {
            try {
                //判断是否上传
                $product=new \app\model\Product();
                $dmsStateResult = $product->where('id',$value['pid'])->where('status',1)->select()->toArray();
                if (empty($dmsStateResult)) {
                    \think\facade\Log::warning('商品不存在或状态不为1 - priceid: ' . $value['priceid']);
                    continue;
                }
                $dmsState = $dmsStateResult[0]['dmsState'];
                if (intval($dmsState)==1){
                    continue;
                }

                // 商品版本号Dms
//                $goodsName = $goodsVersionMap[$value['pid']] ?? '';
//                $goodsName=\app\model\Productversion::where('name',$value['versionname'])->select()->toArray()[0]['dmsCode'];
                $goodsVersionResult = \app\model\Productversion::where('name',$value['versionname'])->select()->toArray();
                if (empty($goodsVersionResult)) {
                    continue;
                }
                $goodsName = $goodsVersionResult[0]['dmsCode'];
                if (empty($goodsName)){
//                    $updateData[]=$goodsName;
                    continue;
                }

                if ($value['additionnames']!==""){
                    $additionResult = \app\model\Productaddition::where('name',$value['additionnames'])->select()->toArray();
                    if (!empty($additionResult)) {
                        $LGYS = $additionResult[0]['dmsName'];
                    } else {
                        $LGYS = "黑色";
//                        \think\facade\Log::warning('附加商品不存在，使用默认值 - additionnames: ' . $value['additionnames']);
                    }
                }else{
                    $LGYS="黑色";
                }

                foreach ($storeData as $k){
                    $msgs=[];
                    // 检查关键字段是否存在
                    if (!isset($value['store_name']) || !isset($k['shortname'])) {
                        \think\facade\Log::warning('关键字段缺失 - value[store_name]: ' . (isset($value['store_name']) ? '存在' : '不存在') . ', k[shortname]: ' . (isset($k['shortname']) ? '存在' : '不存在'));
                        continue;
                    }

//                    // 添加调试信息
//                    \think\facade\Log::info('调试信息 - value[store_name]: ' . json_encode($value['store_name']) . ' (类型: ' . gettype($value['store_name']) . ')');
//                    \think\facade\Log::info('调试信息 - k[shortname]: ' . json_encode($k['shortname']) . ' (类型: ' . gettype($k['shortname']) . ')');
//                    \think\facade\Log::info('调试信息 - 是否相等: ' . ($value['store_name'] == $k['shortname'] ? 'true' : 'false'));
//                    \think\facade\Log::info('调试信息 - 严格相等: ' . ($value['store_name'] === $k['shortname'] ? 'true' : 'false'));

                    // 更健壮的字符串比较方法 - 移除尾随中间点字符
                    $storeName = is_string($value['store_name']) ? trim($value['store_name']) : (string)$value['store_name'];
                    $shortName = is_string($k['shortname']) ? trim($k['shortname']) : (string)$k['shortname'];

                    // 移除尾随的中间点字符（·）
                    $storeName = rtrim($storeName, '·');

//                    \think\facade\Log::info('调试信息 - 处理后storeName: ' . json_encode($storeName));
//                    \think\facade\Log::info('调试信息 - 处理后shortName: ' . json_encode($shortName));

                    if($storeName == $shortName){
                        if (empty($value['dmsId'])) {
                            $datas = $this->montageData($value, 'Insert', $goodsName,$k,$LGYS);
//                            $msgs = $this->syncData($datas);
                        } else {
                            $datas = $this->montageData($value, 'Update', $goodsName,$k,$LGYS);
//                            $msgs = $this->syncData($datas);
                        }
                        break;
                    }
                }

                // 发送数据到远程
//                $msgs = $this->syncData($datas);

                if (!empty($msgs['data'])) {
                    $updateData[] = [
                        'id' => $value['id'],
                        'dmsId' => $msgs['data']['id'],
                        'dmsDocument' => $msgs['data']['code'],
                        'orderDetailsID' => $msgs['data']['orderDetails'][0]['id'],
                        'orderDetailPrices' => $msgs['data']['orderDetails'][0]['orderDetailPrices']['orderDetailId'],
                        'orderDetailDefineCharacterId' => $msgs['data']['orderDetails'][0]['orderDetailDefineCharacter']['id'],
                        'remote' => 1
                    ];
                }else{
                    \think\facade\Log::error('订单同步失败: ' .json_encode($msgs));
                }

//                sleep(2);
                $updateData[]=$datas;
//                \think\facade\Log::error('订单同步失败: ' . $updateData[0]['id']);
            } catch (\Exception $e) {
                \think\facade\Log::error('订单同步失败: 异常信息：' . $e->getMessage() . '，文件：' . $e->getFile() . '，行号：' . $e->getLine());
                \think\facade\Log::error('订单同步失败: ' .$value['id'], [
                    'order_id' => $value['id'] ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
                continue;
            }

        }
        return $updateData;
        // 批量更新数据库
//        if (!empty($updateData)) {
//            $this->batchUpdateOrders($updateData);
//        }
    }
    // 批量更新方法
    private function batchUpdateOrders($updateData)
    {
        try {
            \think\facade\Db::startTrans();

            foreach ($updateData as $item) {
                \app\model\Order::where('id', $item['id'])
                    ->update([
                        'dmsDocument' => $item['dmsDocument'],
                        'remote' => $item['remote'],
                        'dmsId'=>$item['dmsId'],
                        'orderDetailsID'=>$item['orderDetailsID'],
                        'orderDetailPrices'=>$item['orderDetailPrices'],
                        'orderDetailDefineCharacterId'=>$item['orderDetailDefineCharacterId']
                    ]);
            }
            \think\facade\Db::commit();

        } catch (\Exception $e) {
            \think\facade\Db::rollback();
            \think\facade\Log::error('批量更新订单失败: ' . $e->getMessage());
            throw $e;
        }
    }
    public function montageData(array $data,String $status,String $goodsName,$dmsShort,$LGYS){
        $datas= [
//        "resubmitCheckKey"=> "",                                        //非 幂
//		    "salesOrgId"=>  $data[0]['storeid'],
            "salesOrgId"=>  "001",                              //非 销售组织
            "transactionTypeId"=>  "SO002",                      //是 交易类型
            "vouchdate"=>  $data['createtime'],                           //是 单据日期  订单创建时间
//		"code"=>  "UO-366420210609000004",                              //否 单据编码
            "agentId"=>  $dmsShort['id'],                                //是 用户id'00000000000001'
//		"corpContact"=>  "1123123565864",                               //否 销售业务员
//		"saleDepartmentId"=>  "3455313215",                             //否 销售部门
//		"retailInvestors"=>  false,                                     //否
//		"retailAgentName"=> "abc",                                      //f
//		"receiveContacter"=> "刘德华",                                   //f
            "receiveContacterPhone"=>  $data['phone'],                       //手机号
            "settlementOrgId"=>  "001",                        //是 开票组织  店铺id
//		"hopeReceiveDate"=> "2021-06-28 00:00:00",                      //否 到货时间
//		"sendDate"=>  "2021-06-23 00:00:00",                            //否 发货时间
            "source"=>  intval($data['createtype']),                         //否 来源1 小程序内正常订单 2 非正常类型导入订单
            "orderDate"=>  $data['createtime'],                           //否 订单创建时间
            "bizId"=>  intval($dmsShort['id']),                                    //f 商家id
//		"agentRelationId"=>  2282800485126656,                          //f 客户交易关系id
//		"invoiceMoney"=>  0,                                            //f 发票金额
            "version"=>  intval($data['versionid']),                        //f 版本号
//		"isWfControlled"=>  false,                                      //f 是否审批流控制器
            "orderPrices!currency"=>  "CNY",                              //币种
//		"orderPrices!signFileId"=>  "5d23492c-e4b4-4e18-af14-e69c21592f17",//f 待签署合同文件
            "orderPrices!exchRate"=>  1,                                    //汇率
            "orderPrices!exchangeRateType"=>  "01",                 //汇率类型
            "orderPrices!natCurrency"=>  "CNY",                             //本币
            "orderPrices!taxInclusive"=>  true,                             //单价含税
//		"creditBalance"=> "0",                                          //f 客户信用余额
//		"agentTaxItem"=>  "123555",                                     //f 客户销项税率ID
//		"lockIn"=>  false,                                              //f 单据当前锁状态，true：存在未审核的变更单、false：不存在未审核的变更单
//		"bmake_voucher_delivery"=>  true,                               //f 流程发货
//		"bizFlow"=>  "19f1e925-c7fd-11eb-a68a-0624d60000dc",            //f 流程ID
//		"bizFlow_version"=>  "V1.0",                                    //f 版本信息    示例: V1.0
//		"isFlowCoreBill"=>  true,                                       //f 是否流程核心单据    示例: true
//		"rebateValidFlag"=>  false,                                     //f 返利有效标志    示例: false
//		"id"=>  "",                                                     //f 订单id，新增时无需填写，修改时必填
//		"receiveId"=>  2282530502643968,                                //f 收货人id
//		"receiveZipCode"=>  "010000",                                   //f 收货人邮编
//		"receiveTelePhone"=>  "010-7453214",                            //f 收货人固定电话    示例: 010-7453214
//		"receiver"=>  "地址联系我",                                      //f 收货人    示例: 地址联系我
//		"receiveMobile"=>  "1879936325",                               //f 收货电话
//		"receivecode"=>  "A111",                                       //f 收货地址编码
//		"receiveAddress"=>  "123",                                      //f 收货地址
//		"orderPayType"=>  "FIRSTDELIVER",                               //f 支付方式, FIRSTPAY:款到发货、FIRSTDELIVER:其他、    示例: FIRSTDELIVER
//		"settlement"=>  "月结",                                          //f 结算方式
//		"shippingChoiceId"=>  "陆运",                                    //f 发运方式
            "invoiceAgentId"=>  $dmsShort['id'],                         // 客户id 开票客户
//		"tradeRouteID"=>  "1211507111900200",                           //F 贸易路径，
//		"modifyInvoiceType"=>  true,                                    //f 发票类型可改,
//		"bdInvoiceTypeId"=>  "0",                                       //f 发票类型
//		"invoiceUpcType"=>  0,                                          //f 发票类型,
//		"invoiceTitle"=>  "2",                                          //f 发票抬头
//		"invoiceTitleType"=>  "1",                                      //f 抬头类型
//		"bankName"=>  "中国工商银行",                                     //f 开户银行
//		"receievInvoiceMobile"=>  "",                                   //f 收票手机号
//		"receievInvoiceEmail"=>  "",                                    //f 收票邮箱
//		"taxNum"=>  "432443243222",                                     //f 纳税识别号
//		"subBankName"=>  "中国工商银行股份有限公司濮阳兴工支行",              //f 开户支行
//		"bankAccount"=>  "21474834255322156732",                        //f 银行账号
//		"invoiceTelephone"=>  "010-6432121",                            //f 营业电话
//		"invoiceAddress"=>  "河南省濮阳市兴区兴工街道66号",                  //f 营业地址    示例: 河南省濮阳市兴区兴工街道66号
//		"promotionMoney"=>  1333,                                       //f 总优惠金额
//		"rebateMoney"=>  1333,                                          //f 折扣返利金额
//		"rebateCashMoney"=>  1333,                                      //f 抵现返利金额
//		"pointsMoney"=>  1333,                                          //f 积分抵扣金额
//		"reight"=>  10,                                                 //f 运费
            "payMoney"=> 0,                                            //合计含税金额。可精确到6位小数，需等于表体含税金额的合计。    示例: 77.28
            "orderPayMoney"=>  0,                                       //商品实付金额
            "realMoney"=>  0,                                           //应收金额
            "orderRealMoney"=>  0,                                      //商品应付金额
            "orderPrices!totalMoneyOrigTaxfree"=>  1,                       //无税总金额
            "orderPrices!orderPayMoneyOrigTaxfree"=>  0,                 //商品实付无税金额
            "orderPrices!orderPayMoneyDomestic"=>  0,                   //商品本币含税实付金额
            "orderPrices!orderPayMoneyDomesticTaxfree"=>  0,             //商品本币无税金额
//		"orderPrices!orderId"=>  2293918375186688,                      //订单id，新增时无需填写，修改时必填
            "orderPrices!wholeDiscountRate"=>  100,                         //整单扣率%    示例: 100
//		"orderPrices!discountAfterMoney"=>  1,                          //f 整单折后金额    示例: 1
//		"orderPrices!discountMoney"=>  1,                               //f 折扣总金额    示例: 1
//		"orderDefineCharacter"=>  [],                                   //f 表头自定义项特征组
            "orderDetails"=>  [                                             //销售订单子表
//              "id"=>  "2293918375219456",                             //f 订单子表id，新增时无需填写，修改时必填    示例: 2293918375219456
//              "stockId"=>  "aaa",                                     //f 仓库，传id或者code    示例: aaa
//              "orderDetailPrices!discountRate"=>  100,                //f 扣率%    示例: 100.0
//              "costCenter_code"=> "234234234234",                     //F 成本中心
//				"providerProfitCenter_code"=> "234234343",              //f 供方利润中心
//				"consumerProfitCenter_code"=> "3452342343223",          //f 需方利润中心
//				"taxIssuedDiscountline"=> false,                        //f 税票开具折扣行(true:是，false:否)    示
//				"isExpiryDateManage"=> false,                           //f 是否有效期管理
                "bizId"=> intval($dmsShort['id']),                             //商家id
//				"orderDetailPrices!particularlyMoneyDomesticTaxfree"=> 0,//f 本币无税特殊优惠
//				"isSkuReserve"=> false,                                 //f 是否支持预留
                "orderDetailPrices!natSum"=> 0,                     //本币含税金额
                "orderDetailPrices!natMoney"=> 0,                    //本币无税金额
                "productId"=> "",                       //商品id，传id或者code    示例: 2293858192511232
//				"orderDetailPrices!orderDetailId"=> 2293918375219456,   //f 订单详情id，新增时无需填写，修改时必填    示例: 2293918375219456
//				"pointsMoney"=> 0,                                      //f 积分抵扣金额
//				"promotionMoney"=> 0,                                   //f 促销
//				"orderDetailPrices!saleCost_domestic_taxfree"=> 0,      //f 报价本币无税金额    示例: 0.0
//				"productId_priceListFlag"=> "0",                        //f 价表取价标记    示例: 0
                "masterUnitId"=> "辆",                    //主计量单位，传id或者code    示例: 2281391353483520
//				"cusDiscountMoney"=> 0,                                 //f报价扣额    示例: 0.0
                "invExchRate"=> 4,                                      //销售换算率    示例: 4
//				"cusDiscountRate"=> 0,                                  //f 报价扣率%    示例: 0.0
                "unitExchangeTypePrice"=> 0,                            //计价单位是否浮动换算率，0 非；1 是    示例: 0
                "orderDetailPrices!saleCost_orig_taxfree"=> 0,          //f 原币无税合计    示例: 0.0
                "orderDetailPrices!oriTax"=> 0,                      //税额    示例: 3.68
//				"particularlyMoney"=> -77.28,                           //f 特殊优惠    示例: -77.28
                "iProductAuxUnitId"=> '辆',               //销售单位  店铺id，传id或者code    示例: 2281391349666048
//				"orderDetailPrices!particularlyMoneyOrigTaxfree"=> -77.28,//f 无税特殊优惠    示例: -77.28
                "orderDetailPrices!natUnitPrice"=> 0,                 //本币无税单价    示例: 3.2
//				"orderDetailPrices!saleCost_domestic"=> 0,              //f 报价本币含税金额    示例: 0.0
                "invPriceExchRate"=> 1,                                 //计价换算率    示例: 1
//				"isBatchManage"=> false,                                //f 是否批次管理, true:是、false:否、    示例: false
//				"orderDetailPrices!isDeleted"=> false,                  //f 是否删除    示例: false
                "oriSum"=> 0,                                       //含税金额。可精确到6位小数。     示例: 77.28
//				"noTaxSalePrice"=> 0,                                   //f 无税报价    示例: 0.00
//				"salePrice"=> 22,                                       //f 含税报价    示例: 22
                "orderDetailPrices!oriMoney"=> 0,                    //无税金额    示例: 73.6
//				"lowestPrice"=> 1.3,                                    //f 最低售价    示例: 1.3
                "priceQty"=> 1,                                        //计价数量    示例: 23
                "stockOrgId"=> "001",                      //库存组织id或库存组织code    示例: 2282800216593664
//				"prodPrice"=> 0,                                        //f 基础报价    示例: 0.0
                "iProductUnitId"=> "辆",                  //计价单位，传id或者code    示例: 2281391353483520
                "orderDetailPrices!natTaxUnitPrice"=> 0,             //本币含税单价    示例: 3.36
//				"priceMark"=>  true,                                    //f 价格标识。true：含税优先，false:无税优先    示例: true
                "orderProductType"=> "SALE",                            //商品售卖类型, SALE:销售品、GIFT:赠品、MARKUP:加价购、REBATE:返利商品、    示例: SALE
                "subQty"=> 1,                                        //销售数量    示例: 5.75
                "consignTime"=> $data['createtime'],                  //计划发货日期,格式为:yyyy-MM-dd HH:mm:ss    示例: 2021-06-23 00:00:00
//				"skuId"=> "000001",                           //f 商品SKUid或SKUcode（未启用特征必填）    示例: 2293858201112832
//				"ordRealMoney"=> 77.28,                                 //f 应收金额。可精确到6位小数。     示例: 77.28
//				"orderDetailPrices!salePrice_domestic"=> 0,             //f 报价本币含税单价    示例: 0.0
//				"marketPricie"=>0,                                      //f 物料/sku 价格
                "taxId"=> "VATR1",                           //税目税率，传id或者code    示例: 2281153771049217
                "qty"=> 1,                                             //数量    示例: 23
                "realProductCode"=> $goodsName,                           //f 商品编码    示例: "0001-02"
                "settlementOrgId"=> "001",                 //开票组织 店铺id ，传id或者code
                "oriTaxUnitPrice"=> 0,                               //含税成交价，可精确到6位小数    示例: 3.36
//				"orderDetailPrices!lineDiscountMoney"=> 0,              //f 行折扣金额    示例: 0.0
//                "orderDetailPrices!natTax"=> 3.68,
                "orderDetailPrices!natTax"=> 0,//本币税额    示例: 3.68
//				"isreserve"=> false,                                    //f 是否预留    示例: false
//				"prodCost"=> 0,                                         //f 基础报价金额    示例: 0.0
//				"productId_pbatchName"=> "1",                           //f 商品包装单位    示例: 1
//				"specDescription"=> "",                                 //f 规格描述
//				"orderDetailPrices!salePrice_domestic_taxfree"=> 0,     //f 报价本币无税单价    示例: 0.0
                "unitExchangeType"=> 0,                                 //	销售单位是否浮动换算率，0 非；1 是    示例: 0
//				"noTaxSaleCost"=> 0,                                    //f 报价无税金额    示例: 0.00
//				"saleCost"=> 0,                                         //f 报价含税金额。可精确到6位小数。     示例: 0.0
                "orderDetailPrices!oriUnitPrice"=> 0,                 //无税成交价    示例: 3.2
                "salesOrgId"=> "001",                      //f 销售组织，传id或者code    示例: 2282800216593664
//				"orderRebateMoney"=> 0,                                 //f 返利整单折扣    示例: 0.0
//				"cashRebateMoney"=> 0,                                  //f 返利直接抵现    示例: 0.0
                "_status"=> $status,                                   //操作标识, Insert:新增、Update:更新    示例: Insert
//				"orderProductApportionName"=> "特殊优惠省-77.2800;",     //f 分摊优惠    示例: 特殊优惠省-77.2800;
//				"memo"=> "123",                                         //f 行备注    示例: 123
//				"projectId_code"=> "00023",                             //f 	项目编码    示例: 00023
//				"isAdvRecInv"=> true,                                   //f 预收款开票（true：是；false：否）
//				"orderDetailPrices!prepayInvRvnRecogBkgMeth"=> "1",     //f 预收款开票应收入账方式 (1: 预收款开票-税额记应收 ; 2 : 预收款开票-全额记应收 )    示例: 1
                "orderDetailDefineCharacter"=> [                        //表体自定义项特征组
                    'GMZDH'         =>  $data['phone'],                             // 用户电话
                    'GMZXM'         =>  $data['nickname'],                             //购买者姓名
                    'SFZH'         =>  $data['idnumber'],                              //身份证号
//                    'id'         =>  '',                                //f 特征id,主键,新增时无需填写,修改时必填
                ],
                "orderDetailCharacteristics"=> [                        //自由项特征组
                    'LGYS'          =>  $LGYS,           //轮毂颜色
                    'ZCYS'          =>  $data['colorname'],             //整车颜色
                    'ZX004'         =>  '',                             //整车配件
                    'ZX006'         =>  ''                              //配件
                ],
//				"orderDetailPrices!checkByRevenueManagement"=> false,   //f 收入管理核算    示例: false
//				"orderDetailPrices!serviceStartDate"=> "2021-06-09 00:00:00",//f 服务起始日期    示例: 2021-06-09 00:00:00
//				"orderDetailPrices!serviceEndDate"=> "2021-06-09 00:00:00",//f 服务结束日期    示例: 2021-06-09 00:00:00
//				"orderDetailPrices!calBase"=>"0",                       //f 计算基准    示例: 0
//				"batchId" =>23422223324324,                             //f 批次Id    示例: 23422223324324
//				"batchNo" =>"PC00001"                                   //f 批次号    示例: PC00001
            ],
//		"paymentSchedules"=> [                                          //f 收款协议
//                "startDateTime"=> "2021-06-09 00:00:00",
//				"fixAccoutDateTime"=> "2021-06-09 00:00:00",
//				"expiringDateTime"=> "2021-07-09 00:00:00",
//				"number"=> 1,
//				"name"=> "1",
//				"payRatio"=> 25,
//				"startDate"=> 2020875402352084,
//				"startName"=> "订单单据日期",
//				"accountType"=> "0",
//				"accountUnit"=>"0",
//				"accountDay"=> 30,
//				"currencyPk"=> "248f097be0e5fdaf0ad05b831bf61cbf",
//				"rate"=> 1,
//				"natCurrencyPk"=> "248f097be0e5fdaf0ad05b831bf61cbf",
//				"amount"=> 41.67
//
//		],
            "_status"=> $status,                                           //操作标识, Insert:新增、Update:更新    示例: Insert
//            "memo"=> $data['otherinfo'],
            "memo"=> "小程序上传订单",                                             // 备注    示例: 222222
//		"opposeMemo"=> "123",                                           //f 驳回原因    示例: 123
//		"signSubjects"=> [                                              //f 合同签署主体[voucher.order.SignSubject]
//               "id"=> "2154255325536976902",
//               "mainid"=> "2154255325536976900",
//               "signOrder"=> "10",
//               "signSubjectType"=> "1",
//               "signOrgId"=> "2148303016270233606",
//               "signAgentId"=> "2148303377038049287",
//               "address"=> "北京市海淀区北清路68号",
//               "postalCode"=> "100000",
//               "telephone"=> "62434048",
//               "facsimile"=> "62434048",
//               "bankOfDeposit"=> "中国银行",
//               "bankAccount"=> "631111111111111",
//               "memo"=> "备注信息",
//               "isOriginator"=> true,
//               "isDefault"=> false
//           ]

        ];

        if ($status=='Update'){
            $datas['id']=$data['dmsId'];
            $datas['orderPrices!orderId']=intval($data['dmsId']);
            $datas['orderDetails']['id']=$data['orderDetailsID'];
            $datas['orderDetails']['orderDetailPrices!orderDetailId']=intval($data['orderDetailsID']);
            $datas['orderDetails']['orderDetailDefineCharacter']['id']=$data['orderDetailDefineCharacterId'];
        }

//        $realProductCodeData=[
//            'ZX-500RR单摇臂'   =>  'LL500GS',
//            'ZX-500RR青春版'   =>  'LL500GS-2',
//            'ZX-500RR双摇臂'   =>  'LL500GS-3',
//        ];
//        $datas['orderDetails']['realProductCode']=$realProductCodeData[$goodsName];
        return $datas;

    }


    public function getUser(){
        $url='https://c1.yonyoucloud.com/iuap-api-gateway/yonbip/digitalModel/customerpro/list';
        $accessToken=$this->getToKen();
        $client = new Client([
            'timeout' => 15, // 请求超时时间
            'verify' => false,
            'headers' => [
                'Content-Type' => 'application/json',
                // 如果需要双重认证可添加：'Authorization' => 'Bearer ' . $accessToken
//                'Authorization' => 'Bearer ' . $accessToken
            ]
        ]);
        $response = $client->post($url, [
            'query' => [
                'access_token' => $accessToken  // URL参数
            ],
            'json' => [  // 关键修改：使用json参数自动编码
                'pageIndex' =>  1 ,
                'pageSize'  =>  10
            ]
        ]);
        $data = json_decode($response->getBody()->getContents(), true);
        return json($data);
    }
//    public function montageData(array $data,String $status,String $goodsName,$dmsShort,$LGYS){
//
//
//
//        $datas= [
////        "resubmitCheckKey"=> "",                                        //非 幂
////		    "salesOrgId"=>  $data[0]['storeid'],
//            "salesOrgId"=>  "001",                              //非 销售组织
//            "transactionTypeId"=>  "SO002",                      //是 交易类型
//            "vouchdate"=>  $data['createtime'],                           //是 单据日期  订单创建时间
////		"code"=>  "UO-366420210609000004",                              //否 单据编码
//            "agentId"=>  $dmsShort['id'],                                //是 用户id'00000000000001'
////		"corpContact"=>  "1123123565864",                               //否 销售业务员
////		"saleDepartmentId"=>  "3455313215",                             //否 销售部门
////		"retailInvestors"=>  false,                                     //否
////		"retailAgentName"=> "abc",                                      //f
////		"receiveContacter"=> "刘德华",                                   //f
//            "receiveContacterPhone"=>  $data['phone'],                       //手机号
//            "settlementOrgId"=>  "001",                        //是 开票组织  店铺id
////		"hopeReceiveDate"=> "2021-06-28 00:00:00",                      //否 到货时间
////		"sendDate"=>  "2021-06-23 00:00:00",                            //否 发货时间
//            "source"=>  intval($data['createtype']),                         //否 来源1 小程序内正常订单 2 非正常类型导入订单
//            "orderDate"=>  $data['createtime'],                           //否 订单创建时间
//            "bizId"=>  intval($dmsShort['id']),                                    //f 商家id
////		"agentRelationId"=>  2282800485126656,                          //f 客户交易关系id
////		"invoiceMoney"=>  0,                                            //f 发票金额
//            "version"=>  intval($data['versionid']),                        //f 版本号
////		"isWfControlled"=>  false,                                      //f 是否审批流控制器
//            "orderPrices!currency"=>  "CNY",                              //币种
////		"orderPrices!signFileId"=>  "5d23492c-e4b4-4e18-af14-e69c21592f17",//f 待签署合同文件
//            "orderPrices!exchRate"=>  1,                                    //汇率
//            "orderPrices!exchangeRateType"=>  "01",                 //汇率类型
//            "orderPrices!natCurrency"=>  "CNY",                             //本币
//            "orderPrices!taxInclusive"=>  true,                             //单价含税
////		"creditBalance"=> "0",                                          //f 客户信用余额
////		"agentTaxItem"=>  "123555",                                     //f 客户销项税率ID
////		"lockIn"=>  false,                                              //f 单据当前锁状态，true：存在未审核的变更单、false：不存在未审核的变更单
////		"bmake_voucher_delivery"=>  true,                               //f 流程发货
////		"bizFlow"=>  "19f1e925-c7fd-11eb-a68a-0624d60000dc",            //f 流程ID
////		"bizFlow_version"=>  "V1.0",                                    //f 版本信息    示例: V1.0
////		"isFlowCoreBill"=>  true,                                       //f 是否流程核心单据    示例: true
////		"rebateValidFlag"=>  false,                                     //f 返利有效标志    示例: false
////		"id"=>  "",                                                     //f 订单id，新增时无需填写，修改时必填
////		"receiveId"=>  2282530502643968,                                //f 收货人id
////		"receiveZipCode"=>  "010000",                                   //f 收货人邮编
////		"receiveTelePhone"=>  "010-7453214",                            //f 收货人固定电话    示例: 010-7453214
////		"receiver"=>  "地址联系我",                                      //f 收货人    示例: 地址联系我
////		"receiveMobile"=>  "1879936325",                               //f 收货电话
////		"receivecode"=>  "A111",                                       //f 收货地址编码
////		"receiveAddress"=>  "123",                                      //f 收货地址
////		"orderPayType"=>  "FIRSTDELIVER",                               //f 支付方式, FIRSTPAY:款到发货、FIRSTDELIVER:其他、    示例: FIRSTDELIVER
////		"settlement"=>  "月结",                                          //f 结算方式
////		"shippingChoiceId"=>  "陆运",                                    //f 发运方式
//            "invoiceAgentId"=>  $dmsShort['id'],                         // 客户id 开票客户
////		"tradeRouteID"=>  "1211507111900200",                           //F 贸易路径，
////		"modifyInvoiceType"=>  true,                                    //f 发票类型可改,
////		"bdInvoiceTypeId"=>  "0",                                       //f 发票类型
////		"invoiceUpcType"=>  0,                                          //f 发票类型,
////		"invoiceTitle"=>  "2",                                          //f 发票抬头
////		"invoiceTitleType"=>  "1",                                      //f 抬头类型
////		"bankName"=>  "中国工商银行",                                     //f 开户银行
////		"receievInvoiceMobile"=>  "",                                   //f 收票手机号
////		"receievInvoiceEmail"=>  "",                                    //f 收票邮箱
////		"taxNum"=>  "432443243222",                                     //f 纳税识别号
////		"subBankName"=>  "中国工商银行股份有限公司濮阳兴工支行",              //f 开户支行
////		"bankAccount"=>  "21474834255322156732",                        //f 银行账号
////		"invoiceTelephone"=>  "010-6432121",                            //f 营业电话
////		"invoiceAddress"=>  "河南省濮阳市兴区兴工街道66号",                  //f 营业地址    示例: 河南省濮阳市兴区兴工街道66号
////		"promotionMoney"=>  1333,                                       //f 总优惠金额
////		"rebateMoney"=>  1333,                                          //f 折扣返利金额
////		"rebateCashMoney"=>  1333,                                      //f 抵现返利金额
////		"pointsMoney"=>  1333,                                          //f 积分抵扣金额
////		"reight"=>  10,                                                 //f 运费
//            "payMoney"=> 0,                                            //合计含税金额。可精确到6位小数，需等于表体含税金额的合计。    示例: 77.28
//            "orderPayMoney"=>  0,                                       //商品实付金额
//            "realMoney"=>  0,                                           //应收金额
//            "orderRealMoney"=>  0,                                      //商品应付金额
//            "orderPrices!totalMoneyOrigTaxfree"=>  1,                       //无税总金额
//            "orderPrices!orderPayMoneyOrigTaxfree"=>  0,                 //商品实付无税金额
//            "orderPrices!orderPayMoneyDomestic"=>  0,                   //商品本币含税实付金额
//            "orderPrices!orderPayMoneyDomesticTaxfree"=>  0,             //商品本币无税金额
////		"orderPrices!orderId"=>  2293918375186688,                      //订单id，新增时无需填写，修改时必填
//            "orderPrices!wholeDiscountRate"=>  100,                         //整单扣率%    示例: 100
////		"orderPrices!discountAfterMoney"=>  1,                          //f 整单折后金额    示例: 1
////		"orderPrices!discountMoney"=>  1,                               //f 折扣总金额    示例: 1
////		"orderDefineCharacter"=>  [],                                   //f 表头自定义项特征组
//            "orderDetails"=>  [                                             //销售订单子表
////              "id"=>  "2293918375219456",                             //f 订单子表id，新增时无需填写，修改时必填    示例: 2293918375219456
////              "stockId"=>  "aaa",                                     //f 仓库，传id或者code    示例: aaa
////              "orderDetailPrices!discountRate"=>  100,                //f 扣率%    示例: 100.0
////              "costCenter_code"=> "234234234234",                     //F 成本中心
////				"providerProfitCenter_code"=> "234234343",              //f 供方利润中心
////				"consumerProfitCenter_code"=> "3452342343223",          //f 需方利润中心
////				"taxIssuedDiscountline"=> false,                        //f 税票开具折扣行(true:是，false:否)    示
////				"isExpiryDateManage"=> false,                           //f 是否有效期管理
//                "bizId"=> intval($dmsShort['id']),                             //商家id
////				"orderDetailPrices!particularlyMoneyDomesticTaxfree"=> 0,//f 本币无税特殊优惠
////				"isSkuReserve"=> false,                                 //f 是否支持预留
//                "orderDetailPrices!natSum"=> 0,                     //本币含税金额
//                "orderDetailPrices!natMoney"=> 0,                    //本币无税金额
//                "productId"=> "",                       //商品id，传id或者code    示例: 2293858192511232
////				"orderDetailPrices!orderDetailId"=> 2293918375219456,   //f 订单详情id，新增时无需填写，修改时必填    示例: 2293918375219456
////				"pointsMoney"=> 0,                                      //f 积分抵扣金额
////				"promotionMoney"=> 0,                                   //f 促销
////				"orderDetailPrices!saleCost_domestic_taxfree"=> 0,      //f 报价本币无税金额    示例: 0.0
////				"productId_priceListFlag"=> "0",                        //f 价表取价标记    示例: 0
//                "masterUnitId"=> "辆",                    //主计量单位，传id或者code    示例: 2281391353483520
////				"cusDiscountMoney"=> 0,                                 //f报价扣额    示例: 0.0
//                "invExchRate"=> 4,                                      //销售换算率    示例: 4
////				"cusDiscountRate"=> 0,                                  //f 报价扣率%    示例: 0.0
//                "unitExchangeTypePrice"=> 0,                            //计价单位是否浮动换算率，0 非；1 是    示例: 0
//				"orderDetailPrices!saleCost_orig_taxfree"=> 0,          //f 原币无税合计    示例: 0.0
//                "orderDetailPrices!oriTax"=> 0,                      //税额    示例: 3.68
////				"particularlyMoney"=> -77.28,                           //f 特殊优惠    示例: -77.28
//                "iProductAuxUnitId"=> '辆',               //销售单位  店铺id，传id或者code    示例: 2281391349666048
////				"orderDetailPrices!particularlyMoneyOrigTaxfree"=> -77.28,//f 无税特殊优惠    示例: -77.28
//                "orderDetailPrices!natUnitPrice"=> 0,                 //本币无税单价    示例: 3.2
////				"orderDetailPrices!saleCost_domestic"=> 0,              //f 报价本币含税金额    示例: 0.0
//                "invPriceExchRate"=> 1,                                 //计价换算率    示例: 1
////				"isBatchManage"=> false,                                //f 是否批次管理, true:是、false:否、    示例: false
////				"orderDetailPrices!isDeleted"=> false,                  //f 是否删除    示例: false
//                "oriSum"=> 0,                                       //含税金额。可精确到6位小数。     示例: 77.28
////				"noTaxSalePrice"=> 0,                                   //f 无税报价    示例: 0.00
////				"salePrice"=> 22,                                       //f 含税报价    示例: 22
//                "orderDetailPrices!oriMoney"=> 0,                    //无税金额    示例: 73.6
////				"lowestPrice"=> 1.3,                                    //f 最低售价    示例: 1.3
//                "priceQty"=> 1,                                        //计价数量    示例: 23
//                "stockOrgId"=> "001",                      //库存组织id或库存组织code    示例: 2282800216593664
////				"prodPrice"=> 0,                                        //f 基础报价    示例: 0.0
//                "iProductUnitId"=> "辆",                  //计价单位，传id或者code    示例: 2281391353483520
//                "orderDetailPrices!natTaxUnitPrice"=> 0,             //本币含税单价    示例: 3.36
////				"priceMark"=>  true,                                    //f 价格标识。true：含税优先，false:无税优先    示例: true
//                "orderProductType"=> "SALE",                            //商品售卖类型, SALE:销售品、GIFT:赠品、MARKUP:加价购、REBATE:返利商品、    示例: SALE
//                "subQty"=> 1,                                        //销售数量    示例: 5.75
//                "consignTime"=> $data['createtime'],                  //计划发货日期,格式为:yyyy-MM-dd HH:mm:ss    示例: 2021-06-23 00:00:00
////				"skuId"=> "000001",                           //f 商品SKUid或SKUcode（未启用特征必填）    示例: 2293858201112832
////				"ordRealMoney"=> 77.28,                                 //f 应收金额。可精确到6位小数。     示例: 77.28
////				"orderDetailPrices!salePrice_domestic"=> 0,             //f 报价本币含税单价    示例: 0.0
////				"marketPricie"=>0,                                      //f 物料/sku 价格
//                "taxId"=> "VATR1",                           //税目税率，传id或者code    示例: 2281153771049217
//                "qty"=> 1,                                             //数量    示例: 23
//				"realProductCode"=> '',                           //f 商品编码    示例: "0001-02"
//                "settlementOrgId"=> "001",                 //开票组织 店铺id ，传id或者code
//                "oriTaxUnitPrice"=> 0,                               //含税成交价，可精确到6位小数    示例: 3.36
////				"orderDetailPrices!lineDiscountMoney"=> 0,              //f 行折扣金额    示例: 0.0
////                "orderDetailPrices!natTax"=> 3.68,
//                "orderDetailPrices!natTax"=> 0,//本币税额    示例: 3.68
////				"isreserve"=> false,                                    //f 是否预留    示例: false
////				"prodCost"=> 0,                                         //f 基础报价金额    示例: 0.0
////				"productId_pbatchName"=> "1",                           //f 商品包装单位    示例: 1
////				"specDescription"=> "",                                 //f 规格描述
////				"orderDetailPrices!salePrice_domestic_taxfree"=> 0,     //f 报价本币无税单价    示例: 0.0
//                "unitExchangeType"=> 0,                                 //	销售单位是否浮动换算率，0 非；1 是    示例: 0
////				"noTaxSaleCost"=> 0,                                    //f 报价无税金额    示例: 0.00
////				"saleCost"=> 0,                                         //f 报价含税金额。可精确到6位小数。     示例: 0.0
//                "orderDetailPrices!oriUnitPrice"=> 0,                 //无税成交价    示例: 3.2
//                "salesOrgId"=> "001",                      //f 销售组织，传id或者code    示例: 2282800216593664
////				"orderRebateMoney"=> 0,                                 //f 返利整单折扣    示例: 0.0
////				"cashRebateMoney"=> 0,                                  //f 返利直接抵现    示例: 0.0
//                "_status"=> $status,                                   //操作标识, Insert:新增、Update:更新    示例: Insert
////				"orderProductApportionName"=> "特殊优惠省-77.2800;",     //f 分摊优惠    示例: 特殊优惠省-77.2800;
////				"memo"=> "123",                                         //f 行备注    示例: 123
////				"projectId_code"=> "00023",                             //f 	项目编码    示例: 00023
////				"isAdvRecInv"=> true,                                   //f 预收款开票（true：是；false：否）
////				"orderDetailPrices!prepayInvRvnRecogBkgMeth"=> "1",     //f 预收款开票应收入账方式 (1: 预收款开票-税额记应收 ; 2 : 预收款开票-全额记应收 )    示例: 1
//                "orderDetailDefineCharacter"=> [                        //表体自定义项特征组
//                    'GMZDH'         =>  $data['nickname'],                             // 用户电话
//                    'GMZXM'         =>  $data['phone'],                             //购买者姓名
//                    'SFZH'         =>  $data['idnumber'],                              //身份证号
////                    'id'         =>  '',                                //f 特征id,主键,新增时无需填写,修改时必填
//                ],
//                "orderDetailCharacteristics"=> [                        //自由项特征组
//                    'LGYS'          =>  $LGYS,           //轮毂颜色
//                    'ZCYS'          =>  $data['colorname'],             //整车颜色
//                    'ZX004'         =>  '',                             //整车配件
//                    'ZX006'         =>  ''                              //配件
//                ],
////				"orderDetailPrices!checkByRevenueManagement"=> false,   //f 收入管理核算    示例: false
////				"orderDetailPrices!serviceStartDate"=> "2021-06-09 00:00:00",//f 服务起始日期    示例: 2021-06-09 00:00:00
////				"orderDetailPrices!serviceEndDate"=> "2021-06-09 00:00:00",//f 服务结束日期    示例: 2021-06-09 00:00:00
////				"orderDetailPrices!calBase"=>"0",                       //f 计算基准    示例: 0
////				"batchId" =>23422223324324,                             //f 批次Id    示例: 23422223324324
////				"batchNo" =>"PC00001"                                   //f 批次号    示例: PC00001
//            ],
////		"paymentSchedules"=> [                                          //f 收款协议
////                "startDateTime"=> "2021-06-09 00:00:00",
////				"fixAccoutDateTime"=> "2021-06-09 00:00:00",
////				"expiringDateTime"=> "2021-07-09 00:00:00",
////				"number"=> 1,
////				"name"=> "1",
////				"payRatio"=> 25,
////				"startDate"=> 2020875402352084,
////				"startName"=> "订单单据日期",
////				"accountType"=> "0",
////				"accountUnit"=>"0",
////				"accountDay"=> 30,
////				"currencyPk"=> "248f097be0e5fdaf0ad05b831bf61cbf",
////				"rate"=> 1,
////				"natCurrencyPk"=> "248f097be0e5fdaf0ad05b831bf61cbf",
////				"amount"=> 41.67
////
////		],
//            "_status"=> $status,                                           //操作标识, Insert:新增、Update:更新    示例: Insert
////            "memo"=> $data['otherinfo'],
//            "memo"=> "小程序上传订单",                                             // 备注    示例: 222222
////		"opposeMemo"=> "123",                                           //f 驳回原因    示例: 123
////		"signSubjects"=> [                                              //f 合同签署主体[voucher.order.SignSubject]
////               "id"=> "2154255325536976902",
////               "mainid"=> "2154255325536976900",
////               "signOrder"=> "10",
////               "signSubjectType"=> "1",
////               "signOrgId"=> "2148303016270233606",
////               "signAgentId"=> "2148303377038049287",
////               "address"=> "北京市海淀区北清路68号",
////               "postalCode"=> "100000",
////               "telephone"=> "62434048",
////               "facsimile"=> "62434048",
////               "bankOfDeposit"=> "中国银行",
////               "bankAccount"=> "631111111111111",
////               "memo"=> "备注信息",
////               "isOriginator"=> true,
////               "isDefault"=> false
////           ]
//
//        ];
//
//        if ($status=='Update'){
//            $datas['id']=$data['dmsId'];
//            $datas['orderPrices!orderId']=intval($data['dmsId']);
//            $datas['orderDetails']['id']=$data[0]['orderDetailsID'];
//            $datas['orderDetails']['orderDetailPrices!orderDetailId']=intval($data['orderDetailsID']);
//            $datas['orderDetails']['orderDetailDefineCharacter']['id']=$data['orderDetailDefineCharacter'];
//        }
//
//        $realProductCodeData=[
//            'ZX-500RR单摇臂'   =>  'LL500GS',
//            'ZX-500RR青春版'   =>  'LL500GS-2',
//            'ZX-500RR双摇臂'   =>  'LL500GS-3',
//        ];
//        $datas['orderDetails']['realProductCode']=$realProductCodeData[$goodsName];
//        return $datas;
//
//    }

public function tt(){
    $data = \app\model\Order::where('status', '3')
        ->where('remote', 0)
        ->where('pid',23)
        ->where('name','<>','内测专用商品（勿拍）')
//                ->whereNotNull('dmsId')
        ->page(1, 10)
        ->select()
        ->toArray();
//    $datas=[];
//    foreach ($data as $value){
//        $product=new \app\model\Product();
//        $dmsStateResult = $product->where('id',$value['pid'])->where('status',1)->select()->toArray();
//        if (empty($dmsStateResult)) {
//            \think\facade\Log::warning('商品不存在或状态不为1 - priceid: ' . $value['priceid']);
//            continue;
//        }
//        $dmsState = $dmsStateResult[0]['dmsState'];
//        if (intval($dmsState)==1){
//            continue;
//        }
//        $datas[]=$value;
//    }
    return json($data);
}



}