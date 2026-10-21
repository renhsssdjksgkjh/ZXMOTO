<?php
declare (strict_types = 1);

namespace app\middleware;

class AdminLog
{
    public function handle($request, \Closure $next)
    {
        // 继续后续处理
        $response = $next($request);

        // 在响应后记录日志（此时session已设置）
        $this->recordLog($request);

        return $response;
    }

    private function recordLog($request): void
    {
        $path = $request->pathinfo();
        $isAdminRequest = preg_match('/^(admin[\.\/]|admin_)/i', $path);

        // 只处理后台请求
        if ($isAdminRequest) {
            // 获取请求信息
            $logData = [
                'time'       => date('Y-m-d H:i:s'),
                'ip'         => $request->ip(),
                'method'     => $request->method(),
                'url'        => $request->url(),
                'action'     => $request->controller() . '/' . $request->action(),
                'params'     => $this->filterSensitiveParams($request->param()),
                'user_agent' => $request->header('user-agent'),
                'user_id'    => session('admin_id') ?? 'guest'
            ];

            // 写入日志
            $this->writeLog($logData);
        }
    }

    private function filterSensitiveParams(array $params): array
    {
        // 过滤敏感参数，如密码等
        $sensitiveKeys = ['password', 'pwd', 'token', 'secret'];

        foreach ($sensitiveKeys as $key) {
            if (isset($params[$key])) {
                $params[$key] = '***';
            }
        }

        return $params;
    }

    private function writeLog(array $data): void
    {
        $logPath = runtime_path() . 'admin_logs/';

        // 创建目录
        if (!is_dir($logPath)) {
            mkdir($logPath, 0755, true);
        }

        // 按天生成日志文件名
        $logFile = $logPath . 'admin_log_' . date('Ymd') . '.log';

        // 格式化日志内容
        $logContent = "[{$data['time']}] [{$data['ip']}] [用户:{$data['user_id']}]\n";
        $logContent .= "请求: [{$data['method']}] {$data['url']}\n";
        $logContent .= "操作: {$data['action']}\n";
        $logContent .= "参数: " . json_encode($data['params'], JSON_UNESCAPED_UNICODE) . "\n";
        $logContent .= "UA: {$data['user_agent']}\n";
        $logContent .= str_repeat('-', 80) . "\n\n";

        // 写入文件
        file_put_contents($logFile, $logContent, FILE_APPEND | LOCK_EX);
    }
}