<?php

namespace app\wechat\service\open;

use InvalidArgumentException;

/** 实时接口的字段白名单和请求结构，不保存凭证、任务或响应。 */
class VirtualPayLiveService
{
    /**
     * 读取前后端共用的接口目录。
     * @return array
     */
    public static function catalog(): array
    {
        return require __DIR__ . '/virtual_pay_apis.php';
    }

    /**
     * 校验接口名称。
     * @param string $operation
     * @return array
     * @throws InvalidArgumentException
     */
    public static function definition(string $operation): array
    {
        $api = self::catalog()[$operation] ?? null;
        if (!$api) {
            throw new InvalidArgumentException('未知虚拟支付接口');
        }
        return $api;
    }

    /**
     * 表单使用字符串传输，避免浏览器舍入长整数。
     * @param string $type
     * @param string $value
     * @param string $label
     * @return mixed
     * @throws InvalidArgumentException
     */
    private static function convert(string $type, string $value, string $label)
    {
        if ($type === 'string') {
            return $value;
        }
        if ($type === 'number' && preg_match('/^(0|[1-9][0-9]*)$/D', $value) && (string) (int) $value === $value) {
            return (int) $value;
        }
        if ($type === 'boolean' && in_array($value, ['true', 'false'], true)) {
            return $value === 'true';
        }
        if ($type === 'array') {
            $items = json_decode($value);
            if (is_array($items) && count(array_filter($items, 'is_string')) === count($items)) {
                return $items;
            }
        }
        throw new InvalidArgumentException($label . '格式错误');
    }

    /**
     * 校验环境，按微信字段类型构建请求。退款参数交由原订单服务复查。
     * @param string $operation
     * @param array $input
     * @param int $env
     * @return array
     * @throws InvalidArgumentException
     */
    public static function payload(string $operation, array $input, int $env): array
    {
        $api = self::definition($operation);
        if (!in_array($env, [0, 1], true) || ($env && ($api['environment'] === 'live'
            || ($api['environment'] === 'verify' && $api['write'])))) {
            throw new InvalidArgumentException('此操作请切换到正式环境');
        }
        $data = [];
        foreach ($api['fields'] as $name => [$label, $type, $required]) {
            $value = $input[$name] ?? '';
            if (!is_string($value) || ($required && trim($value) === '')) {
                throw new InvalidArgumentException('请填写' . $label);
            }
            if (trim($value) !== '') {
                $data[$name] = self::convert($type, trim($value), $label);
            }
        }
        if (in_array($operation, ['query_order', 'refund_order', 'notify_provide_goods'], true)
            && isset($data['order_id']) === isset($data['wx_order_id'])) {
            throw new InvalidArgumentException('商户单号与微信单号请填写其中一个');
        }
        if ($operation === 'upload_vp_file' && isset($data['base64_img']) === isset($data['img_url'])) {
            throw new InvalidArgumentException('图片直链与 Base64 请填写其中一个');
        }
        if (isset($data['user_ip']) && !filter_var($data['user_ip'], FILTER_VALIDATE_IP)) {
            throw new InvalidArgumentException('用户 IP 格式错误');
        }
        if (isset($data['withdraw_no']) && !preg_match('/^[a-zA-Z0-9_-]{8,32}$/D', $data['withdraw_no'])) {
            throw new InvalidArgumentException('提现单号应为 8 到 32 位字母、数字、下划线或短横线');
        }
        if ($operation === 'submit_subscribe_pay_order' && !preg_match('/^[a-zA-Z0-9_-]{8,32}$/D', $data['order_id'])) {
            throw new InvalidArgumentException('订阅订单号应为 8 到 32 位字母、数字、下划线或短横线');
        }
        if ($operation === 'send_subscribe_pre_payment' && $data['deduct_price'] < 100) {
            throw new InvalidArgumentException('预通知扣款金额至少为 100 分');
        }
        if (isset($data['withdraw_amount']) && (!preg_match('/^[0-9]+(\.[0-9]{1,2})?$/D', $data['withdraw_amount'])
            || (float) $data['withdraw_amount'] <= 0)) {
            throw new InvalidArgumentException('请输入大于零的提现金额，最多两位小数');
        }
        foreach (['price', 'transfer_amount', 'deduct_price', 'amount', 'page', 'page_size', 'limit'] as $field) {
            if (isset($data[$field]) && $data[$field] === 0) {
                throw new InvalidArgumentException($api['fields'][$field][0] . '必须大于零');
            }
        }
        if (in_array($data['order_type'] ?? null, [2, 3], true) && !isset($data['is_provided'])) {
            throw new InvalidArgumentException('请选择发货状态');
        }
        if ($operation === 'start_upload_goods') {
            $data = ['upload_item' => [$data]];
        } elseif ($operation === 'start_publish_goods') {
            $data = ['publish_item' => [$data]];
        } elseif ($operation === 'submit_subscribe_pay_order') {
            $data += ['buy_quantity' => 1, 'currency_type' => 'CNY', 'env' => 0];
        } elseif (in_array($operation, ['query_adver_funds', 'query_funds_bill', 'query_recover_bill'], true)) {
            $filter = array_diff_key($data, ['page' => true, 'page_size' => true]);
            if ($filter) {
                $data = array_diff_key($data, $filter) + ['filter' => $filter];
            }
        }
        if ($api['environment'] !== 'live') {
            $data['env'] = $env;
        }
        return $data;
    }
}
