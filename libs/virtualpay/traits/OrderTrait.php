<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：订单与发货。 */
trait OrderTrait
{
    /**
     * 只传一种订单标识，另一种传 null。
     * @param string|null $orderId 商户单号
     * @param string|null $wxOrderId 微信单号
     * @return void
     * @throws InvalidArgumentException
     */
    private function checkOrderId(?string $orderId, ?string $wxOrderId): void
    {
        if (($orderId === null) === ($wxOrderId === null) || trim($orderId ?? $wxOrderId ?? '') === '') {
            throw new InvalidArgumentException('商户单号与微信单号请填写其中一个');
        }
    }

    /**
     * 查询创建的订单。商户单号与微信单号二选一。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_order.html
     * @param string $openid 用户 OpenID
     * @param string|null $orderId 商户单号
     * @param string|null $wxOrderId 微信单号
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryOrder(string $openid, ?string $orderId = null, ?string $wxOrderId = null): array
    {
        $this->required($openid);
        $this->checkOrderId($orderId, $wxOrderId);
        return $this->post('query_order', [
            'openid' => $openid,
            'order_id' => $orderId,
            'wx_order_id' => $wxOrderId,
        ]);
    }

    /**
     * 查询苹果订单对应单号。仅正式环境。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_order_id_by_ios_order.html
     * @param string $iosOrderId 苹果订单号
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryOrderIdByIosOrder(string $iosOrderId): array
    {
        $this->required($iosOrderId);
        return $this->post('query_order_id_by_ios_order', [
            'ios_order_id' => $iosOrderId,
        ]);
    }

    /**
     * 通知已发货完成。商户单号与微信单号二选一。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_notify_provide_goods.html
     * @param string|null $orderId 商户单号
     * @param string|null $wxOrderId 微信单号
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function notifyProvideGoods(?string $orderId = null, ?string $wxOrderId = null): array
    {
        $this->checkOrderId($orderId, $wxOrderId);
        return $this->post('notify_provide_goods', [
            'order_id' => $orderId,
            'wx_order_id' => $wxOrderId,
        ]);
    }

    /**
     * 启动订单退款任务。商户单号与微信单号二选一。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_refund_order.html
     * @param string $openid 用户 OpenID
     * @param string $refundOrderId 退款单号（8–32 位）
     * @param int $leftFee 当前剩余可退金额（分）
     * @param int $refundFee 本次退款金额（分）
     * @param string $refundReason 退款原因（0 无描述 / 1 产品 / 2 售后 / 3 意愿 / 4 价格 / 5 其他）
     * @param string $reqFrom 退款来源，1 客服、2 用户、3 其他
     * @param string $bizMeta 商家附加信息，允许空字符串
     * @param string|null $orderId 商户单号
     * @param string|null $wxOrderId 微信单号
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function refundOrder(
        string $openid,
        string $refundOrderId,
        int $leftFee,
        int $refundFee,
        string $refundReason,
        string $reqFrom,
        string $bizMeta,
        ?string $orderId = null,
        ?string $wxOrderId = null
    ): array {
        $this->required($openid, $refundOrderId, $refundReason, $reqFrom);
        $this->checkOrderId($orderId, $wxOrderId);
        if ($refundFee <= 0 || $refundFee > $leftFee || !preg_match('/^[a-zA-Z0-9_-]{8,32}$/D', $refundOrderId)) {
            throw new InvalidArgumentException('请检查退款单号和退款金额');
        }
        if (!in_array($refundReason, ['0', '1', '2', '3', '4', '5'], true)
            || !in_array($reqFrom, ['1', '2', '3'], true)) {
            throw new InvalidArgumentException('请检查退款原因和来源');
        }
        return $this->post('refund_order', [
            'openid' => $openid,
            'refund_order_id' => $refundOrderId,
            'left_fee' => $leftFee,
            'refund_fee' => $refundFee,
            'refund_reason' => $refundReason,
            'req_from' => $reqFrom,
            'biz_meta' => $bizMeta,
            'order_id' => $orderId,
            'wx_order_id' => $wxOrderId,
        ]);
    }
}
