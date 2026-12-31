<?php

namespace app\wechat\libs\virtualpay;

/** 微信虚拟支付的签名与环境规则，供客户端和后台共同使用。 */
final class VirtualPayProtocol
{
    /** 只使用 access_token 的接口。 */
    private const TOKEN_ONLY = [
        'notify_provide_goods', 'query_adver_funds', 'download_adverfunds_order',
        'query_transfer_account', 'bind_transfer_accout', 'create_funds_bill',
        'query_funds_bill', 'query_recover_bill',
    ];

    /** 同时需要用户态签名和支付签名的接口。 */
    private const USER_SIGNED = ['query_user_balance', 'currency_pay', 'cancel_currency_pay'];

    /** 无沙箱业务能力的接口。订阅扣款显式发送 env=0，其余不传 env。 */
    private const PRODUCTION_ONLY = [
        'query_order_id_by_ios_order', 'query_subscribe_contract', 'cancel_subscribe_contract',
        'send_subscribe_pre_payment', 'submit_subscribe_pay_order', 'download_bill',
        'download_ios_settlement_bill', 'query_punishment_reasons',
    ];

    /** env 只用于验签，业务数据始终属于正式环境。 */
    private const SIGNING_ENV_ONLY = [
        'start_download_order', 'query_download_order', 'start_download_bill_order', 'query_biz_balance',
        'query_adver_funds', 'download_adverfunds_order', 'query_transfer_account', 'bind_transfer_accout',
        'create_funds_bill', 'query_funds_bill', 'query_recover_bill', 'get_complaint_list',
        'get_complaint_detail', 'get_negotiation_history', 'get_upload_file_sign', 'upload_vp_file',
        'response_complaint', 'complete_complaint',
    ];

    /**
     * 获取微信查询串签名方式。
     * @param string $operation 微信接口名
     * @return string
     */
    public static function sign(string $operation): string
    {
        if (in_array($operation, self::TOKEN_ONLY, true)) {
            return 'token';
        }
        return in_array($operation, self::USER_SIGNED, true) ? 'session' : 'pay';
    }

    /**
     * 获取微信环境语义。
     * @param string $operation 微信接口名
     * @return string
     */
    public static function environment(string $operation): string
    {
        if (in_array($operation, self::PRODUCTION_ONLY, true)) {
            return 'live';
        }
        return in_array($operation, self::SIGNING_ENV_ONLY, true) ? 'verify' : 'both';
    }
}
