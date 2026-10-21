<?php
namespace app\controller\admin;

use app\BaseController;

class User extends BaseController
{
    protected $middleware = [
        \app\middleware\CheckWebToken::class => ['only' => ['getUserList','updateUserInfoByAdmin']]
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
        $data = [];
        $item1 = [
            'name' => '标准版',
            'price' => 3980.00,
            'status' => 1 //1 正常售卖 2 缺货 0下架
        ];
        $item2 = [
            'name' => '高配版',
            'price' => 4980.00,
            'status' => 2 //1 正常售卖 2 缺货 0下架
        ];
        array_push($data,$item1,$item2);
        $this->success("查询成功！",$data,1);
    }



    /**
     * 查询小程序用户列表
     * @param int $aid 管理员id
     * @param string $keyword
     */
    public function getUserList($aid,$keyword="",$page=1,$num=10){

        $power_flag = self::checkPower($aid,6);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }


        if($page<1){
            $page = 1;
        }
        $data = [];
        $user = new  \app\model\User();
        $user_select = $user->field('id,openid,phone,nickname,realname,idnumber,imgsid,createtime,updatetime,score,sex,ip,status')
            ->where('id','like',"%$keyword%")
            ->whereOr('openid','like',"%$keyword%")
            ->whereOr('phone','like',"%$keyword%")
            ->whereOr('nickname','like',"%$keyword%")
            ->whereOr('realname','like',"%$keyword%")
            //->whereOr('ip','like',"%$keyword%")
            ->whereOr('idnumber','like',"%$keyword%")
            ->limit(($page-1)*$num,$num)
            ->select();

        $data['data'] = $user_select;

        $user_count = $user
            ->where('id','like',"%$keyword%")
            ->whereOr('openid','like',"%$keyword%")
            ->whereOr('phone','like',"%$keyword%")
            ->whereOr('nickname','like',"%$keyword%")
            ->whereOr('realname','like',"%$keyword%")
            //->whereOr('ip','like',"%$keyword%")
            ->whereOr('idnumber','like',"%$keyword%")
            ->count();

        $data['count'] = $user_count;

        $this->success("查询成功！共查询到".count($user_select)."条信息(总计： $user_count 条数据)。",$data,1);
    }

    /**
     * 7.管理员更新某用户资料
     * @param int $aid
     */
    public function updateUserInfoByAdmin($aid){
        //验证是否有管理员权限
        $power_flag = self::checkPower($aid,7);
        if(!$power_flag){
            $this->error('权限访问受限，请联系管理员。',null,401);
        }

        $id = $this->request->post('id');
        $nickname = $this->request->post('nickname','');
        $realname = $this->request->post('realname','');
        $idnumber = $this->request->post('realname','');
        $sex = $this->request->post('sex',0);
        $phone = $this->request->post('phone',"");
        $imgsid = $this->request->post('imgsid',"");
        $status = $this->request->post('status','');

        $pwd =  $this->request->post('pwd','');

        $user = new \app\model\User();
        $user =  $user->where('id',intval($id))->find();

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

        if($phone != ""){
            $user-> phone = $phone;
        }
        if($imgsid!=""){
            $user->imgsid = $imgsid; //头像资源id
        }

        if($status != ''){
            $user->status = $status;
        }

        if($pwd !== '' && strlen($pwd)>=6){
            $this->pwd = $pwd; //TODO 重置密码逻辑
        }

        $user->save();
        $this->success("更新用户资料成功！",null,1);
    }

}
