<?php

namespace app\wechat\service\open;

use app\wechat\libs\virtualpay\VirtualPayClient as Sdk;
use app\wechat\libs\virtualpay\VirtualPayProtocol;
use InvalidArgumentException;
use RuntimeException;

/** 实时接口的字段白名单和请求结构，不保存凭证、任务或响应。 */
class VirtualPayLiveService
{
    /**
     * 读取前后端共用的接口目录。
     * @return array
     */
    public static function catalog(): array
    {
        $catalog = require __DIR__ . '/virtual_pay_apis.php';
        foreach ($catalog as $operation => $api) {
            $catalog[$operation]['sign'] = VirtualPayProtocol::sign($operation);
            $catalog[$operation]['environment'] = VirtualPayProtocol::environment($operation);
        }
        return $catalog;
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
     * 核对单件道具的名称、备注和图片，允许微信模板中的无扩展名图片。
     * @param array $data 已按接口目录转换的上传字段
     * @return void
     * @throws InvalidArgumentException
     */
    private static function validateGoods(array $data): void
    {
        if (mb_strlen($data['name'], 'UTF-8') > 20 || mb_strlen($data['remark'], 'UTF-8') > 1024) {
            throw new InvalidArgumentException('名称最多 20 字，备注最多 1024 字');
        }
        $url = $data['item_url'];
        $wechatImage = preg_match(
            '~^https://wxaintpcos\.wxqcloud\.qq\.com\.cn/public/[\w-]+/WxaVirtualPay/[\w-]+(?:\?[^#]*)?$~D',
            $url
        );
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $url)
            || (!$wechatImage && !preg_match('/\.(jpe?g|png)$/i', (string) parse_url($url, PHP_URL_PATH)))) {
            throw new InvalidArgumentException('请填写 JPG、PNG 或微信道具图片地址');
        }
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
        if ($operation === 'start_upload_goods') {
            self::validateGoods($data);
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
        return $data;
    }

    /**
     * 运营工作台入口，商家解约必须使用自有令牌。
     * @param string $appid 授权账号
     * @param int $env 微信环境
     * @param string $operation 经过权限检查的操作
     * @param array $input 表单
     * @param string $key 当前环境的服务端 AppKey
     * @param string $sessionKey 用户登录密钥
     * @param string $token 小程序自有令牌
     * @return array
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public static function request(
        string $appid,
        int $env,
        string $operation,
        array $input,
        string $key,
        string $sessionKey,
        string $token
    ): array {
        if ($operation === 'cancel_subscribe_contract') {
            $sdk = Sdk::withAccessToken($token, $key, $env);
            return self::dispatch($sdk, $operation, self::payload($operation, $input, $env), '');
        }
        return VirtualPayClient::forAccount($appid, $env, $key)->live($operation, $input, $sessionKey);
    }

    /**
     * 将已校验的后台字段映射到明确的 SDK 方法。查单和退款另由订单服务处理。
     * @param Sdk $sdk 当前小程序客户端
     * @param string $operation 操作名
     * @param array $data 经 payload 校验的表单
     * @param string $sessionKey 用户登录密钥
     * @return array
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public static function dispatch(Sdk $sdk, string $operation, array $data, string $sessionKey): array
    {
        switch ($operation) {
            case 'query_order_id_by_ios_order':
                return $sdk->queryOrderIdByIosOrder($data['ios_order_id']);
            case 'notify_provide_goods':
                return $sdk->notifyProvideGoods($data['order_id'] ?? null, $data['wx_order_id'] ?? null);
            case 'start_upload_goods':
                return $sdk->startUploadGoods([$data]);
            case 'query_upload_goods':
                return $sdk->queryUploadGoods();
            case 'start_publish_goods':
                return $sdk->startPublishGoods([$data]);
            case 'query_publish_goods':
                return $sdk->queryPublishGoods();
            case 'query_user_balance':
                return $sdk->queryUserBalance($data['openid'], $data['user_ip'], $sessionKey);
            case 'present_currency':
                return $sdk->presentCurrency($data['openid'], $data['order_id'], $data['amount']);
            case 'currency_pay':
                return $sdk->currencyPay(
                    $data['openid'],
                    $data['user_ip'],
                    $data['amount'],
                    $data['order_id'],
                    $sessionKey,
                    $data['payitem'] ?? null,
                    $data['remark'] ?? null
                );
            case 'cancel_currency_pay':
                return $sdk->cancelCurrencyPay(
                    $data['openid'],
                    $data['user_ip'],
                    $data['pay_order_id'],
                    $data['order_id'],
                    $data['amount'],
                    $sessionKey
                );
            case 'query_subscribe_contract':
                return $sdk->querySubscribeContract($data['openid'], $data['product_id'], $data['out_contract_code']);
            case 'send_subscribe_pre_payment':
                return $sdk->sendSubscribePrePayment(
                    $data['openid'],
                    $data['deduct_price'],
                    $data['product_id'],
                    $data['out_contract_code']
                );
            case 'submit_subscribe_pay_order':
                return $sdk->submitSubscribePayOrder(
                    $data['openid'],
                    $data['offer_id'],
                    $data['product_id'],
                    $data['deduct_price'],
                    $data['order_id'],
                    $data['attach']
                );
            case 'cancel_subscribe_contract':
                return $sdk->cancelSubscribeContract(
                    $data['openid'],
                    $data['termination_reason'],
                    $data['product_id'],
                    $data['out_contract_code']
                );
            case 'start_download_order':
                return $sdk->startDownloadOrder(
                    $data['begin_ds'],
                    $data['end_ds'],
                    $data['order_type'],
                    $data['pay_channel'],
                    $data['order_info'] ?? null,
                    $data['is_provided'] ?? null,
                    $data['refund_status'] ?? null
                );
            case 'query_download_order':
                return $sdk->queryDownloadOrder($data['task_id']);
            case 'start_download_bill_order':
                return $sdk->startDownloadBillOrder($data['bill_date'], $data['sub_offer_id'] ?? null);
            case 'download_bill':
                return $sdk->downloadBill($data['begin_ds'], $data['end_ds']);
            case 'download_ios_settlement_bill':
                return $sdk->downloadIosSettlementBill($data['start_month'], $data['end_month']);
            case 'query_biz_balance':
                return $sdk->queryBizBalance();
            case 'create_withdraw_order':
                return $sdk->createWithdrawOrder($data['withdraw_no'], $data['withdraw_amount']);
            case 'query_withdraw_order':
                return $sdk->queryWithdrawOrder($data['withdraw_no']);
            case 'query_punishment_reasons':
                return $sdk->queryPunishmentReasons();
            case 'query_adver_funds':
                return $sdk->queryAdverFunds(
                    $data['page'] ?? null,
                    $data['page_size'] ?? null,
                    $data['settle_begin'] ?? null,
                    $data['settle_end'] ?? null,
                    $data['fund_type'] ?? null
                );
            case 'download_adverfunds_order':
                return $sdk->downloadAdverFundsOrder($data['fund_id']);
            case 'query_transfer_account':
                return $sdk->queryTransferAccount();
            case 'bind_transfer_accout':
                return $sdk->bindTransferAccount($data['transfer_account_uid'], $data['transfer_account_org_name']);
            case 'create_funds_bill':
                return $sdk->createFundsBill(
                    $data['transfer_amount'],
                    $data['transfer_account_uid'],
                    $data['transfer_account_name'],
                    $data['transfer_account_agency_id'],
                    $data['request_id'],
                    $data['settle_begin'],
                    $data['settle_end'],
                    $data['authorize_advertise'],
                    $data['fund_type']
                );
            case 'query_funds_bill':
                return $sdk->queryFundsBill(
                    $data['page'],
                    $data['page_size'],
                    $data['oper_time_begin'],
                    $data['oper_time_end'],
                    $data['bill_id'] ?? null,
                    $data['request_id'] ?? null
                );
            case 'query_recover_bill':
                return $sdk->queryRecoverBill(
                    $data['page'],
                    $data['page_size'],
                    $data['recover_time_begin'],
                    $data['recover_time_end'],
                    $data['bill_id'] ?? null
                );
            case 'get_complaint_list':
                return $sdk->getComplaintList($data['begin_date'], $data['end_date'], $data['offset'], $data['limit']);
            case 'get_complaint_detail':
                return $sdk->getComplaintDetail($data['complaint_id']);
            case 'get_negotiation_history':
                return $sdk->getNegotiationHistory($data['complaint_id'], $data['offset'], $data['limit']);
            case 'get_upload_file_sign':
                return $sdk->getUploadFileSign($data['wxpay_url'], $data['convert_cos'], $data['complaint_id']);
            case 'upload_vp_file':
                return $sdk->uploadVpFile($data['file_name'], $data['base64_img'] ?? null, $data['img_url'] ?? null);
            case 'response_complaint':
                return $sdk->responseComplaint(
                    $data['complaint_id'],
                    $data['response_content'],
                    $data['response_images']
                );
            case 'complete_complaint':
                return $sdk->completeComplaint($data['complaint_id']);
            default:
                throw new InvalidArgumentException('未知虚拟支付操作');
        }
    }
}
