<?php
namespace app\listener;

class DbQueryListener
{
    public function handle($event)
    {
        \think\facade\Log::info('DbQuery事件被触发');
        // 获取当前请求对象
        $request = app('request');

        // 初始化数据库日志数组（如果不存在）
        if (!isset($request->dbLogs)) {
            $request->dbLogs = [];
        }

        // 记录SQL查询
        $sql = $event->sql;
        $bindings = $event->bindings;
        $time = $event->time;

        // 替换绑定参数到SQL中
        foreach ($bindings as $binding) {
            $value = is_numeric($binding) ? $binding : "'" . $binding . "'";
            $sql = preg_replace('/\?/', $value, $sql, 1);
        }

        $request->dbLogs[] = [
            'sql' => $sql,
            'time' => $time,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        // 添加调试信息
        \think\facade\Log::info('监听到数据库查询: ' . $sql);
    }
}