<?php
declare (strict_types = 1);

namespace app\middleware;

class CheckWebToken
{
    public function handle($request, \Closure $next)
    {


        // ========== 从请求头获取前端传的参数 ==========
        //$request_uid = $request->header('request_uid');
        //$request_token = $request->header('request_token');

        $headers = getallheaders();
        $request_uid = $headers['Request-Uid'] ?? '';
        $request_token = $headers['Request-Token'] ?? '';
        $request_time = $headers['Request-Time'] ?? '';

        // ========== 1. 判断参数是否存在 ==========
        if (empty($request_uid) || empty($request_token)) {
            return json([
                'code' => 401001,
                'msg' => '非法请求：缺少请求头参数,请重新登录',
                'data' => $headers
            ]);
        }

        // ========== 2. 后端自己生成 token ==========
        $server_token = md5(md5(trim($request_uid) . 'admin'));


        $server_token_new = md5(trim($request_uid) . 'zxjc');
        $server_token_new = mb_substr($server_token_new, 0, 20);

        // ========== 3. 对比前端token 和 后端生成是否一致 ==========
        if ( $request_token !== $server_token  && $request_token !== $server_token_new) {
            return json([
                'code' => 401002,
                'msg' => '非法请求：验证失败,请重新登录'
            ]);
        }






        // ========== 验证通过，继续执行 ==========
        return $next($request);
    }
}
