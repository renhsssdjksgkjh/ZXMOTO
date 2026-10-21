<?php
return [
    // 认证服务配置
    'auth' => [
        'url' => 'https://c1.yonyoucloud.com/iuap-api-auth/open-auth/selfAppAuth/getAccessToken',// 认证服务的API地址
        'appKey' =>  '3055a055c9c34790bfd4811f1a93861b',
        'appSecret'    =>  'ef5318381b269d077dff291248a79afb184cca9d'
    ],

    // CMS接口配置
    'api' => [
        'url' => 'https://c1.yonyoucloud.com/iuap-api-gateway/yonbip/sd/voucherorder/singleSave', // CMS接口基础URL

    ],

    'dynamicsUrl'=>[
        'url'   =>  'https://apigateway.yonyoucloud.com/open-auth/dataCenter/getGatewayAddress?tenantId=zkiv52ci', //获取动态域名的路径
    ],

    // 日志配置
    'log_channel' => 'cms'                               // 使用的日志通道名称
];