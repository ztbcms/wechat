<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：会员订阅。 */
trait SubscriptionTrait
{
    /**
     * 查询签约关系。仅正式环境。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_subscribe_contract.html
     * @param string $openid 用户 OpenID
     * @param string $productId 订阅道具 ID
     * @param string $outContractCode 签约协议号
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function querySubscribeContract(string $openid, string $productId, string $outContractCode): array
    {
        $this->required($openid, $productId, $outContractCode);
        return $this->post('query_subscribe_contract', [
            'openid' => $openid,
            'product_id' => $productId,
            'out_contract_code' => $outContractCode,
        ]);
    }

    /**
     * 预通知扣款。仅正式环境。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_send_subscribe_pre_payment.html
     * @param string $openid 用户 OpenID
     * @param int $deductPrice 预通知金额（分），至少 100 分
     * @param string $productId 订阅道具 ID
     * @param string $outContractCode 签约协议号
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function sendSubscribePrePayment(
        string $openid,
        int $deductPrice,
        string $productId,
        string $outContractCode
    ): array {
        $this->required($openid, $productId, $outContractCode);
        if ($deductPrice < 100) {
            throw new InvalidArgumentException('扣款金额过低');
        }
        return $this->post('send_subscribe_pre_payment', [
            'openid' => $openid,
            'deduct_price' => $deductPrice,
            'product_id' => $productId,
            'out_contract_code' => $outContractCode,
        ]);
    }

    /**
     * 发起订阅扣款。仅正式环境。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_submit_subscribe_pay_order.html
     * @param string $openid 用户 OpenID
     * @param string $offerId 应用 Offer ID
     * @param string $productId 订阅道具 ID
     * @param int $deductPrice 扣款金额（分）
     * @param string $orderId 商户单号
     * @param string $attach 透传数据，购买数量固定为 1，币种固定为 CNY
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function submitSubscribePayOrder(
        string $openid,
        string $offerId,
        string $productId,
        int $deductPrice,
        string $orderId,
        string $attach
    ): array {
        $this->required($openid, $offerId, $productId, $orderId);
        if (!preg_match('/^[a-zA-Z0-9_-]{8,32}$/D', $orderId)) {
            throw new InvalidArgumentException('订阅订单号格式错误');
        }
        if ($deductPrice < 1) {
            throw new InvalidArgumentException('扣款金额过低');
        }
        return $this->post('submit_subscribe_pay_order', [
            'openid' => $openid,
            'offer_id' => $offerId,
            'product_id' => $productId,
            'deduct_price' => $deductPrice,
            'order_id' => $orderId,
            'attach' => $attach,
            'buy_quantity' => 1,
            'currency_type' => 'CNY',
        ]);
    }

    /**
     * 商家解约。仅正式环境。不支持第三方代调用。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_cancel_subscribe_contract.html
     * @param string $openid 用户 OpenID
     * @param string $terminationReason 解约原因
     * @param string $productId 订阅道具 ID
     * @param string $outContractCode 签约协议号
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function cancelSubscribeContract(
        string $openid,
        string $terminationReason,
        string $productId,
        string $outContractCode
    ): array {
        $this->required($openid, $terminationReason, $productId, $outContractCode);
        return $this->post('cancel_subscribe_contract', [
            'openid' => $openid,
            'termination_reason' => $terminationReason,
            'product_id' => $productId,
            'out_contract_code' => $outContractCode,
        ]);
    }
}
