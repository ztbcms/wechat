<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：代币账户。 */
trait CurrencyTrait
{
    /**
     * 查询代币余额。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_user_balance.html
     * @param string $openid 用户 OpenID
     * @param string $userIp 用户 IP
     * @param string $sessionKey 对应用户的 session_key，仅参与签名
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryUserBalance(string $openid, string $userIp, string $sessionKey): array
    {
        $this->required($openid, $userIp);
        if (!filter_var($userIp, FILTER_VALIDATE_IP)) {
            throw new InvalidArgumentException('用户 IP 格式错误');
        }
        return $this->post('query_user_balance', [
            'openid' => $openid,
            'user_ip' => $userIp,
        ], $sessionKey);
    }

    /**
     * 代币赠送。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_present_currency.html
     * @param string $openid 用户 OpenID
     * @param string $orderId 商户单号
     * @param int $amount 代币数量
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function presentCurrency(string $openid, string $orderId, int $amount): array
    {
        $this->required($openid, $orderId);
        if ($amount <= 0) {
            throw new InvalidArgumentException('代币数量必须大于零');
        }
        return $this->post('present_currency', [
            'openid' => $openid,
            'order_id' => $orderId,
            'amount' => $amount,
        ]);
    }

    /**
     * 扣减代币。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_currency_pay.html
     * @param string $openid 用户 OpenID
     * @param string $userIp 用户 IP
     * @param int $amount 代币数量
     * @param string $orderId 商户单号
     * @param string $sessionKey 对应用户的 session_key，仅参与签名
     * @param string|null $payitem 商品明细（JSON 数组字符串）
     * @param string|null $remark 备注
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function currencyPay(
        string $openid,
        string $userIp,
        int $amount,
        string $orderId,
        string $sessionKey,
        ?string $payitem = null,
        ?string $remark = null
    ): array {
        $this->required($openid, $userIp, $orderId);
        if (!filter_var($userIp, FILTER_VALIDATE_IP)) {
            throw new InvalidArgumentException('用户 IP 格式错误');
        }
        if ($amount <= 0) {
            throw new InvalidArgumentException('代币数量必须大于零');
        }
        return $this->post('currency_pay', [
            'openid' => $openid,
            'user_ip' => $userIp,
            'amount' => $amount,
            'order_id' => $orderId,
            'payitem' => $payitem,
            'remark' => $remark,
        ], $sessionKey);
    }

    /**
     * 代币支付退款。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_cancel_currency_pay.html
     * @param string $openid 用户 OpenID
     * @param string $userIp 用户 IP
     * @param string $payOrderId 原代币支付单号
     * @param string $orderId 代币退款单号
     * @param int $amount 代币数量
     * @param string $sessionKey 对应用户的 session_key，仅参与签名
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function cancelCurrencyPay(
        string $openid,
        string $userIp,
        string $payOrderId,
        string $orderId,
        int $amount,
        string $sessionKey
    ): array {
        $this->required($openid, $userIp, $payOrderId, $orderId);
        if (!filter_var($userIp, FILTER_VALIDATE_IP)) {
            throw new InvalidArgumentException('用户 IP 格式错误');
        }
        if ($amount <= 0) {
            throw new InvalidArgumentException('代币数量必须大于零');
        }
        return $this->post('cancel_currency_pay', [
            'openid' => $openid,
            'user_ip' => $userIp,
            'pay_order_id' => $payOrderId,
            'order_id' => $orderId,
            'amount' => $amount,
        ], $sessionKey);
    }
}
