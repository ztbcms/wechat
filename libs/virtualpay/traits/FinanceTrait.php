<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：商户与提现。 */
trait FinanceTrait
{
    /**
     * 查询商家账户可提现余额。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_biz_balance.html
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryBizBalance(): array
    {
        return $this->post('query_biz_balance');
    }

    /**
     * 创建提现单。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_create_withdraw_order.html
     * @param string $withdrawNo 提现单号（8–32 位）
     * @param string|null $withdrawAmount 提现金额（元），显式传 null 表示全部提现
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function createWithdrawOrder(string $withdrawNo, ?string $withdrawAmount): array
    {
        $this->required($withdrawNo);
        if ($withdrawAmount !== null
            && (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $withdrawAmount) || (float) $withdrawAmount <= 0)) {
            throw new InvalidArgumentException('提现金额应为正数，最多两位小数');
        }
        if (!preg_match('/^[a-zA-Z0-9_-]{8,32}$/D', $withdrawNo)) {
            throw new InvalidArgumentException('提现单号格式错误');
        }
        return $this->post('create_withdraw_order', [
            'withdraw_no' => $withdrawNo,
            'withdraw_amount' => $withdrawAmount,
        ]);
    }

    /**
     * 查询提现单。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_withdraw_order.html
     * @param string $withdrawNo 提现单号（8–32 位）
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryWithdrawOrder(string $withdrawNo): array
    {
        $this->required($withdrawNo);
        if (!preg_match('/^[a-zA-Z0-9_-]{8,32}$/D', $withdrawNo)) {
            throw new InvalidArgumentException('提现单号格式错误');
        }
        return $this->post('query_withdraw_order', [
            'withdraw_no' => $withdrawNo,
        ]);
    }
}
