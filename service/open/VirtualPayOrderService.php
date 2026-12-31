<?php

namespace app\wechat\service\open;

use InvalidArgumentException;
use RuntimeException;

/** 仅实时查询微信现金单，不存储订单或退款记录。 */
class VirtualPayOrderService
{
    /** @var VirtualPayClient 当前授权小程序客户端 */
    private $client;

    /**
     * @param VirtualPayClient $client
     */
    public function __construct(VirtualPayClient $client)
    {
        $this->client = $client;
    }

    /**
     * 提取唯一订单标识，避免将其他表单字段发往微信。
     * @param array $input
     * @return array
     * @throws InvalidArgumentException
     */
    private function identity(array $input): array
    {
        $data = [];
        foreach (['openid', 'order_id', 'wx_order_id'] as $field) {
            $value = $input[$field] ?? '';
            if (!is_string($value)) {
                throw new InvalidArgumentException('用户或单号格式错误');
            }
            if (trim($value) !== '') {
                $data[$field] = trim($value);
            }
        }
        if (!isset($data['openid']) || count($data) !== 2) {
            throw new InvalidArgumentException('请填写 OpenID 和一种订单号');
        }
        return $data;
    }

    /**
     * 只输出页面需要的字段，退款单和支付单分别解释状态。
     * @param array $input
     * @return array
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function queryOrder(array $input): array
    {
        $key = $this->identity($input);
        $response = $this->client->queryOrder($key);
        $raw = $response['order'] ?? null;
        if ((int) $response['errcode'] !== 0 || !is_array($raw)) {
            throw new InvalidArgumentException('查单失败，请核对环境、OpenID 和单号，微信错误码 ' . (int) $response['errcode']);
        }
        $order = array_intersect_key($raw, array_flip([
            'order_id', 'wx_order_id', 'order_type', 'status', 'order_fee', 'paid_fee',
            'left_fee', 'refund_fee', 'create_time', 'paid_time', 'env_type',
            'provide_time', 'sett_time', 'sett_state', 'wxpay_order_id', 'channel_order_id',
        ]));
        $field = isset($key['order_id']) ? 'order_id' : 'wx_order_id';
        if (($order[$field] ?? null) !== $key[$field]) {
            throw new InvalidArgumentException('微信返回的单号与查询条件不符');
        }
        $type = $order['order_type'] ?? null;
        $order['is_refund'] = in_array($type, [1, 8], true);
        $order['blocked'] = $this->refundBlock($order);
        $order['fee_warning'] = !$order['blocked'] && time() - $order['paid_time'] > 180 * 86400;
        return $order;
    }

    /**
     * 仅允许已支付的普通现金单退款。
     * @param array $order
     * @return string
     */
    private function refundBlock(array $order): string
    {
        if (($order['order_type'] ?? null) === 7) {
            return 'Apple 支付请由用户在 App Store 申请退款';
        }
        if (($order['order_type'] ?? null) !== 0 || !in_array($order['status'] ?? null, [2, 3, 4], true)) {
            return '当前订单类型或状态不可退款';
        }
        $paid = $order['paid_time'] ?? null;
        if (!is_int($paid) || $paid <= 0 || $paid > time()) {
            return '无法核实支付时间';
        }
        if (time() - $paid > 365 * 86400) {
            return '支付已超过 365 天';
        }
        return is_int($order['left_fee'] ?? null) && $order['left_fee'] > 0 ? '' : '无可退金额';
    }

    /**
     * 重查余额，微信受理和用户到账分别处理。提交不明时仅复查。
     * @param array $input
     * @return array
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function refundOrder(array $input): array
    {
        $amount = $input['amount'] ?? '';
        $id = $input['refund_order_id'] ?? '';
        $reason = $input['refund_reason'] ?? '';
        if (!is_string($amount) || !preg_match('/^([0-9]{1,15})(?:\.([0-9]{1,2}))?$/D', $amount, $parts)) {
            throw new InvalidArgumentException('退款金额最多两位小数');
        }
        $fen = (int) ($parts[1] . str_pad($parts[2] ?? '', 2, '0'));
        if ($fen < 1 || !is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{8,32}$/D', $id)
            || !in_array($reason, ['0', '1', '2', '3', '4', '5'], true)) {
            throw new InvalidArgumentException('请检查退款金额、退款单号和原因');
        }
        $order = $this->queryOrder($input);
        if ($order['blocked'] !== '') {
            throw new InvalidArgumentException($order['blocked']);
        }
        if ((string) $order['left_fee'] !== ($input['left_fee'] ?? null)) {
            return ['state' => 'changed', 'order' => $order];
        }
        if ($fen > $order['left_fee']) {
            throw new InvalidArgumentException('金额超过可退上限');
        }
        $result = ['refund_order_id' => $id, 'refund_fee' => $fen];
        try {
            $response = $this->client->refundOrder($this->identity($input) + $result + [
                'left_fee' => $order['left_fee'],
                'refund_reason' => $reason,
                'req_from' => '1',
                'biz_meta' => '',
            ]);
        } catch (RuntimeException $e) {
            return $result + ['state' => 'unknown'];
        }
        $code = (int) $response['errcode'];
        if ($code === 268490016) {
            return ['state' => 'changed', 'order' => $this->queryOrder($input)];
        }
        if ($code === 268490014 || ($code === 0 && ($response['refund_order_id'] ?? '') === $id)) {
            return $result + ['state' => 'processing'];
        }
        if ($code === 0 || $code === -1) {
            return $result + ['state' => 'unknown'];
        }
        throw new InvalidArgumentException('微信拒绝退款申请，错误码 ' . $code . '，请核对原单及授权配置');
    }
}
