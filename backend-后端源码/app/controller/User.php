<?php
namespace app\controller;

use AlibabaCloud\SDK\Dysmsapi\V20170525\Models\AddShortUrlResponseBody\data;
use app\BaseController;
use app\model\Code;
use app\model\Token;
use think\response\Json;
use yfhelper\Sms;

use yfhelper\PayHelper;

class User extends BaseController
{
    
    protected $middleware = [
        \app\middleware\CheckMiniAppToken::class  => ['only' => ['updateUserInfoById','getUserInfoById']]  
    ];
    
    public function index()
    {
        $this->error('返回值测试',null,401);

    }

    /**
     * 内部方法：到接口调用凭证accesstoken
     */
    protected function getAccessTokenByService(){
        //查询数据库的access_token凭证是否过期，无凭证或凭证过期则重新获取
        $token = new Token();
        $token = $token->where('status',1)->where('type',1)->field('access_token,expires_in')->find();
        $is_outtime = false;//没有过期

        if($token != ""){
            //存在凭证
            $expires_in = $token->expires_in;
            if($expires_in < date("Y-m-d H:i:s",strtotime('now'))){
                //过期了
                $is_outtime = true;
                //删除凭证
                $token->status = 0;
                $token->save();
            }else{
                //没有过期，直接返给前端
                return $token->access_token;
                /*
                $this->success('获取access_token成功(已存在凭证，且没有过期)！',[
                    'access_token' => $token->access_token,
                    'expires_in' => $expires_in
                ]);
                */
            }
        }

        if($token == "" || $is_outtime === true){
            //access_token无凭证或凭证过期则重新获取
            $appid = env('WECHAT.APPID');
            $appsecret = env('WECHAT.APPSECRET');
            $request_url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid=".$appid.'&secret='.$appsecret;
            // 1. 初始化
            $ch = curl_init();
            // 2. 设置选项，包括URL
            curl_setopt($ch,CURLOPT_URL,$request_url);
            curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
            curl_setopt($ch,CURLOPT_HEADER,0);
            // 3. 执行并获取HTML文档内容
            $output = curl_exec($ch);
            if($output === FALSE ){
                //echo "CURL Error:".curl_error($ch);
                return "";
                //$this->error('获取失败（CURL Error）。errMsg:'.curl_error($ch),null,401);
            }
            // 4. 释放curl句柄
            curl_close($ch);
            //获取AccessToken成功，数据解析
            $output_obj = json_decode($output, true);
            if(isset($output_obj['access_token'])){
                $access_token = $output_obj['access_token'];
                $expires_in = date("Y-m-d H:i:s",time()+$output_obj['expires_in']);
                //保存至数据库
                $token2 = new Token();
                $token2->access_token = $access_token;
                $token2->expires_in = $expires_in;
                $token2->save();
                return $token2->access_token;

//                $this->success('新获取access_token成功！',[
//                    'access_token' => $access_token,
//                    'expires_in' => $expires_in
//                ]);
            }

            return "";
            //$this->error('获取失败。errMsg:'.$output,null,401);
        }
    }

    /**
     * 得到接口调用凭证accesstoken
     */
    public function getAccessToken(){
        //查询数据库的access_token凭证是否过期，无凭证或凭证过期则重新获取
        $token = new Token();
        $token = $token->where('status',1)->where('type',1)->field('access_token,expires_in')->find();
        $is_outtime = false;//没有过期

        if($token != ""){
            //存在凭证
            $expires_in = $token->expires_in;
            if($expires_in < date("Y-m-d H:i:s",strtotime('now'))){
                //过期了
                $is_outtime = true;
                //删除凭证
                $token->status = 0;
                $token->save();
            }else{
                //没有过期，直接返给前端

                $this->success('获取access_token成功(已存在凭证，且没有过期)！',[
                    'access_token' => $token->access_token,
                    'expires_in' => $expires_in
                ]);
            }
        }

        if($token == "" || $is_outtime === true){
            //access_token无凭证或凭证过期则重新获取
            $appid = env('WECHAT.APPID');
            $appsecret = env('WECHAT.APPSECRET');
            $request_url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid=".$appid.'&secret='.$appsecret;
            // 1. 初始化
            $ch = curl_init();
            // 2. 设置选项，包括URL
            curl_setopt($ch,CURLOPT_URL,$request_url);
            curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
            curl_setopt($ch,CURLOPT_HEADER,0);
            // 3. 执行并获取HTML文档内容
            $output = curl_exec($ch);
            if($output === FALSE ){
                //echo "CURL Error:".curl_error($ch);
                $this->error('获取失败（CURL Error）。errMsg:'.curl_error($ch),null,401);
            }
            // 4. 释放curl句柄
            curl_close($ch);
            //获取AccessToken成功，数据解析
            $output_obj = json_decode($output, true);
            if(isset($output_obj['access_token'])){
                $access_token = $output_obj['access_token'];
                $expires_in = date("Y-m-d H:i:s",time()+$output_obj['expires_in']);
                //保存至数据库
                $token2 = new Token();
                $token2->access_token = $access_token;
                $token2->expires_in = $expires_in;
                $token2->save();
                $this->success('新获取access_token成功！',[
                    'access_token' => $access_token,
                    'expires_in' => $expires_in
                ]);
            }
            $this->error('获取失败。errMsg:'.$output,null,401);
        }
    }


    /**
     * 以手机号获取临时凭据code换取用户手机号
     * @param $code
     */
    public function getPhoneNumber($code){
        //找到接口调用凭证
        $token = $this->getAccessTokenByService();
        $request_url = "https://api.weixin.qq.com/wxa/business/getuserphonenumber?access_token=".$token;
        // 1. 初始化
        $ch = curl_init();

        // 2. 设置选项，包括URL
        curl_setopt($ch,CURLOPT_URL,$request_url);
        curl_setopt($ch,CURLOPT_POST,true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array('code' => $code)));
        curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
        curl_setopt($ch,CURLOPT_HEADER,0);
        // 3. 执行并获取HTML文档内容
        $output = curl_exec($ch);
        if($output === FALSE ){
            //echo "CURL Error:".curl_error($ch);
            $this->error('获取用户手机号失败（CURL Error）。errMsg:'.curl_error($ch),null,401);
        }
        //获取用户手机号成功，数据解析
        $output_obj = json_decode($output, true);
        if(isset($output_obj['phone_info'])){
            $phone_info = $output_obj['phone_info'];
            $this->success('获取用户手机号成功！',$phone_info,1);
        }
        $this->error('获取用户手机号失败。code:'.$code." token:".$token,$output,401);

    }


    public function decryptData($appid,$sessionKey, $encryptedData, $iv, &$data )
    {
        if (strlen($sessionKey) != 24) {return -41001;}
        $aesKey=base64_decode($sessionKey);
        if (strlen($iv) != 24) {return -41002;}
        $aesIV=base64_decode($iv);
        $aesCipher=base64_decode($encryptedData);
        $result=openssl_decrypt( $aesCipher, "AES-128-CBC", $aesKey, 1, $aesIV);
        $dataObj=json_decode( $result );
        if( $dataObj  == NULL ){ return -41003;}
        if( $dataObj->watermark->appid != $appid){return -41003;}
        $data = $result;
        return 0;
    }


    public function getPhoneByCode(){

        $js_code = $this->request->post('code','');
        $iv = $this->request->post('iv','');
        $encryptedData = $this->request->post('encryptedData','');


        /**必须先进入登录状态，然后拿到phone的code去请求然后拿到access_code，请求phone的接口 */
        $appid = env('WECHAT.APPID');
        $secret = env('WECHAT.APPSECRET');

        $url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid=$appid&secret=$secret";
        $access_token = json_decode(curl_get($url),true);

        $url = 'https://api.weixin.qq.com/sns/jscode2session?appid=' . $appid . '&secret=' . $secret . '&js_code=' . $js_code . '&grant_type=authorization_code';
        $data = "";
        $ch = curl_init();$header=[];
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HEADER, $header);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $rest= curl_exec($ch);
        curl_close($ch);
        if ($rest) {
            $recod = json_decode($rest);
            $session_key =$recod->session_key;
            $openid = $recod->openid;
            $errCode = $this->decryptData($appid, $session_key,$encryptedData, $iv, $data1); //微信解密函数
            if ($errCode == 0) {
                $data = json_decode($data1, true);
                $phone = $data['phoneNumber'];

                if($phone != ""){
                    //完成绑定登录

                    $user = new \app\model\User();
                    $user = $user->where('phone',$phone)->where('status','<>',0)->find();
                    if(empty($user) || $user == ""){
                        $user2 = new \app\model\User();
                        //不存在用户注册用户
                        $user2->openid = $openid;
                        $user2->phone = $phone;
                        $user2->ip = $this->request->ip();
                        if($session_key != ""){
                            $user2->session_key = $session_key;
                            $user2->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
                        }
                        $user2->save();
                        $this->success('创建新用户成功！',$user2,1);
                    }else{
                        //手机号已绑定过微信用户（存在用户），更换绑定的openid
                        if(isset($user->id) && $user->id != ""){
                            $user->openid = $openid;
                            $user->phone = $phone;
                            $user->lastip =  $this->request->ip();
                            if($user->session_key != $session_key && $session_key != ""){
                                $user->session_key = $session_key;
                                $user->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
                            }
                            $user->save();
                            $this->success('已存在用户，获取用户信息并更新用户openid成功！',$user,1);
                        }else{
                            $this->error('请求失败',null,401);
                        }



                    }
                }else{
                    //获取手机号失败
                    $this->error('获取手机号失败!',$data,403);
                }
            } else {
                $this->error('请求失败',null,401);
            }

        } else {
            $this->error('网络请求失败',null,402);
        }
    }


    /**
     * ①临时凭据code换取openid（用户授权）
     */
    public function getOpenidByCode()
    {
        $code = $this->request->get('code','');
        $appid = env('WECHAT.APPID');
        $appsecret = env('WECHAT.APPSECRET');
        //$request_url = 'https://api.weixin.qq.com/sns/oauth2/access_token?appid='.$appid.'&secret='.$appsecret.'&code='.$code.'&grant_type=authorization_code';
        $request_url = 'https://api.weixin.qq.com/sns/jscode2session?appid='.$appid.'&secret='.$appsecret.'&js_code='.$code."&grant_type=authorization_code";

        // 1. 初始化
        $ch = curl_init();
        // 2. 设置选项，包括URL
        curl_setopt($ch,CURLOPT_URL,$request_url);
        curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
        curl_setopt($ch,CURLOPT_HEADER,0);
        // 3. 执行并获取HTML文档内容
        $output = curl_exec($ch);
        if($output === FALSE ){
            echo "CURL Error:".curl_error($ch);
        }
        // 4. 释放curl句柄
        curl_close($ch);
        //获取token和openid成功，数据解析

        //session_key  unionid errmsg openid errcode
        //$this->success('换取access_token、openid成功！',$output,1);

        $output_obj = json_decode($output, true);

        if(isset($output_obj['openid']) && ''!=  $output_obj['openid'] ){
            //如果换取到了openid和登录态，则查库以更新登录态
            $user = new \app\model\User();
            $user = $user->where('openid',$output_obj['openid'])->find();
            if($user != ""){
                $user->session_key = $output_obj['session_key'];
                $user->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
                $user->save();
            }

            $this->success('获取openid成功！',[
                'openid' => $output_obj['openid'],
                'session_key' => $output_obj['session_key']
            ],1);
        }else{
            $this->error('获取openid失败！（errMsg:'.$output.'）',null,401);
        }
    }

    /**
     * 2.以openid查询用户是否注册且填写手机号
     */
    public function getUserInfoByOpenid(){

        $openid = $this->request->get('openid');
        $session_key = $this->request->get('session_key',''); //登录态，可不传，传则更新（一般来说首次登录前要传）

        $user = new \app\model\User();
        $user = $user->where('openid',$openid)->find();
        if($user != ""){
            //存在用户返回信息
            if(in_array(intval($user->status),[1])){
                //更新用户登录凭据
                if($session_key!=""){
                    if($user->session_key != $session_key){
                        $user->session_key = $session_key;
                        $user->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
                        $user->save();
                    }
                }
                $this->success('拉取用户信息成功！',$user,1);
            }
        }else{
            //不存在该用户，请完成手机号拉取后调用【注册绑定】接口
            $this->error('不存在该用户，请完成手机号拉取后调用【注册绑定】接口',null,401);
        }

    }


    /**
     * ③以openid绑定手机号以完成注册（手机号由微信拉取或通过验证码验证）
     */
    public function bindPhoneByOpenid(){
        $openid = $this->request->post('openid');
        $phone = $this->request->post('phone');
        $session_key = $this->request->post('session_key','');
        $pwd = $this->request->post('pwd','');



        $user = new \app\model\User();
        $user = $user->where('phone',$phone)->where('status','<>',0)->find();
        if($user == ""){

            $user2 = new \app\model\User();

            //不存在用户注册用户
            $user2->openid = $openid;
            $user2->phone = $phone;
            if($pwd != ""){
                $user2->pwd = $pwd;
                //验证密码的格式是否正确
                if(strlen($user2->pwd) < 6){
                    $this->error('密码长度过短！请重新设置。',null,403);
                }
            }

            if($session_key != ""){
                $user2->session_key = $session_key;
                $user2->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
            }
            $user2->save();
            $this->success('创建新用户成功！',$user2,1);
        }else{
            //手机号已绑定过微信用户（存在用户），更换绑定的openid
            if($pwd != ""){
                $this->error('无法通过此接口修改已存在用户的密码。请检查后重试。',null,402);
            }

            $user->openid = $openid;
            $user->phone = $phone;
            if($user->session_key != $session_key && $session_key != ""){
                $user->session_key = $session_key;
                $user->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
            }
            $user->save();
            $this->success('已存在用户，获取用户信息并更新用户openid成功！',$user,1);
        }

    }


    /**
     * 更新用户资料(留空则字段不更新)
     * @param int $id
     * @param string $nickname
     * @param string $realname
     * @param string $idnumber
     * @param string $sex
     * @param string $imgsid
     * @param string $session_key
     * @param string $status
     * @param string $phone
     */
    public function updateUserInfoById($id,$nickname="",$realname="",$idnumber="",$sex="",$imgsid="",$session_key="",$status="",$phone=""){
        //验证用户是否水平越权
        $headers = getallheaders();
        $request_uid = $headers['Request-Uid'] ?? '';
        $request_uid = intval($request_uid);
        if($request_uid != intval($id)){
            $this->error('请求非法，请检查后重试！',null,401);
        }


        $user = new \app\model\User();
        $user = $user->where('status','<>',0)->find(intval($id));

        if($user == ""){
            //不存在该用户
            $this->error('不存在该用户，请检查后重试！',null,401);
        }
        if($nickname!=""){
            $user->nickname = $nickname;
        }
        if($realname!=""){
            $user->realname = $realname;
        }
        if($idnumber!=""){
            $user->idnumber = $idnumber;
        }
        if($sex!=""){
            $user->sex = $sex;
        }
        if($session_key != "" && $session_key != $user->session_key){
            $user->session_key = $session_key;
            $user->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
        }
        if($imgsid!=""){
            $user->imgsid = $imgsid; //头像资源id
        }

        if($status != "" && in_array($status,[1,2])){
            $user->status = $status;
        }

        if($phone != "" && $phone != $user->phone){
            //查询是否冲突,新手机号不能有其他记录绑定了该手机号
            $user2 = new \app\model\User();
            $is_exist = $user2->where('phone',$phone)->where('status','<>',0)->count();
            if($is_exist > 0){
                $this->error('已有其他微信绑定了此手机号，请更换绑定后再试。',null,403);
            }else{
                //不存在记录，进行更换
                $user->phone = $phone;
            }
        }

        $res = $user->save();
        if($res){
            $this->success("更新用户资料成功！",$user,1);
        }else{
            $this->error("更新用户资料失败，请检查后重试！",null,402);
        }
    }

    /**
     * 拉取某用户的基本信息
     * @param $id
     */
    public function getUserInfoById($id){
         $headers = getallheaders();
        if(isset($headers['Request-Uid']) &&  $headers['Request-Uid']!=$id){
            $this->error('非法请求！',null,401);
        }

        
        $user = new \app\model\User();
        $user = $user->where('status','<>',0)->find(intval($id));
        if($user != "")
            $this->success('获取用户的基本信息成功！',$user,1);
        else
            $this->error('不存在该用户，拉取信息失败！',null,401);
    }














    /**
     * 验证签名
     */
    public function valid()
    {
        $data = $this->request;
        $data = $data->param();
        $echoStr = $data["echostr"];
        $signature = $data["signature"];
        $timestamp = $data["timestamp"];
        $nonce = $_GET["nonce"];
        //valid signature , option
        if($this->checkSignature($signature,$timestamp,$nonce)){
            echo $echoStr;
        }
    }

    private function checkSignature($signature,$timestamp,$nonce)
    {
        // you must define TOKEN by yourself
        $token = env('WECHAT.APPID');
        if (!$token) {
            echo 'TOKEN is not defined!';
        }  else {
            $tmpArr = array($token, $timestamp, $nonce);
            // use SORT_STRING rule
            sort($tmpArr, SORT_STRING);
            $tmpStr = implode( $tmpArr );
            $tmpStr = sha1( $tmpStr );

            if( $tmpStr == $signature ){
                return true;
            } else{
                return false;
            }
        }
    }








    //2.获取用户资料-基础微信信息
//    private function getUserInfoByOpenid($access_token,$openid)
//    {
//        $request_url = 'https://api.weixin.qq.com/sns/userinfo?access_token='.$access_token.'&openid='.$openid.'&lang=zh_CN';
//        //初始化一个curl会话
//        $ch = curl_init();
//        curl_setopt($ch, CURLOPT_URL, $request_url);
//        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
//        $result = curl_exec($ch);
//        curl_close($ch);
//        //$result = $this->response($result);
//        return $result;
//    }


    //3.获取用户资料-APP扩展信息

    public function getUserinfoByPhone()
    {
        if(isset($_REQUEST["openid"])){
            $openid = $_REQUEST["openid"];
            $user = [];//WechatUser::find()->where(['openid'=>$openid])->one();
            if ($user) {
                $result['error'] = 0;
                $result['msg'] = '获取成功';
                $result['user'] = $user;
            }  else {
                $result['error'] = 1;
                $result['msg'] = '没有该用户';
            }
        }  else {
            $result['error'] = 1;
            $result['msg'] = 'openid为空';
        }
        return $result;
    }



    //手机号密码登录
    public function loginByPwd($phone,$pwd,$openid = "",$session_key = ""){
        if($phone == '' || $pwd == ''){
            $this->error('手机号或密码不能为空！',null,401);
        }


        $user = new \app\model\User();
        $userinfo = $user
            ->where('phone',$phone)
            ->where('pwd',$pwd)
            ->where('status','<>',0)
            ->find();

        if($userinfo == ''){
            $this->success('登录失败，请检查密码是否匹配', [], 1);
        }else{
            if($userinfo['status'] !== 1){
                $this->success('登录失败，请检查账号是否被停用！', [], 1);
            }
            $uid = intval($userinfo['id']);
            $user2 = new \app\model\User();
            $user2 = $user2->find(intval($uid));
            if($openid != ""){
                $user2->openid = $openid;
            }
            if($session_key != ""){
                $user2->session_key = $session_key;
                $user2->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
            }
            //$user2->ip = $this->request->ip();
            $user->lastip =  $this->request->ip();
            $user2->save();
            $this->success('获取用户的基本信息成功！',$user2,1);
        }
    }


    /**
     * 发送短信验证码
     * @param $phone
     * @param int $type 1 注册短信  2 登陆验证码  3 变更密码短信 4 更改解绑手机号短信
     */
    public function sendMsgVerify($phone,$type = 2){
        if(strlen($phone) != 11){
            $this->error('手机号需为11位，请检查后重试！',null,401);
        }else{

            switch ($type){
                case 1:



                    //注册短信
                    //发送注册短信前，检查手机号是否已经注册了
                    $user_model = new \app\model\User();
                    $user_model = $user_model->where('status','<>',0)->where('phone',$phone)->find();
                    if(!empty($user_model)){
                        //已经存在用户，不允许注册
                        $this->success('已经存在用户，不允许重复注册！',false,1);
                    }else{
                        //发送注册短信
                        $sms = new Sms();
                        $code = $sms::generateNumCaptcha(6);
                        $code_model = new Code();
                        $code_model->code = $code;
                        $code_model->phone = $phone;
                        $now = time();
                        $code_model->createtime = date('Y-m-d H:i:s', strtotime('+0 minutes',$now));
                        $code_model->deletetime = date('Y-m-d H:i:s', strtotime('+5 minutes', $now));
                        $code_model->status = 2;
                        $code_model->save();
                        $res = $sms::sendRegCode($code,$phone);
                        $res = json_decode($res);
                        //判断发送逻辑
                        if($res->statusCode == 200 && $res->body->Code == "OK"){
                            $this->success('发送注册短信验证码成功！',$res,1);
                        }else{
                            $this->success('发送注册短信验证码失败！原因为：'.$res->body->Message,$res,1);
                        }
                    }
                    break;
                case 3:
                    //变更密码短信
                    $sms = new Sms();
                    $code = $sms::generateNumCaptcha(6);
                    $code_model = new Code();
                    $code_model->code = $code;
                    $code_model->phone = $phone;
                    $now = time();
                    $code_model->createtime = date('Y-m-d H:i:s', strtotime('+0 minutes',$now));
                    $code_model->deletetime = date('Y-m-d H:i:s', strtotime('+5 minutes', $now));
                    $code_model->status = 3;
                    $code_model->save();
                    $res = $sms::sendFindPwdCode($code,$phone);
                    $res = json_decode($res);
                    //判断发送逻辑
                    if($res->statusCode == 200 && $res->body->Code == "OK"){
                        $this->success('发送变更密码短信验证码成功！',$res,1);
                    }else{
                        $this->success('发送变更密码短信验证码失败！原因为：'.$res->body->Message,$res,1);
                    }
                    break;
                case 4:
                    //更改解绑手机号短信
                    $sms = new Sms();
                    $code = $sms::generateNumCaptcha(6);
                    $code_model = new Code();
                    $code_model->code = $code;
                    $code_model->phone = $phone;
                    $now = time();
                    $code_model->createtime = date('Y-m-d H:i:s', strtotime('+0 minutes',$now));
                    $code_model->deletetime = date('Y-m-d H:i:s', strtotime('+5 minutes', $now));
                    $code_model->status = 4;
                    $code_model->save();
                    $res = $sms::sendDealPhoneCode($code,$phone);
                    $res = json_decode($res);
                    //判断发送逻辑
                    if($res->statusCode == 200 && $res->body->Code == "OK"){
                        $this->success('发送更改绑定手机号短信短信验证码成功！',$res,1);
                    }else{
                        $this->success('发送更改绑定手机号短信验证码失败！原因为：'.$res->body->Message,$res,1);
                    }
                    break;
                case 2:
                default:
                    $user_model_exist = new \app\model\User();
                    $user_model_exist = $user_model_exist->where('status','<>',0)->where('phone',$phone)->find();
                    if(empty($user_model_exist)){
                        //不存在用户，不允许登录
                        $this->success('不存在用户，请先注册！',false,1);
                    }


                    //登陆验证码
                    $sms = new Sms();
                    $code = $sms::generateNumCaptcha(4);
                    $code_model = new Code();
                    $code_model->code = $code;
                    $code_model->phone = $phone;
                    $now = time();
                    $code_model->createtime = date('Y-m-d H:i:s', strtotime('+0 minutes',$now));
                    $code_model->deletetime = date('Y-m-d H:i:s', strtotime('+5 minutes', $now));
                    $code_model->status = 1;
                    $code_model->save();
                    $res = $sms::sendLoginCode($code,$phone);
                    $res = json_decode($res);
                    //判断发送逻辑
                    if($res->statusCode == 200 && $res->body->Code == "OK"){
                        $this->success('发送登录短信验证码成功！',$res,1);
                    }else{
                        $this->success('发送登录短信验证码失败！原因为：'.$res->body->Message,$res,1);
                    }
                    break;
            }
        }
    }


    /**
     * 验证短信验证码是否正确
     * @param string|int $phone
     * @param string|int $type 1 注册短信  2 登陆验证码  3 变更密码短信 4 更改解绑手机号短信
     * @param string $code
     * @param int $reset 是否重置 1 验证后自动重置，该验证码立即失效（默认）  0 不重置
     * @param string $openid 可仅登录注册时填写，用户openid，登录成功后，更新openid，注册成功后，存储openid
     * @param string $session_key
     *  @param string $pwd
     */
    public function checkCode($phone,$type,$code,$reset = 1,$openid = "",$session_key = "",$pwd=""){
        switch ($type){
            case 1:
                //注册短信
                //注册前，检查手机号是否已经注册了
                $user_model_exist = new \app\model\User();
                $user_model_exist = $user_model_exist->where('status','<>',0)->where('phone',$phone)->find();
                if(!empty($user_model_exist)){
                    //已经存在用户，不允许注册
                    $this->success('已经存在用户，不允许重复注册！',false,1);
                }
                $code_model = new Code();
                $code_model = $code_model
                    ->where('phone',$phone)
                    ->where('code',$code)
                    ->where('status',2)
                    ->whereTime('deletetime','>',strtotime('now'))
                    ->order('createtime','desc')
                    ->find();
                if(!empty($code_model) ){
                    //验证成功
                    //验证码失效
                    if($reset){
                        $code_model2 = new Code();
                        $code_model2 = $code_model2->find(intval($code_model['id']));
                        $code_model2->status = 0;
                        $code_model2->save();
                    }

                    //进行用户注册
                    $user_model = new  \app\model\User();
                    $user_model->nickname = "微信用户";
                    $user_model->openid = $openid;
                    $user_model->phone = $phone;
                    $user_model->ip = $this->request->ip();
                    if($pwd != ""){
                        $user_model->pwd = $pwd;
                        //验证密码的格式是否正确
                        if(strlen($user_model->pwd) < 6){
                            $this->error('密码长度过短！请重新设置。',null,401);
                        }
                    }

                    if($session_key != ""){
                        $user_model->session_key = $session_key;
                        $user_model->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
                    }
                    $user_model->save();
                    $this->success('注册新用户成功！',$user_model,1);
                }else{
                    //验证失败
                    $this->success('注册短信验证码不匹配！',false,1);
                }
                break;
            case 2:
                //获取登录验证码前，先要确认这个号码已注册
                $user_model_exist = new \app\model\User();
                $user_model_exist = $user_model_exist->where('status','<>',0)->where('phone',$phone)->find();
                if(empty($user_model_exist)){
                    //不存在用户，不允许登录
                    $this->success('不存在用户，请先注册！',false,1);
                }



                //登陆验证码
                $code_model = new Code();
                $code_model = $code_model
                    ->where('phone',$phone)
                    ->where('code',$code)
                    ->where('status',1)
                    ->whereTime('deletetime','>',strtotime('now'))
                    ->order('createtime','desc')
                    ->find();
                if(!empty($code_model)){
                    //验证成功
                    //验证码失效
                    if($reset){
                        $code_model2 = new Code();
                        $code_model2 = $code_model2->find(intval($code_model['id']));
                        $code_model2->status = 0;
                        $code_model2->save();
                    }




                    //进行用户登录操作,更新登录信息（openid，ip，。。。）
                    $user_model = new \app\model\User();
                    $user_model = $user_model->where('phone',$phone)->where('status','<>',0)->find();



                    if($openid != ""){
                        $user_model -> openid = $openid;
                    }

                    if($session_key != ""){
                        $user_model->session_key = $session_key;
                        $user_model->session_key_updatetime = date("Y-m-d H:i:s",strtotime('now'));
                    }


                    //$user_model->ip = $this->request->ip();


                    $user_model->save();



                    if(empty($user_model)){
                        $this->error('没有找到该用户信息，请检查后重试！',false,401);
                    }
                    $this->success('验证成功！',$user_model,1);
                }else{
                    //验证失败
                    $this->success('登录短信验证码不匹配！',false,1);
                }
                break;
            case 3:
                //变更密码短信
                $code_model = new Code();
                $code_model = $code_model
                    ->where('phone',$phone)
                    ->where('code',$code)
                    ->where('status',3)
                    ->whereTime('deletetime','>',strtotime('now'))
                    ->order('createtime','desc')
                    ->find();
                if(!empty($code_model)){
                    //验证成功
                    //验证码失效
                    if($reset){
                        $code_model2 = new Code();
                        $code_model2 = $code_model2->find(intval($code_model['id']));
                        $code_model2->status = 0;
                        $code_model2->save();
                    }
                    $this->success('验证成功！',true,1);
                }else{
                    //验证失败
                    $this->success('找回密码短信验证码不匹配！',false,1);
                }
                break;
            case 4:
                //更改解绑手机号短信
                $code_model = new Code();
                $code_model = $code_model
                    ->where('phone',$phone)
                    ->where('code',$code)
                    ->where('status',4)
                    ->whereTime('deletetime','>',strtotime('now'))
                    ->order('createtime','desc')
                    ->find();
                if(!empty($code_model)){
                    //验证成功
                    //验证码失效
                    if($reset){
                        $code_model2 = new Code();
                        $code_model2 = $code_model2->find(intval($code_model['id']));
                        $code_model2->status = 0;
                        $code_model2->save();
                    }
                    $this->success('验证成功！',true,1);
                }else{
                    //验证失败
                    $this->success('换绑手机号短信验证码不匹配！',false,1);
                }
                break;
            default:
                $this->error('请填写type字段：1 注册短信  2 登陆验证码  3 变更密码短信 4 更改解绑手机号短信',null,401);
                break;
        }
    }

}
