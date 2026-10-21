<?php
// 全局中间件定义文件
return [
    // 全局请求缓存
    // \think\middleware\CheckRequestCache::class,
    // 多语言加载
    // \think\middleware\LoadLangPack::class,
    // Session初始化
   // 'session' => \think\middleware\SessionInit::class,
    //'cross' => \think\middleware\AllowCrossDomain::class,

    //'check'=>\app\middleware\Check::class,
    // XSS过滤（最先执行，在业务逻辑前过滤所有输入）
    'xss_filter' => \app\middleware\XssFilter::class,

    'admin_log'  =>\app\middleware\AdminLog::class,

    // 添加API日志中间件
    'api_log' => \app\middleware\ApiLogMiddleware::class,

];
