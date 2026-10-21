<?php
namespace app\controller;

use app\BaseController;


use app\model\Indeximg;
use app\model\Setting;
use app\model\Source;
use think\Exception;
use think\File;
use yfhelper\Imgcompress;


class Index extends BaseController
{
    public function index()
    {
        return 'hello!';
    }

    /**
     * 【无需鉴权】获得首页轮播封面图列表
     */
    public function getIndexImgList(){
        $indeximg = new Indeximg();
        $data = $indeximg->where('status','in',[1])->order('sort','desc')->select();
        $this->success('查询首页轮播封面图列表成功！共'.count($data)."条数据。",[
            'data' => $data,
            'count' => count($data)
        ],1);
    }

    /**
     * 【无需鉴权】根据资源ID得到资源URL等信息
     * @param $sid
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getSourceInfoBySid($sid){
        $source = new Source();
        $source = $source->where('status',1)->find(intval($sid));
        if($source == ""){
            $this->error('未获取到资源信息，请检查后重试',null,401);
        }
        $this->success('获取资源信息成功!',$source,1);
    }


    //图片资源的上传方法
    //单张图片上传器:return 'status'=>'1','fileurl' => $baseurl,'width'=>$width,'height'=>$height
   function imageuploader($imagefile,$saveurl="",$maxsize=""){
        $file = $imagefile;
        $suffix =  strtolower(strrchr($file['name'],'.'));
        $type = ['.jpg','.jpeg','.gif','.png'];
        if(!in_array($suffix,$type)){
            return ['status'=>'0','msg'=>"图片类型支持.jpg、.jpeg、.gif、.png"];
        }
        if($maxsize!="" && is_numeric($maxsize) && $file['size']/1024>$maxsize){
            return ['status'=>'-1','msg' =>"图片过大。"];
        }

        $filename = uniqid("img_",false);
        $uploadpath = ($saveurl=="") ? ROOT_PATH."public/uploads/imgs/".date("Y-m-d")."/" : $saveurl;
//        echo $uploadpath;
//        exit();
        if (!file_exists($uploadpath)) {
            mkdir($uploadpath, 0777,true);
        }


        $file_up = $uploadpath.$filename.$suffix;
        $baseurl = explode(ROOT_PATH,$file_up)[1];
        $re = move_uploaded_file($file['tmp_name'],$file_up);
        $source = ROOT_PATH . $baseurl;//原图片路径
        $imgname = substr($source, strrpos($source, '/') + 1);
        $thumb_img = ROOT_PATH . "public/uploads/imgs/" . date("Y-m-d") . '/thumb_' . $imgname;//缩略图存放位置
        $dst_img = ROOT_PATH . "public/uploads/imgs/" . date("Y-m-d") . '/dst_' . $imgname;//缩略图存放位置
        $compress_temp = ROOT_PATH . "public/uploads/imgs/" . date("Y-m-d") . '/compress_temp_' . $imgname;//缩略图存放位置
        $percent = 0.5;  // 压缩比率
        (new Imgcompress($source, $percent))->compressImg($compress_temp);   // 处理图片压缩质量

        $thumbwh = $this->mkThumbnail($source, 120, null, $thumb_img);   // 小图默认宽120px，高据宽自适应。
        $imginfo = $this->mkThumbnail($source, 750, null, $dst_img);   // 中等图， 表存储其宽高；

        if($re){

            list($width, $height) = getimagesize($file_up);
            return [
                'thumbnail' => "public/uploads/imgs/" . date("Y-m-d") . '/thumb_' . $imgname,
                'thumbwidth' => $thumbwh['width'],
                'thumbheight' => $thumbwh['height'],
                'url'=> "public/uploads/imgs/" . date("Y-m-d") . '/dst_' . $imgname,
                'fileurl'=> $baseurl,
                'width'=>$width,
                'height'=>$height,
                'suffix'=> $suffix,
                'size' => $file['size'],
                'type' => 1, //1 图片 2视频 3其他
                'category' => '', //后续接入审核
                'status'=>1, //1 正常 0删除
                // 'compress'=> "public/uploads/imgs/" . date("Y-m-d") . '/compress_temp_' . $imgname 压缩图，实际使用则直接改图片前缀以使用
            ];
        }else{
            return [];
        }
    }






    /**
     * 生成缩略图函数（支持图片格式：gif、jpeg、png和bmp）
     * @author ruxing.li
     * @param  string $src      源图片路径
     * @param  int    $width    缩略图宽度（只指定高度时进行等比缩放）
     * @param  int    $height    缩略图高度（只指定宽度时进行等比缩放）
     * @param  string $filename 保存路径（不指定时直接输出到浏览器）
     */
    function mkThumbnail($src, $width = null, $height = null, $filename = null) {
        if (!isset($width) && !isset($height))
            return false;
        if (isset($width) && $width <= 0)
            return false;
        if (isset($height) && $height <= 0)
            return false;

        $size = getimagesize($src);
        if (!$size)
            return false;

        list($src_w, $src_h, $src_type) = $size;
        $src_mime = $size['mime'];
        switch($src_type) {
            case 1 :
                $img_type = 'gif';
                break;
            case 2 :
                $img_type = 'jpeg';
                break;
            case 3 :
                $img_type = 'png';
                break;
            case 15 :
                $img_type = 'wbmp';
                break;
            default :
                return false;
        }

        if (!isset($width)){
            $width = $src_w * ($height / $src_h);
        }else{
            if($width > $src_w){
                $width = $src_w;
            }
        }
        if (!isset($height)){
            $height = $src_h * ($width / $src_w);
        }else{
            if($height > $src_h){
                $height = $src_h;
            }
        }
        $imagecreatefunc = 'imagecreatefrom' . $img_type;
        $src_img = $imagecreatefunc($src);
        $dest_img = imagecreatetruecolor($width, $height);

        imagesavealpha($dest_img, true); // 启用保存透明度

        //imagecopyresampled($dest_img, $src_img, 0, 0, 0, 0, $width, $height, $src_w, $src_h);



        $white = imagecolorallocatealpha($dest_img, 255, 255, 255,127);
        // 使用imagefill函数填充整个图像
        imagefill($dest_img, 0, 0, $white);

        imagecopyresampled($dest_img, $src_img, 0, 0, 0, 0, $width, $height, $src_w, $src_h);






        $imagefunc = 'image' . $img_type;
        if ($filename) {
            $imagefunc($dest_img, $filename);
        } else {
            header('Idea-Type: ' . $src_mime);
            $imagefunc($dest_img);
        }
        imagedestroy($src_img);
        imagedestroy($dest_img);
        return ['width'=> $width, 'height'=> $height];
    }


    //视频资源的上传方法

    //单个视频上传器 return 'status'=>'1','fileurl' => $baseurl,'coverimgname' => $output_temp,'coverimgurl'=>$output
    function videouploader($videofile,$saveurl="",$maxsize=""){
        $file = $videofile;
        $suffix =  strtolower(strrchr($file['name'],'.'));
        if($maxsize!="" && is_numeric($maxsize) && $file['size']/1024>$maxsize){
            return ['status'=>'-1','msg' =>"视频过大。"];
        }
        $filename = uniqid("video_",false);
        $uploadpath = $saveurl==""?ROOT_PATH."public/uploads/video/".date("Y-m-d")."/":$saveurl;
        if (!file_exists($uploadpath)) {mkdir($uploadpath, 0777,true);}
        $file_up = $uploadpath.$filename.$suffix;
        $baseurl = explode(ROOT_PATH,$file_up)[1];
        $re = move_uploaded_file($file['tmp_name'],$file_up);
        if($re){
            $read_url = ROOT_PATH.$baseurl;
            $video_info = $this->getVideoInfo($read_url);
            $video_len = $video_info['duration'];
            $src_width = $video_info['width'];
            $src_height = $video_info['height'];
            $cut_width = 375;
            $cut_height = intval($cut_width/ $src_width * $src_height);
            //截取封面图
            $output_temp = uniqid("coverimg_",false).".jpg";
            $output =$uploadpath.$output_temp;
            $baseimgurl = explode(ROOT_PATH,$output)[1];
            $winflag = strtoupper(substr(PHP_OS,0,3))==='WIN'?true:false;
            if($winflag){
                //win
                //ffmpeg.exe文件路径
                $ffmpeg = ROOT_PATH.'ffmpeg\bin\ffmpeg.exe';
                //运行命令
                $command = $ffmpeg . " -i " . $file_up . " -y -f image2 -t 0.05 -s ".$cut_width."*".$cut_height." " . $output;
                system($command);
            }else{
                //linux
                //ffmpeg获取视频帧 -i 后面是输出 -y 是质量 -f 是输出格式 -t 时间
                $command ="ffmpeg -i {$file_up} -y -f image2 -t 0.05 -s ".$cut_width."*".$cut_height." {$output}";
                shell_exec($command);
            }
            $dst_heigth = (165/$src_width)*$src_height;
            $dst_heigth = intval($dst_heigth);

            $hours = substr($video_len,0,2);
            $hours = intval($hours);

            $mins = substr($video_len,3,2);
            $mins = intval($mins);
            $secs = substr($video_len, 6,2);
            $secs = intval($secs);

            $secs = substr($video_len, 6,2);
            $secs = intval($secs);

            $vsecs = substr($video_len, 8,3);
            $vsecs = round(floatval($vsecs),2);

            $video_len = $hours*3600+ $mins*60 + $secs + $vsecs;   //只看原视频前半段


            $input_path = ROOT_PATH.$baseurl;
//            $output_path = ROOT_PATH."/public/uploads/video/".date('Y-m-d')."/temp/";
//            if (!file_exists($output_path)) {mkdir($output_path, 0777,true);}
//            $output_path = $output_path.substr($baseurl, -23, 19)."-%03d.jpeg";
////        return $gif_outpath;
///
///
///
            //此处可以不生成gif视频图
//            $output_gif_path = ROOT_PATH."public/uploads/video/".date('Y-m-d')."/".substr($baseurl, -23, 19).".gif";
//            $command ="ffmpeg -ss 0 -t 3 -i {$input_path} -s ".$cut_width."*".$cut_height." -r 4  -f gif {$output_gif_path}";
//            shell_exec($command);



//            $output_gif_path = ROOT_PATH."public/uploads/video/".date('Y-m-d')."/".substr($baseurl, -23, 19).".gif";
//            $command = "/usr/local/ffmpeg/bin/ffmpeg -f image2 -framerate 5 -i {$output_path} {$output_gif_path}";
//            shell_exec($command);
//            $del_path = ROOT_PATH."public/uploads/video/".date('Y-m-d')."/temp/";
//            $command = "rm -r {$del_path}*";
//            shell_exec($command);
            return[
                'thumbnail'=>$baseimgurl, //封面图
                'thumbwidth'=> $cut_width, //封面图宽
                'thumbheight'=> $cut_height,//封面图高


                'url' => $baseurl, //视频路径
                'width'=>$src_width, //视频宽
                'height'=>$src_height,//视频高

                'fileurl' => $file_up,

                'suffix'=> $suffix,
                'size' => $video_info['size'],

                'type' => 2,
                // 'gifurl'=> explode(ROOT_PATH,$output_gif_path)[1],
                'duration' => $video_len,

                'category' => '',

                'status'=>1,
            ];
        }else{
            return [];
        }
    }


    #获取视频信息
    function getVideoInfo($file) {
        $winflag = strtoupper(substr(PHP_OS,0,3))==='WIN'?true:false;
        if($winflag){
            //ffmpeg.exe文件路径
            define('FFMPEG_PATH', 'F:\server\UPUPW_NP7.2_1910_64\UPUPW_NP7.2_64\vhosts\api\ffmpeg\bin\ffmpeg.exe'.' -i "%s" 2>&1');
        }else{
            define('FFMPEG_PATH', 'ffmpeg -i "%s" 2>&1');
        }
        $command = sprintf(FFMPEG_PATH, $file);
        ob_start();
        passthru($command);
        $info = ob_get_contents();
        ob_end_clean();
        $data = array();
        if (preg_match("/Duration: (.*?), start: (.*?), bitrate: (\d*) kb\/s/", $info, $match)) {
            $data['duration'] = $match[1]; //播放时间
            $arr_duration = explode(':', $match[1]);
            $data['seconds'] = (float)$arr_duration[0] * 3600 + (float)$arr_duration[1] * 60 + (float)$arr_duration[2]; //转换播放时间为秒数
            $data['start'] = $match[2]; //开始时间
            $data['bitrate'] = $match[3]; //码率(kb)
        }
        if (preg_match("/Video: (.*?), (.*?), (.*?), (.*?), (.*?)[,\s]/", $info, $match)) {
            $data['vcodec'] = $match[1]; //视频编码格式
            $data['vformat'] = $match[2]; //视频格式
            $data['resolution'] = $match[3]; //视频分辨率
            $arr_resolution = explode('x', $match[3]);
            if(is_numeric($arr_resolution[0]) && !is_numeric($arr_resolution[1])){
                $index = explode(' ', $arr_resolution[1]);
                $arr_resolution[1] = $index[0];
            }else if(!is_numeric(substr($data['resolution'],0,1)) && !is_numeric(substr($data['resolution'],-1,1))){
                $arr_resolution = explode('x', $match[4]);
                if(is_numeric($arr_resolution[0]) && !is_numeric($arr_resolution[1])) {
                    $index = explode(' ', $arr_resolution[1]);
                    $arr_resolution[1] = $index[0];
                }
            }
            $data['width'] = $arr_resolution[0];
            $data['height'] = $arr_resolution[1];
        }
        if (preg_match("/Audio: (\w*), (\d*) Hz/", $info, $match)) {
            $data['acodec'] = $match[1]; //音频编码
            $data['asamplerate'] = $match[2]; //音频采样频率
        }
        if (isset($data['seconds']) && isset($data['start'])) {
            $data['play_time'] = $data['seconds'] + $data['start']; //实际播放时间
        }

        $data['size'] = filesize($file); //文件大小
        return $data;
    }


    /**
     * 检测是否为可用的图片
     * @param $fileInfo
     * @return bool
     */
    function checkImage($fileInfo)
    {
        //验证是否为图片文件
        if (in_array($fileInfo['type'], ['image/gif', 'image/jpg', 'image/jpeg', 'image/bmp', 'image/png', 'image/webp']) ||
            in_array($fileInfo['suffix'], ['gif', 'jpg', 'jpeg', 'bmp', 'png', 'webp'])) {
            $imgInfo = getimagesize($fileInfo['tmp_name']);
            if (!$imgInfo || !isset($imgInfo[0]) || !isset($imgInfo[1])) {
                return false;
            }
            return true;
        } else {
            return false;
        }
    }

    /**
     * 检测是否为合法文件
     * @param $fileInfo
     * @return bool
     */
    function checkFile($fileInfo)
    {
        //禁止上传PHP和HTML文件
        if (in_array($fileInfo['type'], ['text/x-php', 'text/html']) ||
            in_array($fileInfo['suffix'], ['php', 'html', 'htm', 'phar', 'phtml']) ||
            preg_match("/^php(.*)/i", $fileInfo['suffix'])) {
            return  false;
        }else{
            return true;
        }
    }

    ##获取文件大小格式化返回
    function getsize($size, $format = 'kb') {
        $p = 0;
        if ($format == 'kb') {
            $p = 1;
        } elseif ($format == 'mb') {
            $p = 2;
        } elseif ($format == 'gb') {
            $p = 3;
        }
        $size /= pow(1024, $p);
        return number_format($size, 3);
    }


    /**
     * 用户或管理员上传视频或图片
     */
    public function uploadSource(){
        $id = $this->request->post('id',"");
        $type = $this->request->post('type',1); //1 图片 2 视频
        $source = $_FILES['source'];
        $adminid = $this->request->post('adminid',""); //管理员id
        if($adminid != "" && $id !=""){
            $this->error('用户id和管理员id参数值不可同时填写。请检查后重试',null,401);
        }
        if($type == 1){
            //上传图片，检查是否是图片
            $isimg = $this->checkImage($source);
            if($isimg){
                $result = $this->imageuploader($source);
                if(!empty($result)){
                    $result['userid'] = $id;
                    $result['adminid'] = $adminid;
                    $source_model = new Source();
                    $res = $source_model->insertGetId($result);
                    $this->success("上传成功",[
                        'sid' => $res,
                        'url' => isset($result['url'])?$result['url']:""
                    ]);
                }
            }
            $this->error("上传出错，请检查图片文件是否合法。",null,402);

        }elseif($type == 2  ){
            $result = [];
            //上传视频
            try {
                $result =  $this->videouploader($source);
            }catch (\Exception $exception){
                $msg = $exception->getMessage();
                $this->error("上传出错，请检查视频文件是否合法（error：".$msg.")。",null,403);
                //本地win测试环境由于没有ffmpeg可能报错，此处忽略，在centos服务器上运行成功即可。
            }
            if(!empty($result)){
                $source_model = new Source();
                $result['userid'] = $id;
                $result['adminid'] = $adminid;
                $res = $source_model->insertGetId($result);
                $this->success("上传成功",[
                    'sid' => $res,
                    'url' => isset($result['url'])?$result['url']:""
                ]);
            }else{
                $this->error("上传失败！仅支持上传图片或视频文件。",null,405);
            }
            //{"status":1,"fileurl":"public\/uploads\/video\/2024-12-27\/video_676e569fa7abb.mp4","width":"640","height":"480","coverimgname":"coverimg_676e569fb760e.jpg","coverimgurl":"public\/uploads\/video\/2024-12-27\/coverimg_676e569fb760e.jpg","coverwidth":375,"coverheight":281,"gifurl":"public\/uploads\/video\/2024-12-27\/video_676e569fa7abb.gif","duration":5.8,"suffix":".mp4"}
        }else{
            $this->error("上传失败！仅支持上传图片或视频文件。",null,406);
        }
    }

    /**
     * 获取政策规则内容
     * @param int $type 1 隐私政策 2 用户协议 3 积分规则 4 提车说明
     */
    public function getTreatyContent($type = 1){

        $setting = new Setting();
        $filed = "privacytreaty" ;
        switch ($type){
            case 1:
                $filed = "privacytreaty"  ;
                break;
            case 2:
                $filed = "usertreaty" ;
                break;
            case 3:
                $filed = "scorerule";
                break;
            case 4:
                $filed = "carrule";
                break;
            case 5:
                $filed = "tel";
                break;
            case 10:
                $filed = "indexbottombox";
                break;
        }

        $res = $setting->field('value')->where("field",$filed)->where('status',1)->find();
        if($res != "" &&  isset($res['value'])){
            $this->success("请求成功！",$res['value'],1);
        }else{
            $this->error("请求失败！");
        }

    }

    /**
     * 获取政策规则内容
     * @param int $fieldid
     */
    public function getSysContentByFieldid($fieldid = 1){

        $setting = new Setting();
        $res = $setting->field('value')->find(intval($fieldid));
        if($res != "" &&  isset($res['value'])){
            $this->success("请求成功！",$res['value'],1);
        }else{
            $this->error("请求失败！",null,401);
        }

    }

    /**
     * 根据field名获取系统配置值
     * @param string $field 字段名
     */
    public function getSysContentByField($field = ''){
        if(empty($field)){
            $this->error("参数错误",null,400);
        }
        $setting = new Setting();
        $res = $setting->field('value')->where('field', $field)->where('status', 1)->find();
        if($res != "" && isset($res['value'])){
            $this->success("请求成功！",$res['value'],1);
        }else{
            $this->error("请求失败！",null,401);
        }
    }


    /**
     * 获取官方电话号
     * @param int $type
     */
    public function getSysInfo($type = 1){
        $setting = new Setting();
        $res = $setting->field('value')->where("field","tel")->find();
        isset($res['value'])?$this->success("请求成功！",$res['value'],1):$this->error("请求失败！");
    }
}
