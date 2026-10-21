<?php
namespace app\controller;

use app\BaseController;

class Store extends BaseController
{

    protected $middleware = [
        //'auth' 	=> ['except' 	=> ['hello'] ],
        'check' => ['only' 		=> ['index'] ],
    ];



    public function index()
    {
        return 'hello!';
    }

    /**
     * 查询门店信息列表
     * @param string $city 城市名，留空则查询全部
     */
    public function getStoreListByCity($city = ""){
        $data = [];
        $store = new \app\model\Store();
        $data = $store->where('city','like',"%$city%")->where('status','=',1)->order('level','asc')->select();
        $this->success("查询成功！共".count($data)."条数据。",$data,1);
    }

    /**
     * 获得某门店信息详情
     * @param int $sid 门店id
     */
    public function getStoreInfoBySid($sid){
        $data = [];
        $store = new \app\model\Store();
        $data = $store->where('status','=',1)->find($sid);
        if(empty($data) || $data == null){
            $this->error('没有找到该门店，请检查后再试。',null,401);
        }else{
            $this->success("查询门店信息成功！",$data,1);
        }

    }

    /**
     * 根据用户经纬度获得最近的门店信息
     * @param $lon
     * @param $lat
     */
    public function getNearStoreByPos($lon,$lat){
        $stores = [];
        $store_model = new \app\model\Store();
        $stores = $store_model->where('status',1)
            ->where('lon','<>',"")
            ->where('lat','<>',"")
            ->where('phone','<>',"")
            ->select();
        if($stores!="" && !empty($stores)){
            $min_distance = null;
            $min_store = null;

            //有门店符合条件，进行计算位置
            foreach ($stores as &$store){
                $lon2 = $store['lon'];
                $lat2 = $store['lat'];
                if(!is_numeric($lon2) || !is_numeric($lat2)) continue;
                $distance = $this->getDistance($lat,$lon,$lat2,$lon2);
                $store['distance'] = round($distance, 2);
                if($min_distance === null){
                    $min_distance = $distance;
                    $min_store = $store;
                }
                if($distance < $min_distance){
                    $min_distance = $distance;
                    $min_store = $store;
                }
            }

            $this->success('找到距离最近门店信息，距离您'.$min_distance.'km。',[
                'store' => $min_store
            ],1);
        }else{
            //没有门店符合条件
            $this->error('用户附近没有找到门店，请稍后重试！',null,401);
        }
    }

    function getDistance($lat1, $lng1, $lat2, $lng2) {
        $earthRadius = 6371; // 地球半径，单位为公里
        $lat1 = floatval($lat1);
        $lng1 = floatval($lng1);
        $lat2 = floatval($lat2);
        $lng2 = floatval($lng2);
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng/2) * sin($dLng/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $earthRadius * $c;
        return $distance; // 返回距离，单位为公里
    }
}
