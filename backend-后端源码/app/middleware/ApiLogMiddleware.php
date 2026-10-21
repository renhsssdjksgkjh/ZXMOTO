<?php
namespace app\middleware;

use think\facade\Request;

class ApiLogMiddleware
{
    const MAX_LOG_SIZE = 2 * 1024 * 1024;
    public function handle($request, \Closure $next)
    {
        // 初始化数据库日志数组
        $request->dbLogs = [];

        // 继续执行请求
        $response = $next($request);

        // 记录日志
        $this->recordApiLog($request);

        return $response;
    }

    /**
     * 记录API日志
     */
    protected function recordApiLog($request)
    {
        try {
            // 获取请求信息
            $ip = $request->ip();
            $url = $request->url();
            $method = $request->method();
            $params = $request->param();

            // 过滤敏感信息
            $sensitiveFields = ['password', 'token', 'api_key', 'secret', 'access_token','pwd'];
            foreach ($sensitiveFields as $field) {
                if (isset($params[$field])) {
                    $params[$field] = '******';
                }
            }

            // 组织日志内容
            $logContent = "IP: {$ip} | 接口: {$method} {$url} | 参数: " . json_encode($params, JSON_UNESCAPED_UNICODE);

            // 添加数据库操作日志
            if (!empty($request->dbLogs)) {
                $logContent .= " | 数据库操作: " . json_encode($request->dbLogs, JSON_UNESCAPED_UNICODE);
            }

            // 自定义日志路径：runtime/ApiLog/年月/日.log
            $logPath = app()->getRuntimePath() . 'ApiLog/' . date('Ym') . '/' . date('d') . '.log';
            $logDir = dirname($logPath);

            // 创建目录（如果不存在）
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }

            $this->rotateLogIfNeeded($logPath);

            // 写入日志
            $logMessage = '[' . date('Y-m-d H:i:s') . '] ' . $logContent . PHP_EOL;
            file_put_contents($logPath, $logMessage, FILE_APPEND | LOCK_EX);
        } catch (\Exception $e) {
            // 记录错误但不中断流程
            \think\facade\Log::error('记录API日志出错: ' . $e->getMessage());
        }
    }

    protected function rotateLogIfNeeded($logPath)
    {
        // 如果日志文件不存在，无需轮转
        if (!file_exists($logPath)) {
            return;
        }

        // 获取文件大小
        $fileSize = filesize($logPath);

        // 如果文件大小超过限制，进行轮转
        if ($fileSize >= self::MAX_LOG_SIZE) {
            // 生成带时间戳的新文件名（类似：1758330009-20.log）
            $timestamp = time();
            $newFileName = $timestamp . '-' . date('d') . '.log';
            $newFilePath = dirname($logPath) . '/' . $newFileName;

            // 重命名文件
            rename($logPath, $newFilePath);

            // 记录轮转日志
            \think\facade\Log::info("API日志文件已轮转: {$logPath} -> {$newFilePath}");
        }
    }
}