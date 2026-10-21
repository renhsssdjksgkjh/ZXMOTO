<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------
return [
    // 指令定义
    'commands' => [
        'excel' => 'app\command\Excel',
        'order:cms' => 'app\command\OrderCms',
        'creattime:up' => 'app\command\CreattimeUp',
        // 'status:change'=>  'app\command\StatusChange',
        'order:lock'=>  'app\command\StatusChange',
        'log:clean' => 'app\command\LogClean',
        'refund:pay' => 'app\command\RefundPay',
        'order:autocancel' => 'app\command\OrderAutoCancel',
        'iplimit:clean' => 'app\command\IpLimitClean',
        'export:excel' => 'app\command\ExportExcel'
    ],
];
