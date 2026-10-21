<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Admin extends Model
{
    //

    protected  $table = 'zxjc_admin';


    protected $hidden = ['pwd','salt'];

    protected $append = ['roles','powerlist'];

    public function getRolesAttr($value,$data){
        $roleids = $this->getAttr('roleids');
        $role = new Role();
        $role = $role->where('id','in',$roleids)->select();
        return $role;
    }

    public function getPowerlistAttr($value,$data){
        $roleids = $this->getAttr('roleids');
        $role = new Role();
        $role = $role->where('id','in',$roleids)->column('powerlist');
        $powerlist = [];
        foreach ($role as $item){
            if($item === '*'){
                $powerlist = ['*'];
                break;
            }else{
                $powerlist_tmp = explode(',',$item);
                $mergedArray = array_unique(array_merge($powerlist_tmp, $powerlist));
                $powerlist = $mergedArray;
            }
        }
        return $powerlist;
    }
}
