<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

class DeliveryRule
{
    /**
     * 根据商品ID和锁车排序号计算预计发货日期
     * 优先查数据库配置规则，无规则则走硬编码兜底
     * @param string $productName 商品名称
     * @param int $lockSort 锁车排序号
     * @param int $goodsId 商品ID
     * @return string 预计发货日期，如 "2026-04-30"
     */
    public static function getExpectedDeliveryDate(string $productName, int $lockSort, int $goodsId = 0): string
    {
        // 优先查数据库规则
        if ($goodsId > 0) {
            $rule = Db::name('delivery_rule')
                ->where('goods_id', $goodsId)
                ->where('min_sort', '<=', $lockSort)
                ->where(function($query) use ($lockSort) {
                    $query->where('max_sort', '>=', $lockSort)
                          ->whereOr('max_sort', 0);
                })
                ->order('sort_order', 'asc')
                ->find();

            if ($rule) {
                return $rule['delivery_date'];
            }

            // 如果该产品有配置规则但没有匹配到（说明锁车排序超出所有区间），返回空
            $hasRules = Db::name('delivery_rule')->where('goods_id', $goodsId)->count();
            if ($hasRules > 0) {
                return '';
            }
        }

        // 无数据库规则 → 走原有硬编码逻辑作为兜底
        // 820车型规则
        if (strpos($productName, '820') !== false) {
            if ($lockSort <= 1200) {
                return '2026-04-30';
            } else {
                return '2026-05-30';
            }
        }

        // 500RR车型规则（5个阶梯）
        if (strpos($productName, '500RR') !== false) {
            if ($lockSort <= 1000) {
                return '2026-03-28';
            } elseif ($lockSort <= 2000) {
                return '2026-04-09';
            } elseif ($lockSort <= 3000) {
                return '2026-04-17';
            } elseif ($lockSort <= 4000) {
                return '2026-04-24';
            } elseif ($lockSort <= 4500) {
                return '2026-04-30';
            }elseif ($lockSort <= 8500) {
                return '2026-05-31';
            }elseif ($lockSort <= 12000) {
                return '2026-06-30';
            }elseif ($lockSort <= 16500) {
                return '2026-07-31';
            }elseif ($lockSort <= 20000) {
                return '2026-08-31';
            }else{
                return '2026-09-30';
            }
        }

        // 其他车型暂无规则，返回空
        return '';
    }

    /**
     * 判断商品是否为820车型
     * @param string $productName
     * @return bool
     */
    public static function is820(string $productName): bool
    {
        return strpos($productName, '820') !== false;
    }

    /**
     * 判断商品是否为500RR车型
     * @param string $productName
     * @return bool
     */
    public static function is500RR(string $productName): bool
    {
        return strpos($productName, '500RR') !== false;
    }

    /**
     * 获取下单确认弹窗类型
     * @param string $productName 商品名称
     * @return string "820" 或 "normal"
     */
    public static function getPopupType(string $productName): string
    {
        return self::is820($productName) ? '820' : 'normal';
    }

    /**
     * 获取下单确认弹窗文案
     * @param string $popupType
     * @return string
     */
    public static function getPopupContent(string $popupType): string
    {
        if ($popupType === '820') {
            return "1、填报的身份证号需与提车开票时身份证号一致。\n2、驾龄需满1年或张雪机车500RR或500F车主行驶里程满5000公里以上\n请仔细核对以上信息，交车时将核对是否满足，如不满足导致无法交车定金不退。";
        }
        return "填报的身份证号需与提车开票时身份证号一致。\n请仔细核对身份证信息，交车时将核对是否一致，如不一致导致无法交车定金不退。";
    }
}
