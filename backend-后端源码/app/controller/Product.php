<?php
namespace app\controller;

use app\BaseController;
use app\model\Price;
use app\model\Productcate;
use think\facade\Db;

class Product extends BaseController
{
    public function index()
    {
        return 'hello product!';
    }

    /**
     * 获取机车产品的分类列表
     */
    public function getProductCateList(){
        $pc = new Productcate();
        $pc = $pc->where('status',1)->order('sort','desc')->select();
        $this->success('获取机车产品的分类列表成功！共拉取到'.count($pc)."条数据。",$pc,1);
    }

    public function createCate(){
        $aid=request()->post('aid');
        $cateName=request()->post('cateName');
        $sort=request()->post('sort');
        $pc = new Productcate();
        $data=[
            'catename'     =>  $cateName,
            'sort'         =>  intval($sort),
            'adminid'      =>  intval($aid)
        ];
        $create=$pc->save($data);
        if ($create){
            $this->success("新增成功");
        }else{
            $this->error("新增失败");
        }

    }

    public function delCate(){
        $pc = new Productcate();
        $id=request()->post('id');
        $del=$pc->where('id',intval($id))->update(['status'=>0]);
        if ($del){
            $this->success("删除成功");
        }else{
            $this->error("删除失败");
        }
    }

    public function upCate(){
        $aid=request()->post('aid');
        $cateName=request()->post('cateName');
        $sort=request()->post('sort');
        $id=request()->post('id');
        if (empty($id)){
            return json([
                'code'     =>   100,
                'msg'      =>   '类型id不能为空'
            ]);
        }
        $pc = new Productcate();
        $data=[
            'catename'     =>  $cateName,
            'sort'         =>  intval($sort),
            'adminid'      =>  intval($aid),
        ];
        $create=$pc->where('id',intval($id))->where('status','<>',0)->update($data);
        if ($create){
            return json([
                'code'     =>   200,
                'msg'      =>   '修改成功'
            ]);
        }else{

            return json([
                'code'     =>   100,
                'msg'      =>   '修改失败'
            ]);
        }

    }

    /**
     * 获取机车产品列表
     * @param int $type 1仅机车 2仅配件
     * @param string $noreadid 不拉取的id列表
     * @param int $num 默认 20条
     * @param int|string $cateid 分类ID，仅对type=1时生效且必填
     */
    public function getProductList($type = 1,$noreadid = "",$num = 20,$cateid = ""){
        $product = new \app\model\Product();


        $type = intval($type);

        $goods_info = [];

        // 清洗$noreadid：只保留纯数字和逗号，防止SQL注入
        $noreadid_safe = '';
        if($noreadid !== ''){
            $ids = array_filter(explode(',', $noreadid), function($v){ return is_numeric(trim($v)); });
            $noreadid_safe = implode(',', array_map('intval', $ids));
        }

        if($type === 1){
            //获取指定类型的机车（只展示上架状态）
            $query = $product
                ->where('status',1)
                ->wherein('type',[1,4])
                ->where('cateid',$cateid);
            if($noreadid_safe !== ''){
                $query = $query->where('id','not in',$noreadid_safe);
            }
            $goods_info = $query->limit($num)->select();
        }

        if($type === 2){
            //获取配件（只展示上架状态）
            $query = $product
                ->where('status',1)
                ->where('type',2);
            if($noreadid_safe !== ''){
                $query = $query->where('id','not in',$noreadid_safe);
            }
            $goods_info = $query->limit($num)->select();
        }


        $this->success("获取产品列表成功！共拉取到".count($goods_info)."件商品。",$goods_info,1);
    }

    /**
     * 获得单个产品的详细信息
     * @param string $pid
     */
    public function getProductInfoByPid($pid = ''){
        $product = new \app\model\Product();
        $price = new  \app\model\Price();
        $goods_info = $product->where('status',1)->find(intval($pid));
        if(!empty($goods_info)){
            $item_prices  = $price->where('gid',$pid)->select();
            if(count($item_prices) > 0 ){
                $goods_info['price_info'] = $item_prices;
            }
            $this->success("请求成功！",$goods_info,1);
        }else{
            $this->error("未找到该商品信息！",null,401);
        }
    }


    /**
     * 查询用户是否有资格购买某限量机车商品（基于身份证）
     * @param string $idnumber
     * @param int $pid
     */
    public function getCanBuyProductNumByIdnumber($idnumber,$pid){
        $product = new \app\model\Product();
        $product = $product->find($pid);
        if(!empty($product)){
            $limitnum = $product['limitnum'];

            // 联合限购分组：如果该产品有 limit_group，则统计同组所有产品的订单
            $pidCondition = $pid;
            $limitGroup = Db::name('goods')->where('id', $pid)->value('limit_group');
            if(!empty($limitGroup)){
                $groupPids = Db::name('goods')->where('limit_group', $limitGroup)->where('status', '<>', 0)->column('id');
                if(count($groupPids) > 1){
                    $pidCondition = $groupPids;
                }
            }

            $order = new \app\model\Order();
            //基于身份证号限购
            if(is_array($pidCondition)){
                $had_buy_num = $order->where('idnumber',$idnumber)->where('pid','in',$pidCondition)->where('status','not in','5,7,9')->count();
            }else{
                $had_buy_num = $order->where('idnumber',$idnumber)->where('pid',$pidCondition)->where('status','not in','5,7,9')->count();
            }

            if($limitnum == 0 || $had_buy_num <  $limitnum){
                //还可以购买
                $this->success('没有超过限购数量，可以购买！',[
                    'can_buy' => true,
                    'limitnum' => $limitnum,
                    'had_buy_num' => $had_buy_num
                ],1);
            }else{
                //不能购买
                $this->success('已超过限购数量（'.$had_buy_num.'/'.$limitnum.'），不可购买',[
                    'can_buy' => false,
                    'limitnum' => $limitnum,
                    'had_buy_num' => $had_buy_num
                ],1);
            }
        }else{
            $this->error('查询的商品不存在！',null,401);
        }

    }


    /**
     * 查询用户是否有资格购买某限量机车商品（基于账号）
     * @param int $id
     * @param int $pid
     */
    public function getCanBuyProductNumByPid($id,$pid){
        $product = new \app\model\Product();
        $product = $product->find($pid);
        if(!empty($product)){
            $limitnum = $product['limitnum'];

            // 联合限购分组：如果该产品有 limit_group，则统计同组所有产品的订单
            $pidCondition = $pid;
            $limitGroup = Db::name('goods')->where('id', $pid)->value('limit_group');
            if(!empty($limitGroup)){
                $groupPids = Db::name('goods')->where('limit_group', $limitGroup)->where('status', '<>', 0)->column('id');
                if(count($groupPids) > 1){
                    $pidCondition = $groupPids;
                }
            }

            $order = new \app\model\Order();
            //基于账号限购
            if(is_array($pidCondition)){
                $had_buy_num = $order->where('userid',$id)->where('pid','in',$pidCondition)->where('status','not in','5,7,9')->count();
            }else{
                $had_buy_num = $order->where('userid',$id)->where('pid',$pidCondition)->where('status','not in','5,7,9')->count();
            }

            if($limitnum == 0 || $had_buy_num <  $limitnum){
                //还可以购买
                $this->success('没有超过限购数量，可以购买！',[
                    'can_buy' => true,
                    'limitnum' => $limitnum,
                    'had_buy_num' => $had_buy_num
                ],1);
            }else{
                //不能购买
                $this->success('已超过限购数量（'.$had_buy_num.'/'.$limitnum.'），不可购买',[
                    'can_buy' => false,
                    'limitnum' => $limitnum,
                    'had_buy_num' => $had_buy_num
                ],1);
            }
        }else{
            $this->error('查询的商品不存在！',null,401);
        }

    }

}
