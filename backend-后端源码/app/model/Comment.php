<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Comment extends Model
{
    //

    protected  $table = 'zxjc_comment';

    protected $append = ['img','author','comment_top_three'];


    public function getImgAttr($value,$data){
        //评论本身的图图.
        $img = new Source();
        if($this->imgsid !=""){
            $img = $img->field('id,url,thumbnail,thumbwidth,thumbheight,fileurl,width,height,suffix')
                ->where('status',1)
                ->find(intval($this->imgsid));
            if($img != ""){
                return $img;
            }
        }else{
            return [];
        }
    }

    public function getAuthorAttr($value,$data){
        //找出评论的作者信息
        $user = new User();
        $user = $user->find(intval($this->userid));
        $user_info = [
            'id' => $user->id,
            'nickname' => $user->nickname,
            'headimgurl' => $user->headimgurl, //默认头像
            'ip' => $user->ip,
            'sex' => $user->sex,
        ];
        return $user_info;
    }




    //前3条下一级评论
    public function getCommentTopThreeAttr($value,$data){
        $comment = new Comment();
        $comment_top_three = $comment->where('type',2)
            ->where('fid',$this->getAttr('id'))
            ->where('status',1)
            ->limit(3)
            ->order('createtime','desc')
            ->field('id,userid,content,imgsid,createtime')
            ->select();
        if(count($comment_top_three) > 0){
            foreach ($comment_top_three as &$item){
                //找出子评论数
                $comment2 = new Comment();
                $childcommentnum = $comment2->where('type',2)->where('fid',$item['id'])->where('status',1)->count();
                $item['childcommentnum'] = $childcommentnum;
                //拿到评论的资源文件
                if($item->imgsid != ""){
                    $s = new Source();
                    $s =  $s->field('id,url,thumbnail,thumbwidth,thumbheight,fileurl,width,height,suffix,duration')->find(intval($item->imgsid));
                    if($s != ""){
                        $item['img'] = $s;
                    }
                }
                //找到评论者的信息
                $user = new User();
                $user = $user->find(intval($item['userid']));
                $user_info = [
                    'id' => $user->id,
                    'nickname' => $user->nickname,
                    'headimgurl' => $user->headimgurl, //默认头像
                    'ip' => $user->ip,
                    'sex' => $user->sex,
                ];
                $item['author'] = $user_info;
            }
            return $comment_top_three;
        }
        return [];
    }





}
