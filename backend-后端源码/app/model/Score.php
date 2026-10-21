<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Score extends Model
{
    //

    protected  $table = 'zxjc_score';


    /**
     * 加减积分/变更积分方法
     * @param int $uid 用户id
     * @param int $score 变更积分数
     * @param int $item 1 增加 2减少 3变更
     */
    public static function updateScoreByUid($uid,$score=0,$item=1,$otherinfo="系统变更积分",$aid=""){
        $user = new \app\model\User();
        $user = $user->find(intval($uid));
        $user_last_score = $user->score;
        switch ($item){
            case 1:
            default:
                $user_last_score_new = $user_last_score + $score;
                break;
            case 2:
                $user_last_score_new = $user_last_score - $score;
                break;
            case 3:
                $user_last_score_new = $score;
                break;
        }
        if($user_last_score_new < 0){
            //TODO 将此情况汇报给管理员，用户的积分不够扣除，已清零处理。
        }
        $score_table = new Score();
        $score_data = [
            'userid' => $uid,
            'item' => $item ,
            'score' => $score,
            'lastscore' => $user_last_score_new< 0? 0 : $user_last_score_new ,
            'otherinfo' => $otherinfo,
            'adminid' => $aid
        ];
        $score_table->insert($score_data);
        $user->score = $user_last_score_new < 0? 0 : $user_last_score_new ;
        $user->save();
    }


}
