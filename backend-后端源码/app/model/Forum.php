<?php
declare (strict_types = 1);

namespace app\model;

use think\Exception;
use think\Model;
use yfhelper\Imgcompress;

/**
 * @mixin \think\Model
 */
class Forum extends Model
{
    //

    protected  $table = 'zxjc_forum';

    protected $append = ['imgs','nextlevel_commentnum','video','author','like_list','comment_top_three'];

    public function getImgsAttr($value,$data){
        $group_imgsid = $this->getAttr('imgsid');
        $source = new Source();
        $source = $source->where('status',1)->where('id','in',$group_imgsid)->field('id,url,thumbnail,thumbwidth,thumbheight,fileurl,width,height,suffix')->select();
        if(count($source)>0){
            return $source;
        }else{
            return [];
        }
    }

    public function nextlevel_commentnum($value,$data){
        $commont = new Comment();
        $nextlevel_commentnum = $commont->where('type',1)->where('fid',$this->id)->where('status',1)->count();
        return $nextlevel_commentnum;
    }

    public function getVideoAttr($value,$data){
        $videoid = $this->getAttr('videoid');
        if($videoid != null){
            $source = new Source();
            $source = $source->where('id',$videoid)->where('status',1)->field('id,url,thumbnail,thumbwidth,thumbheight,fileurl,width,height,suffix,duration')->find();
            if(count($source)>0){
                return $source;
            }
        }
        return [];
    }

    public function getAuthorAttr($value,$data){
        $userid = $this->getAttr('userid');
        $user = new User();
        $user = $user->field('nickname,imgsid,sex,ip')->find(intval($userid));
        $data = [
            'nickname' => "佚名",
            'headimgurl' => "", //默认头像
            'sex' => 0,
            'ip' => ""
        ];
        if($user != ""){
            //返回用户信息
            $headimgsid = $user->imgsid;
            //头像
            $source = new Source();
            $thumbnail = $source->where('id',$headimgsid)->where('status',1)->value('thumbnail');
            if($thumbnail != ""){
                $data = [
                    'nickname' => $user->nickname,
                    'headimgurl' => $thumbnail,
                    'sex' => $user->sex,
                    'ip' => $user->ip
                ];
            }else{
                $data = [
                    'id' => $user->id,
                    'nickname' => $user->nickname,
                    'headimgurl' => "", //默认头像
                    'sex' => $user->sex,
                    'ip' => $user->ip
                ];
            }
        }
        return $data;
    }

    //点赞列表
    public function getLikeListAttr($value,$data){
        $likelist = new Forumlike();
        $fid = $this->getAttr('id');
        $likelist_ids = $likelist->where('type',1)->where('status',1)->where('fid',$fid)->column('userid');
        //拿到点赞者的信息
        $user = new User();
        $user_info = $user->where('id','in',$likelist_ids)->where('status',1)->field('id,nickname')->select();
        if(count($user_info)>0){
            return $user_info;
        }else{
            return [];
        }
    }

    //前3条下一级评论
    public function getCommentTopThreeAttr($value,$data){
        $comment = new Comment();
        $comment_top_three = $comment->where('type',1)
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
