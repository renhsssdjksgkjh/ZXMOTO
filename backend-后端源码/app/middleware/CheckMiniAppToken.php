<?php
declare (strict_types = 1);

namespace app\middleware;

use app\model\User;

class CheckMiniAppToken
{
    public function handle($request, \Closure $next)
    {
        // ========== 从请求头获取前端传的参数 ==========
         $headers = getallheaders();
        $request_uid = $headers['Request-Uid'] ?? '';
        $request_token = $headers['Request-Token'] ?? '';
        $request_time = $headers['Request-Time'] ?? '';

        $request_openid = $headers['Request-Openid'] ?? '';

        // ========== 1. 判断参数是否存在 ==========
        if (empty($request_uid) || empty($request_token)) {
            return json([
                'code' => 401,
                'msg' => '非法请求：缺少请求头参数,请退出重进最新版小程序体验使用！'
            ]);
        }

        if (empty($request_openid) ) {
            return json([
                'code' => 401,
                'msg' => '非法请求：缺少请求头用户参数,请退出重进最新版小程序体验使用！'
            ]);
        }else{
            //存在该参数 进行校验
            $user = new  User();
            $user = $user->where('id',intval($request_uid))->where('openid',$request_openid)->where('status',1)->find();
            if(empty($user)){
                return json([
                    'code' => 401,
                    'msg' => '非法请求：用户参数校验失败,请退出重进最新版小程序体验使用！'
                ]);
            }
        }



        // ========== 2. 后端自己生成 token ==========
        $server_token = md5(trim($request_uid) . 'zx');

        $server_token_new = md5(trim($request_uid) . 'zxmini');
        $server_token_new = mb_substr($server_token_new, 0, 20);

        // ========== 3. 对比前端token 和 后端生成是否一致 ==========
        if ($request_token !== $server_token && $request_token !== $server_token_new ) {
            return json([
                'code' => 401,
                'msg' => '非法请求：验证失败！'
            ]);
        }




        // ========== 验证通过，继续执行 ==========
        return $next($request);
    }
}
