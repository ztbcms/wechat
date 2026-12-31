<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：商户管控。 */
trait MerchantTrait
{
    /**
     * 商户被管控原因查询。仅正式环境。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_punishment_reasons.html
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryPunishmentReasons(): array
    {
        return $this->post('query_punishment_reasons');
    }
}
