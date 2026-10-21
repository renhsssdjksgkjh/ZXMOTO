<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 短信发送记录模型
 * @mixin \think\Model
 */
class SmsLog extends Model
{
    protected $table = 'zxjc_sms_log';
}
