<?php
declare(strict_types=1);

namespace app\middleware;

use think\Response;

class XssFilter
{
    /**
     * 需要跳过过滤的字段
     * - 富文本内容（需要保留HTML标签）
     * - JSON字符串（转义后json_decode会失败）
     * - token/密码/签名（可能含特殊字符）
     * - URL类字段（&会被转义）
     */
    protected $skipFields = [
        'popup_content',
        'content',
        'treaty_content',
        'token',
        'password',
        'rules',
        'sign',
        'openid',
        'url',
        'link',
        'fileurl',
        'kefuUrl',
        'value',
        'catepriceinfo',
        'parainfo',
        'purchase_notice',
    ];

    /**
     * 处理请求 - 对所有输入参数进行XSS过滤
     *
     * @param \think\Request $request
     * @param \Closure       $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        // 过滤 POST 参数
        $post = $request->post();
        if (!empty($post)) {
            $post = $this->filterArray($post);
            // ThinkPHP 6 通过 withPost 替换 POST 数据
            $request->withPost($post);
        }

        // 过滤 GET 参数
        $get = $request->get();
        if (!empty($get)) {
            $get = $this->filterArray($get);
            $request->withGet($get);
        }

        return $next($request);
    }

    /**
     * 递归过滤数组中的字符串值
     *
     * @param array $data
     * @param string $parentKey
     * @return array
     */
    protected function filterArray(array $data, string $parentKey = ''): array
    {
        foreach ($data as $key => $value) {
            // 跳过指定字段（富文本等需要保留HTML的字段）
            if (in_array($key, $this->skipFields, true)) {
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->filterArray($value, (string)$key);
            } elseif (is_string($value)) {
                $data[$key] = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        return $data;
    }
}
