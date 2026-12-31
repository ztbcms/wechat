<?php

declare(strict_types=1);

use app\wechat\libs\virtualpay\VirtualPayClient;
use app\wechat\libs\virtualpay\VirtualPayException;
use EasyWeChat\Factory;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__, 3) . '/vendor/autoload.php';

/**
 * 不依赖 assert 开关的离线检查。
 * @param bool $ok
 * @param string $case
 * @return void
 * @throws RuntimeException
 */
function checkVirtualPaySdk(bool $ok, string $case): void
{
    if (!$ok) {
        throw new RuntimeException($case);
    }
}

/**
 * 校验参数错误在发送前返回。
 * @param callable $action
 * @return void
 * @throws RuntimeException
 */
function rejectVirtualPaySdk(callable $action): void
{
    try {
        $action();
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException('预期参数或授权方式被拒绝');
}

// 测试数据独立于后台配置，避免将后台表单约束视为 SDK 协议。
$cases = [
    'query_order' => ['queryOrder', ['user', 'order_001', null]],
    'query_order_id_by_ios_order' => ['queryOrderIdByIosOrder', ['abc']],
    'notify_provide_goods' => ['notifyProvideGoods', ['order_001', null]],
    'refund_order' => ['refundOrder', ['user', 'refund_01', 100, 50, '3', '2', '业务附言', 'order_001', null]],
    'start_upload_goods' => ['startUploadGoods', [[['id' => 'vip_1', 'name' => '月卡', 'price' => 100, 'remark' => '说明', 'item_url' => 'https://example.org/a.png']]]],
    'query_upload_goods' => ['queryUploadGoods', []],
    'start_publish_goods' => ['startPublishGoods', [[['id' => 'vip_1']]]],
    'query_publish_goods' => ['queryPublishGoods', []],
    'query_user_balance' => ['queryUserBalance', ['user', '127.0.0.1', 'session']],
    'present_currency' => ['presentCurrency', ['user', 'order_001', 1]],
    'currency_pay' => ['currencyPay', ['user', '127.0.0.1', 1, 'order_001', 'session', '[]', 'abc']],
    'cancel_currency_pay' => ['cancelCurrencyPay', ['user', '127.0.0.1', 'abc', 'order_001', 1, 'session']],
    'query_subscribe_contract' => ['querySubscribeContract', ['user', 'abc', 'abc']],
    'send_subscribe_pre_payment' => ['sendSubscribePrePayment', ['user', 100, 'abc', 'abc']],
    'submit_subscribe_pay_order' => ['submitSubscribePayOrder', ['user', 'abc', 'abc', 100, 'order_001', 'abc']],
    'cancel_subscribe_contract' => ['cancelSubscribeContract', ['user', 'abc', 'abc', 'abc']],
    'start_download_order' => ['startDownloadOrder', [20260101, 20260102, 2, 1, 'abc', false, null]],
    'query_download_order' => ['queryDownloadOrder', ['abc']],
    'start_download_bill_order' => ['startDownloadBillOrder', [20260102, 'abc']],
    'download_bill' => ['downloadBill', [20260101, 20260102]],
    'download_ios_settlement_bill' => ['downloadIosSettlementBill', ['202601', '202602']],
    'query_biz_balance' => ['queryBizBalance', []],
    'create_withdraw_order' => ['createWithdrawOrder', ['withdraw_01', '10.20']],
    'query_withdraw_order' => ['queryWithdrawOrder', ['withdraw_01']],
    'query_punishment_reasons' => ['queryPunishmentReasons', []],
    'query_adver_funds' => ['queryAdverFunds', [1, 1, 1, 2, 0]],
    'download_adverfunds_order' => ['downloadAdverFundsOrder', ['abc']],
    'query_transfer_account' => ['queryTransferAccount', []],
    'bind_transfer_accout' => ['bindTransferAccount', [1, 'abc']],
    'create_funds_bill' => ['createFundsBill', [1, 1, 'abc', 1, 'abc', 1, 2, 1, 0]],
    'query_funds_bill' => ['queryFundsBill', [1, 1, 1, 2, 'abc', 'abc']],
    'query_recover_bill' => ['queryRecoverBill', [1, 1, 1, 2, 'abc']],
    'get_complaint_list' => ['getComplaintList', ['2026-01-01', '2026-01-02', 0, 1]],
    'get_complaint_detail' => ['getComplaintDetail', ['abc']],
    'get_negotiation_history' => ['getNegotiationHistory', ['abc', 0, 1]],
    'get_upload_file_sign' => ['getUploadFileSign', ['https://api.mch.weixin.qq.com/v3/merchant-service/images/id', true, 'abc']],
    'upload_vp_file' => ['uploadVpFile', ['abc', null, 'https://example.org/a.jpg']],
    'response_complaint' => ['responseComplaint', ['abc', 'abc', ['file_1']]],
    'complete_complaint' => ['completeComplaint', ['abc']],
];
checkVirtualPaySdk(count($cases) === 39, '接口数');
$plain = Factory::miniProgram(['app_id' => 'wx-direct', 'response_type' => 'object']);
$plain->rebind('cache', new ArrayAdapter());
$plain->access_token->setToken('direct');
$platform = Factory::openPlatform(['app_id' => 'wx-platform']);
$platform->rebind('cache', new ArrayAdapter());
$agency = $platform->miniProgram('wx-agency', 'mock-refresh');
$agency->access_token->setToken('agency');
$key = 'test-key';
$env = VirtualPayClient::ENV_PRODUCTION;
$payload = ['errcode' => 0, 'errmsg' => 'ok', 'order' => ['biz_meta' => '完整附言'], 'extra' => ['future' => 1]];
$sentBodies = [];
foreach (['direct' => $plain, 'agency' => $agency, 'explicit' => null] as $token => $app) {
    $handler = new MockHandler();
    if ($app) {
        $app['guzzle_handler'] = $handler;
        $sdk = new VirtualPayClient($app, $key, $env);
    } else {
        $sdk = VirtualPayClient::withAccessToken($token, $key, $env, new Client(['handler' => $handler]));
    }
    foreach ($cases as $operation => [$method, $args]) {
        $reflection = new ReflectionMethod($sdk, $method);
        checkVirtualPaySdk($reflection->isPublic(), '缺少公共方法 ' . $method);
        if ($operation === 'cancel_subscribe_contract' && $app === $agency) {
            rejectVirtualPaySdk(static function () use ($sdk, $args) {
                $sdk->cancelSubscribeContract(...$args);
            });
            continue;
        }
        $handler->append(new Response(200, [], json_encode($payload)));
        $response = $sdk->$method(...$args);
        checkVirtualPaySdk($response === $payload, '响应不得裁剪 ' . $method);
        $request = $handler->getLastRequest();
        $uri = $request->getUri();
        parse_str($uri->getQuery(), $query);
        $body = (string) $request->getBody();
        $data = json_decode($body, true);
        checkVirtualPaySdk($uri->getHost() === 'api.weixin.qq.com' && $request->getMethod() === 'POST', $method);
        checkVirtualPaySdk($uri->getPath() === '/xpay/' . $operation, '微信路径 ' . $method);
        checkVirtualPaySdk($query['access_token'] === $token, '令牌来源 ' . $method);
        checkVirtualPaySdk(!isset($data['session_key']) && !isset($data['access_token']), '凭证不可进入正文');
        if ($token === 'direct') {
            $sentBodies[$method] = $data;
        } else {
            checkVirtualPaySdk($sentBodies[$method] === $data, '不同调用方式的请求体应一致');
        }
        if ($method === 'queryPunishmentReasons') {
            checkVirtualPaySdk($body === '{}', '空请求必须是 JSON 对象');
        }
        if (isset($query['pay_sig'])) {
            checkVirtualPaySdk($query['pay_sig'] === hash_hmac('sha256', $uri->getPath() . '&' . $body, $key), $method);
        }
        if (in_array($method, ['queryUserBalance', 'currencyPay', 'cancelCurrencyPay'], true)) {
            checkVirtualPaySdk($query['signature'] === hash_hmac('sha256', $body, 'session'), $method);
        }
    }
    echo '通过令牌与请求检查：' . $token . PHP_EOL;
}
checkVirtualPaySdk($sentBodies['refundOrder']['req_from'] === '2', '支持用户退款来源');
checkVirtualPaySdk($sentBodies['refundOrder']['biz_meta'] === '业务附言', '商家自定义附言');
checkVirtualPaySdk($sentBodies['startDownloadOrder']['is_provided'] === false, '保留 false');
checkVirtualPaySdk($sentBodies['queryAdverFunds']['filter']['fund_type'] === 0, '保留零值筛选');
checkVirtualPaySdk($sentBodies['queryAdverFunds']['filter']['settle_end'] === 2, '筛选截止时间');
checkVirtualPaySdk($sentBodies['responseComplaint']['response_images'] === ['file_1'], '投诉图片列表');
checkVirtualPaySdk(!isset($sentBodies['startDownloadOrder']['refund_status']), '省略可选字段');

$mock = new MockHandler();
$sandbox = VirtualPayClient::withAccessToken('token', 'key', VirtualPayClient::ENV_SANDBOX, new Client([
    'handler' => $mock,
]));
rejectVirtualPaySdk(static function () use ($sandbox) {
    $sandbox->queryOrder('openid', 'order', 'wx-order');
});
rejectVirtualPaySdk(static function () use ($sandbox) {
    $sandbox->queryUserBalance('user', '127.0.0.1', '');
});
rejectVirtualPaySdk(static function () use ($sandbox) {
    $sandbox->cancelSubscribeContract('user', '解约', 'product', 'contract');
});
rejectVirtualPaySdk(static function () use ($sandbox) {
    $sandbox->refundOrder('user', 'refund_01', 10, 11, '0', '3', '', 'order');
});
rejectVirtualPaySdk(static function () use ($plain) {
    new VirtualPayClient($plain, 'key', 2);
});
checkVirtualPaySdk($mock->getLastRequest() === null, '非法调用不能发出请求');
$error = ['errcode' => 268490002, 'errmsg' => '参数错误', 'detail' => 'upstream'];
$mock->append(new Response(200, [], json_encode($error)));
checkVirtualPaySdk($sandbox->queryOrder('user', null, 'wx-order') === $error, '保留业务错误');
checkVirtualPaySdk(json_decode((string) $mock->getLastRequest()->getBody(), true) === [
    'env' => 1, 'openid' => 'user', 'wx_order_id' => 'wx-order',
], '可单独使用微信订单号');
$mock->append(new Response(200, [], 'invalid'));
$mock->append(new ConnectException('private-token', new Request('POST', '/xpay/query_order')));
foreach ([VirtualPayException::RESPONSE, VirtualPayException::TRANSPORT] as $code) {
    try {
        $sandbox->queryOrder('user', 'order');
        throw new RuntimeException('应抛出 SDK 异常');
    } catch (VirtualPayException $e) {
        checkVirtualPaySdk($code === $e->getCode() && strpos($e->getMessage(), 'private-token') === false, '异常分类');
    }
}
echo "通过：完整响应、退款来源与附言、环境、参数、异常分类\n";
