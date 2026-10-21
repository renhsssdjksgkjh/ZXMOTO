<?php

namespace app\controller;

use app\BaseController;

class Qrcode
{

    /**
     * 尝试多个API服务
     * @param string $content
     * @param int $size
     * @return string|false
     */
    private function tryMultipleAPIs($content, $size)
    {
        $encodedContent = urlencode($content);

        // API服务列表（按优先级排序）
        $apis = [
            // API 1: qr-server.com
            "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$encodedContent}",

            // API 2: Google Charts
            "https://chart.googleapis.com/chart?cht=qr&chs={$size}x{$size}&chl={$encodedContent}",

            // API 3: quickchart.io
            "https://quickchart.io/qr?text={$encodedContent}&size={$size}",

            // API 4: goqr.me
            "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$encodedContent}&format=png",

            // API 5: qrcode-monkey (备用)
            "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$encodedContent}&ecc=L"
        ];

        foreach ($apis as $apiUrl) {
            if ($this->testAPIAvailability($apiUrl)) {
                \think\facade\Log::info('使用API服务', ['url' => $apiUrl]);
                return $apiUrl;
            }
        }

        return false;
    }

    /**
     * 测试API可用性
     * @param string $url
     * @return bool
     */
    private function testAPIAvailability($url)
    {
        try {
            $context = stream_context_create([
                'http' => [
                    'method' => 'HEAD',
                    'timeout' => 5,
                    'ignore_errors' => true
                ]
            ]);

            $headers = @get_headers($url, 1, $context);

            if ($headers && is_array($headers)) {
                $statusLine = $headers[0];
                return strpos($statusLine, '200') !== false || strpos($statusLine, '302') !== false;
            }

            return false;

        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 直接返回二维码图片
     */
    public function direct($content="",$size=200)
    {


        if (empty($content)) {
            // 返回错误图片
            $this->returnErrorImage();
            return;
        }

        $size = max(50, min(500, intval($size)));

        try {
            $qrUrl = $this->tryMultipleAPIs($content, $size);

            if ($qrUrl) {
                // 获取图片内容并输出
                $imageContent = @file_get_contents($qrUrl);
                if ($imageContent) {
                    header('Content-Type: image/png');
                    header('Content-Length: ' . strlen($imageContent));
                    echo $imageContent;
                    exit;
                }
            }

            // 如果所有API都失败，返回错误图片
            $this->returnErrorImage();

        } catch (\Exception $e) {
            $this->returnErrorImage();
        }
    }

    /**
     * 返回错误图片
     */
    private function returnErrorImage()
    {
        // 创建一个简单的错误提示图片
        $image = imagecreate(200, 200);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        $red = imagecolorallocate($image, 255, 0, 0);

        imagefill($image, 0, 0, $white);
        imagerectangle($image, 0, 0, 199, 199, $black);

        // 添加错误文字
        $text = "QR Code";
        $text2 = "Service";
        $text3 = "Unavailable";

        imagestring($image, 3, 65, 70, $text, $red);
        imagestring($image, 3, 70, 90, $text2, $red);
        imagestring($image, 2, 55, 110, $text3, $red);

        header('Content-Type: image/png');
        imagepng($image);
        imagedestroy($image);
        exit;
    }

    /**
     * 下载并保存二维码
     */
    public function download($content="",$size=200)
    {
//        $content = $this->request->param('content', '');
//        $size = $this->request->param('size', 200);

        if (empty($content)) {
             $this->error('内容不能为空');
        }

        $size = max(50, min(500, intval($size)));

//        try {
            $qrUrl = $this->tryMultipleAPIs($content, $size);

            if (!$qrUrl) {
                 $this->error('二维码服务不可用');
            }

            // 下载图片内容
            $imageContent = @file_get_contents($qrUrl);
            if (!$imageContent) {
                 $this->error('下载二维码失败');
            }

            // 保存到本地
            $filename = 'coupon_qr_' . date('YmdHis') . '_' . uniqid() . '.png';
            $uploadPath = 'public/uploads/qrcode/';

            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            $filepath = $uploadPath . $filename;
            file_put_contents($filepath, $imageContent);

            $localUrl = request()->domain() . '/' . $filepath;

             return $filepath;
    }



}
