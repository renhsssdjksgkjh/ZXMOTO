<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

class DeliveryRule extends Model
{
    protected $name = 'delivery_rule';
    protected $autoWriteTimestamp = 'datetime';
}
