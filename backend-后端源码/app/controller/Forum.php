<?php
namespace app\controller;

use app\BaseController;
use app\model\Comment;
use app\model\Feedback;
use app\model\Forumlike;
use app\model\Setting;

class Forum extends BaseController
{
    public function index()
    {
        return 'hello!';
    }

    /**
     * 查询论坛信息列表
     * @param int $sort 排序包括 1 热度(热度值=浏览次数+点赞数+评论数,并按时间降序排序)、2 点赞、3 日期
     * @param string $noreadid 不拉取的条目，多个id用逗号,隔开
     * @param int $num 默认拉取十条
     * @param string $keyword 搜索关键词
     */
    public function getForumList($sort=1,$noreadid="",$num=10,$keyword=""){
        $forum = new \app\model\Forum();
        $forum = $forum->where('id','not in',$noreadid)->where('content','like',"%$keyword%")->where('status','in',[1]);
        switch (intval($sort)){
            case 1:
                $forum = $forum->order('hotnum','desc');
                break;
            case 2:
                $forum = $forum->order('likenum','desc');
                break;
            case 3:
            default:
                $forum = $forum->order('createtime','desc');
                break;
        }
        $forum = $forum->limit($num)->select();
        //拉取后相应ids增加浏览数 + 1
        foreach ($forum as &$item){
            $item->watchnum += 1;
            $item->hotnum += 1;
            $forum2 = new \app\model\Forum();
            $forum2 = $forum2->find($item->id);
            $forum2->watchnum += 1;
            $forum2->hotnum += 1;
            $forum2->save();
        }
        $this->success("查询论坛信息列表成功！共拉取到".count($forum)."条数据",$forum,1);


    }


    /**
     * 点赞/取消点赞帖子
     * @param number|string $id 用户id
     * @param number|string $fid 帖子/评论id号
     * @param int $type 类型 1 点赞/取消点赞帖子 2 点赞/取消点赞评论
     */
    public function switchLike($id,$fid,$type = 1){
        //(1)帖子的点赞
        if($type == 1){
            //点赞后更新点赞数+1
            $fl = new  Forumlike();
            $isexist = $fl->where('userid',$id)->where('type',1)->where('fid',$fid)->find(); //1 正常 0 被用户取消喜欢
            if(isset($isexist->status)){
                //存在数据记录
                if($isexist->status == 1){
                    //已点赞，取消点赞，并更新帖子的点赞数-1,热度-1
                    $isexist->status = 0;
                    $isexist->save();
                    $forum = new \app\model\Forum();
                    $forum = $forum->find($fid);
                    $likenum = $forum->likenum;
                    $hotnum = $forum->hotnum;
                    $forum->likenum = $likenum-1;
                    $forum->hotnum = $hotnum-1;
                    $forum->save();
                    $this->success("曾经已点赞该帖子，现取消点赞成功！",[
                        'watchnum' => $forum->watchnum,
                        'hotnum' => $forum->hotnum,
                        'likenum' => $forum->likenum,  //更新最新点赞数
                        'commentnum' => $forum->commentnum,
                    ],1);
                }else{
                    //曾被取消点赞，重新点赞，并更新帖子的点赞数+1，热度+1
                    $isexist->status = 1;
                    $isexist->save();
                    $forum = new \app\model\Forum();
                    $forum = $forum->find($fid);
                    $likenum = $forum->likenum;
                    $hotnum = $forum->hotnum;
                    $forum->likenum = $likenum + 1;
                    $forum->hotnum = $hotnum + 1;
                    $forum->save();
                    $this->success("曾被取消点赞该帖子，现重新点赞成功！",[
                        'watchnum' => $forum->watchnum,
                        'hotnum' => $forum->hotnum,
                        'likenum' => $forum->likenum,  //更新最新点赞数
                        'commentnum' => $forum->commentnum,
                    ],1);
                }
            }else{
                //未存在记录，新增记录，并更新帖子的点赞数+1，热度+1

                $fl->userid = $id;
                $fl->type = 1; //1 点赞帖子 2 点赞评论
                $fl->fid = $fid; //帖子id或评论id
                $fl->status = 1; //1 正常 0 被用户取消喜欢
                $fl->save();
                //如果点赞的是帖子，还要更新它的点赞数和热度数
                $forum = new \app\model\Forum();
                $forum = $forum->find($fid);
                $likenum = $forum->likenum;
                $hotnum = $forum->hotnum;
                $forum->likenum = $likenum + 1;
                $forum->hotnum = $hotnum + 1;
                $forum->save();
                $this->success("点赞该帖子成功！",[
                    'watchnum' => $forum->watchnum,
                    'hotnum' => $forum->hotnum,
                    'likenum' => $forum->likenum,  //更新最新点赞数
                    'commentnum' => $forum->commentnum,
                ],1);
            }
        }else{
            //(2)评论的点赞
            $fl = new  Forumlike();
            $isexist = $fl->where('userid',$id)->where('type',2)->where('fid',$fid)->find(); //1 正常 0 被用户取消喜欢
            if(isset($isexist->status)){
                //存在数据记录
                if($isexist->status == 1){
                    //已点赞，取消点赞，帖子喜欢数-1，热度值 - 1
                    $isexist->status = 0;
                    $isexist->save();
                    $forum = new \app\model\Forum();
                    //找到这条评论的顶级帖子,去找到这条评论隶属的帖子id
                    $current_fid = $fid;
                    while (1){
                        $comment = new Comment();
                        $comment = $comment->find($current_fid);
                        $type = $comment->type;
                        if(intval($type) != 2){
                            break;
                        }else{
                            $current_fid = $comment->fid;
                        }
                    }

                    $forum = $forum->find($current_fid);
                    $likenum = $forum->likenum;
                    $hotnum = $forum->hotnum;
                    $forum->likenum = $likenum -1;
                    $forum->hotnum = $hotnum -1;
                    $forum->save();
                    $this->success("曾经已点赞该评论，现取消点赞成功！",[
                        'watchnum' => $forum->watchnum,
                        'hotnum' => $forum->hotnum,
                        'likenum' => $forum->likenum,  //更新最新点赞数
                        'commentnum' => $forum->commentnum,
                    ],1);
                }else{
                    //曾被取消点赞，重新点赞，并更新帖子的喜欢数+1，热度+1
                    $isexist->status = 1;
                    $isexist->save();
                    $forum = new \app\model\Forum();
                    //去找到这条评论隶属的帖子id
                    $current_fid = $fid;
                    while (1){
                        $comment = new Comment();
                        $comment = $comment->find($current_fid);
                        $type = $comment->type;
                        if(intval($type) != 2){
                            break;
                        }else{
                            $current_fid = $comment->fid;
                        }
                    }
                    $forum = $forum->find($current_fid);
                    $likenum = $forum->likenum;
                    $hotnum = $forum->hotnum;
                    $forum->likenum = $likenum+1;
                    $forum->hotnum = $hotnum+1;
                    $forum->save();
                    $this->success("曾被取消点赞该评论，现重新点赞成功！",[
                        'watchnum' => $forum->watchnum,
                        'hotnum' => $forum->hotnum,
                        'likenum' => $forum->likenum,  //更新最新点赞数
                        'commentnum' => $forum->commentnum,
                    ],1);
                }
            }else{
                //未存在记录，新增记录，并更新帖子的点赞数+1，热度+1
                $fl->userid = $id;
                $fl->type = 2; //1 点赞帖子 2 点赞评论
                $fl->fid = $fid; //帖子id或评论id
                $fl->status = 1; //1 正常 0 被用户取消喜欢
                $fl->save();
                //如果点赞的是评论，还要更新父级帖子的点赞数和热度数
                $forum = new \app\model\Forum();

                //去找到这条评论隶属的帖子id
                $current_fid = $fid;
                while (1){
                    $comment = new Comment();
                    $comment = $comment->find($current_fid);
                    $type = $comment->type;
                    if(intval($type) != 2){
                        break;
                    }else{
                        $current_fid = $comment->fid;
                    }
                }
                $forum = $forum->find($current_fid);
                $likenum = $forum->likenum;
                $hotnum = $forum->hotnum;
                $forum->likenum = $likenum +1;
                $forum->hotnum = $hotnum +1;
                $forum->save();
                $this->success("点赞该评论成功！",[
                    'watchnum' => $forum->watchnum,
                    'hotnum' => $forum->hotnum,
                    'likenum' => $forum->likenum,  //更新最新点赞数
                    'commentnum' => $forum->commentnum,
                ],1);
            }

        }

    }


    /**
     * 发表新帖子
     * @param number|string $id 用户id
     * @param string $content 文章内容,不能与资源同时为空
     * @param int $sourcetype  1 视频 2 图片集（最多9张）0无资源
     * @param string $sid 资源id，多个以逗号,隔开
     */
    public function createArticle($id,$content="",$sourcetype = 0,$sid=""){
        $forum = new \app\model\Forum();
        $forum->userid = $id;
        switch (intval($sourcetype)){
            case 1:
                $forum->videoid = $sid;
                break;
            case 2:
                $forum->imgsid = $sid;
                break;
            case 0:
            default:

                break;
        }
        $forum->content = $content;
        $forum->type = 1 ;
        $forum->iscomment = 1; //允许评论 默认允许
        $forum->status = 1;
        $forum->save();
        $this->success("发表新帖子成功！",[
            'fid' => $forum->id,
            'createtime' => $forum->createtime
        ],1);
    }


    /**
     * 评论帖子或回复评论
     * @param number|string $id 用户id
     * @param number|string $cid 帖子/评论id
     * @param int $type 1 评论文章  2评论评论
     * @param string $content 评论内容
     * @param string $sid 单张图片的id（若有）
     */
    public function createCommentByCid($id,$cid,$type = 1,$content="",$sid=""){
        $data = [];
        $comment = new \app\model\Comment();
        $comment->userid = $id;
        $comment->fid = $cid;
        $comment->type = intval($type) == 2?2:1;
        $comment->imgsid = $sid;
        $comment->content = $content;
        $comment->status = 1;
        $comment->save();

        //帖子的评论数+1 (无论评论或者子评论，都给帖子评论数+1),帖子热度+1
        $root_id = intval($cid);
        if(intval($type) === 2){
            //找到根帖子ID
            //上一级仍是评论，则继续寻找
            while (1){
                $comment2 = new Comment();
                $comment2 = $comment2->find($root_id);
                $root_id = $comment2->fid;
                if(intval($comment2->type) != 2){
                    break;
                }
            }
        }
        $forum = new \app\model\Forum();
        $forum = $forum->find(intval($root_id));
        if($forum != ""){
            $forum->commentnum = $forum->commentnum + 1;
            $forum->hotnum = $forum->hotnum + 1;
            $forum->save();
        }

        $this->success("评论帖子或回复评论成功！",[
            'cid' => $comment->id,
            'createtime' => $comment->createtime
        ],1);
    }

    /**
     * 用户举报投诉
     * @param number|string $id 用户id
     * @param int $type 1 正常意见反馈 2 帖子id号 3帖子评论id号
     * @param string $fid 当type为2或3必填，举报投诉内容或帖子id号
     * @param string $content 反馈内容
     * @param int|string $phone 联系方式
     */
    public function feedback($id,$type = 1,$fid="",$content="",$phone = ""){
        $data = [];
        $feedback = new  Feedback();
        $feedback->userid = $id;
        $feedback->type = $type;
        $feedback->phone = $phone;
        if($content==""){
            $this->error('请填写投诉反馈内容！',null,401);
        }

        if($type == 2){
            $feedback->content = "用户投诉了ID号为：".$fid."的帖子，投诉原因：".$content."。请予以审查";
        }elseif ($type == 3){
            //找到该帖子和评论
            //找到这条评论的顶级帖子,去找到这条评论隶属的帖子id
            $current_fid = $fid;
            $comment = new Comment();
            $comment = $comment->find($current_fid);
            $comment_content = $comment->content;
            $current_fid = $comment->fid;
            $current_type = $comment->type;
            $parrentid = $current_fid;
            if(intval($current_type) == 2){
                //上一级仍是评论，则继续寻找
                while (1){
                    $comment2 = new Comment();
                    $comment2 = $comment2->find($parrentid);
                    $parrentid = $comment2->fid;
                    if(intval($comment2->type) != 2){
                        break;
                    }
                }
            }
            $feedback->content = "用户投诉了帖子ID号为：".$parrentid."的帖子旗下的评论(评论ID:".$fid.")【".$comment_content."】，投诉原因：".$content."。请予以审查";
        }else{
            $feedback->content = $content;
        }
        $feedback->fid = $fid;
        $feedback->status = 1 ; //1 正在处理 2 已处理  0 删除
        if($id != "" && $phone == "" ){
            //TODO 如果用户先前预留了联系方式，但此处没有留则可自动获取

        }
        $feedback->save();
        $this->success("用户发起举报投诉请求成功！",[
            'feedbackid' => $feedback->id
        ],1);
    }


    /**
     * 查询文章评论列表
     * @param number|string $cid 文章/子评论id
     * @param string $noreadid 不拉取的评论id，多个以逗号,隔开
     * @param int $num 单次拉取的数量，默认10条
     * @param int $type 类型 1 文章 2 子评论
     * @param int $id 用户id
     */
    public function getCommentListByCid($cid,$noreadid = "",$num = 10,$type = 1,$id = "" ){
        $comment = new Comment();
        if($type==1){
            //得到该文章的评论
            $comment = $comment->where('fid',$cid)->where('id','not in',$noreadid)->where('type',1)->where('status',1)
                ->order('createtime','desc')->limit($num)->select();
            //该文章的评论总数、文章的点赞总数在文章表已经记录
            //TODO 找出用户是否对评论点过赞  目前用户暂时未设置对评论点赞的功能，若有需求后续再开发。

            $this->success("查询文章评论列表成功！共找到".count($comment)."条数据。",$comment,1);
        }elseif($type == 2){
            //得到评论的评论回复
            $comment = $comment->where('fid',$cid)->where('id','not in',$noreadid)->where('type',2)->where('status',1)
                ->order('createtime','desc')->limit($num)->select();
            $this->success("查询子评论的回复列表成功！共找到".count($comment)."条数据。",$comment,1);
        }else{
            $this->error("请选择要查询的评论类型（1 文章 2 子评论）！",null,401);
        }
    }


    /**
     * 获取用户已发布的所有帖子列表
     * @param $id
     * @param int $type 1 用户文章 2 用户发布过评论的帖子 3用户点赞过的帖子
     * @param string $noreadid 不拉取的条目id，多个以逗号,隔开
     * @param int $num 单次拉取条数，默认10条
     */
    public function getMyArticleList($id,$type = 1,$noreadid="",$num=10){
        $data = [];
        $forum = new  \app\model\Forum();
        switch (intval($type)){
            case 1:
            default:
                $data = $forum->where('status',1)->where('userid',$id)
                    ->where('id','not in',$noreadid)
                    ->order('createtime','desc')
                    ->limit($num)
                    ->select();
                $this->success("请求获取用户已发布的所有帖子列表成功！共计".count($data)."条数据",$data,1);
                break;
            case 2:
                //找出评论过的帖子id列表
                $commont = new Comment();
                $forum_ids = $commont->where('status',1)->where('userid',$id)->where('type',1)->column('fid');
                $data = $forum->where('status',1)->where('id','in',$forum_ids)
                    ->where('id','not in',$noreadid)
                    ->order('createtime','desc')
                    ->limit($num)
                    ->select();
                //找出我的评论数据
                $forum_data= $commont->where('status',1)->where('userid',$id)->where('type',1)->select();
                $data['comment'] = $forum_data;
                $this->success("请求用户发布过评论的帖子列表成功！共计".count($data)."条数据",$data,1);
                break;
            case 3:
                //找出点赞过的帖子id列表
                $like = new Forumlike();
                $like_ids = $like->where('status',1)->where('userid',$id)->where('type',1)->column('fid');
                $data = $forum->where('status',1)->where('id','in',$like_ids)
                    ->where('id','not in',$noreadid)
                    ->order('createtime','desc')
                    ->limit($num)
                    ->select();
                $this->success("用户点赞过的帖子成功！共计".count($data)."条数据",$data,1);
                break;
        }


    }

    /**
     * 删除用户已发布的某帖子或评论
     * @param int $id
     * @param int $cid
     * @param int $type 1 文章 2 评论
     */
    public function deleteMyArticle($id,$cid,$type = 1){
        $data = [];
        if(intval($type) == 1){
            //删除文章
            $forum = new  \app\model\Forum();
            $forum = $forum->where('userid',$id)->where('status',1)->find($cid);

            if (empty($forum)){
                $this->error("未找到该帖子，无法执行删除，请检查后重试！",null,401);
            }

            $forum->status = 0; //1 正常显示  0 删除
            $res = $forum->save();
            $this->success("删除帖子成功！",null,1);

        }elseif (intval($type) == 2){
            //删除评论
            $comment = new Comment();
            $comment = $comment->where('userid',$id)->where('status',1)->find($id);

            if (empty($comment)){
                $this->error("未找到该帖子评论，无法执行删除，请检查后重试！",null,402);
            }

            //帖子热度-1
            //找出根文章
            $root_id = "";
            //找到根帖子ID
            //上一级仍是评论，则继续寻找
            while (1){
                $comment2 = new Comment();
                $comment2 = $comment2->find($root_id);
                $root_id = $comment2->fid;
                if(intval($comment2->type) != 2){
                    break;
                }
            }
            $forum = new \app\model\Forum();
            $forum = $forum->find(intval($root_id));
            if($forum != ""){
                $forum->commentnum = $forum->commentnum - 1;
                $forum->hotnum = $forum->hotnum - 1;
                $forum->save();
            }

            $comment->status = 0;
            $res = $comment->save();
            $this->success("删除帖子的评论成功！",null,1);

        }else{
            $this->error("请检查并填写要执行的类型type字段（仅限 1 文章 2 评论）后重试！",null,403);
        }
    }


    /**
     * 获得管理员设的禁用词列表（信息发布前阻隔）
     * @return string[]
     */
    public function getBanKeywordList(){
       // $words = ['习近平','共产党','法轮功','胡锦涛','毛泽东','傻逼','傻叉','傻B','打炮'];

        $setting = new Setting();
        $words =  $setting->where('field','forbiddenwords')->where('status',1)->value('value');
        $words = explode(',',$words);
        $this->success('获取禁用词列表成功！共'.count($words).'条数据',$words,1);
    }

}
