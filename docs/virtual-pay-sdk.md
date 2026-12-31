# 微信小程序虚拟支付

[VirtualPayClient](../libs/virtualpay/VirtualPayClient.php) 提供 9 组共 39 个方法。每次调用实时请求微信，返回完整关联数组。库不依赖 ThinkPHP 初始化、后台表单或数据库，不保存订单、凭证或请求结果。EasyWeChat 的令牌缓存由接入方配置。

## 选择客户端

以下示例在加载 Composer 自动加载器后运行，变量由服务端提供。支付密钥 `$appKey` 应匹配目标小程序和环境，和小程序的 `$appSecret` 分开管理。

```php
use app\wechat\libs\virtualpay\VirtualPayClient;
use EasyWeChat\Factory;

$env = VirtualPayClient::ENV_SANDBOX;
$mini = Factory::miniProgram(['app_id' => $appId, 'secret' => $appSecret]);
$pay = new VirtualPayClient($mini, $appKey, $env);
```

第三方平台使用已授权的小程序实例，确认目标账号已授权虚拟支付权限集 157。平台配置需要提供有效的授权流程和凭证缓存。

```php
$platform = Factory::openPlatform($platformConfig);
$authorized = $platform->miniProgram($appId, $authorizerRefreshToken);
$pay = new VirtualPayClient($authorized, $appKey, $env);
```

普通小程序可调用全部 39 项，第三方可代调用 38 项。[商家解约](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_cancel_subscribe_contract.html) 仅限正式环境的小程序自有凭证。传入授权实例时会在发送前拒绝解约。也可以直接传入小程序自己的 access_token，调用方负责刷新及确认来源。

```php
$pay = VirtualPayClient::withAccessToken($accessToken, $appKey, VirtualPayClient::ENV_PRODUCTION);
```

在本项目中，可直接复用已有账号配置。以下两个入口任选其一，项目服务会读取已有配置。独立接入可直接使用上面的构造方式。

```php
use app\wechat\service\MiniService;
use app\wechat\service\OpenService;

$direct = (new MiniService($appId))->virtualPay($appKey, $env);
$agency = OpenService::getInstnace()->miniProgramAgency($appId)->virtualPay($appKey, $env);
```

## 查单和退款

商户单号和微信单号二选一。单号始终传字符串，保留前导零。

```php
$result = $pay->queryOrder($openid, $orderId);
// 使用微信单号时改为 $pay->queryOrder($openid, null, $wxOrderId)
if ((int) $result['errcode'] === 0) {
    $order = $result['order'];
} else {
    $errorCode = $result['errcode'];
    $message = $result['errmsg'] ?? '';
}
```

退款前由调用方重新查单、确认资格与最新可退金额。下例从客服发起退款，原因选其他，附言为空。金额单位为分，退款单号由商户分配。受理后还需核实最终状态。

```php
$result = $pay->refundOrder(
    $openid, $refundOrderId, $leftFee, $refundFee, '5', '1', '', $orderId
);
```

- 微信业务错误保留原始 `errcode`、`errmsg` 和其他字段。展示给运营人员时应选择业务字段、转换状态和单位，避免直接输出响应。
- 参数校验失败抛出 `InvalidArgumentException`。请求异常抛出同命名空间的 `VirtualPayException`，通过 `getCode()` 区分凭证获取失败 `CREDENTIAL`、传输失败 `TRANSPORT` 和响应异常 `RESPONSE`。写操作超时后先核实处理结果，避免重复提交。
- 后台继续使用 [VirtualPayLiveService](../service/open/VirtualPayLiveService.php) 处理表单与分发，保留原有订单复核、权限控制与结果展示。`service/open/VirtualPayClient` 仅适配工作台和订单服务。独立接入使用 `libs/virtualpay` 下的具名方法。

## 从旧版道具批次迁移

旧版 `VirtualPayBatchService` 和 `VirtualPayCredentialException` 已移除。工作台只保留本页队列，重新打开后可向微信查询当前任务。外部调用方按下表改用通用客户端，按 `errcode` 和微信任务结果判断是否完成。凭证获取失败可检查 `VirtualPayException::CREDENTIAL`。

| 旧方法 | 通用客户端方法 |
| --- | --- |
| `startUpload($item)` | `startUploadGoods([$item])`，字段 `goods_id` 改为 `id`，`price_fen` 改为整数分 `price` |
| `queryUpload()` | `queryUploadGoods()` |
| `startPublish($id)` | `startPublishGoods([['id' => $id]])` |
| `queryPublish()` | `queryPublishGoods()` |

## 环境和签名

- 双环境支持 `ENV_PRODUCTION`（0）和 `ENV_SANDBOX`（1）。正式接口在沙箱下会被客户端拒绝。
- **仅验签的接口始终访问正式业务数据**，沙箱参数不会隔离写操作。联调请使用模拟传输。
- [协议规则](../libs/virtualpay/VirtualPayProtocol.php) 自动选择令牌、支付签名或支付加用户签名。查询代币余额、扣款和撤销需提供该用户当前的 session_key，仅用于本地签名。不要记录请求 URL、密钥或用户会话。
- 道具上传与发布参数为列表，每次一项，例如 `$pay->startPublishGoods([['id' => 'item_01']])`。上传价格使用整数分。提现金额使用元的十进制字符串，显式传入 `null` 表示全部提现。

## 方法索引

点击接口名称查看微信字段、枚举值和返回示例。各方法的参数说明见 [分组源码](../libs/virtualpay/traits)。

| 分组 | 微信文档 | PHP 方法 | 环境 |
| --- | --- | --- | --- |
| 订单与发货 | [查询创建的订单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_order.html) | `queryOrder(string $openid, ?string $orderId = null, ?string $wxOrderId = null)` | 双环境 |
| 订单与发货 | [查询苹果订单对应单号](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_order_id_by_ios_order.html) | `queryOrderIdByIosOrder(string $iosOrderId)` | 正式 |
| 订单与发货 | [通知已发货完成](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_notify_provide_goods.html) | `notifyProvideGoods(?string $orderId = null, ?string $wxOrderId = null)` | 双环境 |
| 订单与发货 | [启动订单退款任务](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_refund_order.html) | `refundOrder(string $openid, string $refundOrderId, int $leftFee, int $refundFee, string $refundReason, string $reqFrom, string $bizMeta, ?string $orderId = null, ?string $wxOrderId = null)` | 双环境 |
| 道具管理 | [批量上传道具](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_upload_goods.html) | `startUploadGoods(array $uploadItem)` | 双环境 |
| 道具管理 | [查询批量上传道具任务](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_upload_goods.html) | `queryUploadGoods()` | 双环境 |
| 道具管理 | [启动批量发布道具任务](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_publish_goods.html) | `startPublishGoods(array $publishItem)` | 双环境 |
| 道具管理 | [查询批量发布道具任务](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_publish_goods.html) | `queryPublishGoods()` | 双环境 |
| 代币账户 | [查询代币余额](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_user_balance.html) | `queryUserBalance(string $openid, string $userIp, string $sessionKey)` | 双环境 |
| 代币账户 | [代币赠送](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_present_currency.html) | `presentCurrency(string $openid, string $orderId, int $amount)` | 双环境 |
| 代币账户 | [扣减代币](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_currency_pay.html) | `currencyPay(string $openid, string $userIp, int $amount, string $orderId, string $sessionKey, ?string $payitem = null, ?string $remark = null)` | 双环境 |
| 代币账户 | [代币支付退款](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_cancel_currency_pay.html) | `cancelCurrencyPay(string $openid, string $userIp, string $payOrderId, string $orderId, int $amount, string $sessionKey)` | 双环境 |
| 会员订阅 | [查询签约关系](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_subscribe_contract.html) | `querySubscribeContract(string $openid, string $productId, string $outContractCode)` | 正式 |
| 会员订阅 | [预通知扣款](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_send_subscribe_pre_payment.html) | `sendSubscribePrePayment(string $openid, int $deductPrice, string $productId, string $outContractCode)` | 正式 |
| 会员订阅 | [发起订阅扣款](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_submit_subscribe_pay_order.html) | `submitSubscribePayOrder(string $openid, string $offerId, string $productId, int $deductPrice, string $orderId, string $attach)` | 正式 |
| 会员订阅 | [商家解约](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_cancel_subscribe_contract.html) | `cancelSubscribeContract(string $openid, string $terminationReason, string $productId, string $outContractCode)` | 正式，仅直连 |
| 账单与下载 | [下载支付订单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_download_order.html) | `startDownloadOrder(int $beginDs, int $endDs, int $orderType, int $payChannel, ?string $orderInfo = null, ?bool $isProvided = null, ?int $refundStatus = null)` | 仅验签 |
| 账单与下载 | [查询下载订单任务](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_download_order.html) | `queryDownloadOrder(string $taskId)` | 仅验签 |
| 账单与下载 | [下载微信支付账单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_download_bill_order.html) | `startDownloadBillOrder(int $billDate, ?string $subOfferId = null)` | 仅验签 |
| 账单与下载 | [下载小程序账单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_download_bill.html) | `downloadBill(int $beginDs, int $endDs)` | 正式 |
| 账单与下载 | [下载苹果 IAP 月结账单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_download_ios_settlement_bill.html) | `downloadIosSettlementBill(string $startMonth, string $endMonth)` | 正式 |
| 商户与提现 | [查询商家账户可提现余额](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_biz_balance.html) | `queryBizBalance()` | 仅验签 |
| 商户与提现 | [创建提现单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_create_withdraw_order.html) | `createWithdrawOrder(string $withdrawNo, ?string $withdrawAmount)` | 双环境 |
| 商户与提现 | [查询提现单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_withdraw_order.html) | `queryWithdrawOrder(string $withdrawNo)` | 双环境 |
| 商户管控 | [商户被管控原因查询](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_punishment_reasons.html) | `queryPunishmentReasons()` | 正式 |
| 广告金 | [查询广告金发放记录](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_adver_funds.html) | `queryAdverFunds(?int $page = null, ?int $pageSize = null, ?int $settleBegin = null, ?int $settleEnd = null, ?int $fundType = null)` | 仅验签 |
| 广告金 | [下载广告金订单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_download_adverfunds_order.html) | `downloadAdverFundsOrder(string $fundId)` | 仅验签 |
| 广告金 | [查询广告金充值账户](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_transfer_account.html) | `queryTransferAccount()` | 仅验签 |
| 广告金 | [绑定广告金充值账户](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_bind_transfer_accout.html) | `bindTransferAccount(int $transferAccountUid, string $transferAccountOrgName)` | 仅验签 |
| 广告金 | [充值广告金](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_create_funds_bill.html) | `createFundsBill(int $transferAmount, int $transferAccountUid, string $transferAccountName, int $transferAccountAgencyId, string $requestId, int $settleBegin, int $settleEnd, int $authorizeAdvertise, int $fundType)` | 仅验签 |
| 广告金 | [查询广告金充值记录](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_funds_bill.html) | `queryFundsBill(int $page, int $pageSize, int $operTimeBegin, int $operTimeEnd, ?string $billId = null, ?string $requestId = null)` | 仅验签 |
| 广告金 | [查询广告金回收记录](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_recover_bill.html) | `queryRecoverBill(int $page, int $pageSize, int $recoverTimeBegin, int $recoverTimeEnd, ?string $billId = null)` | 仅验签 |
| 投诉处理 | [获取投诉列表](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_get_complaint_list.html) | `getComplaintList(string $beginDate, string $endDate, int $offset = 0, int $limit = 20)` | 仅验签 |
| 投诉处理 | [获取投诉详情](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_get_complaint_detail.html) | `getComplaintDetail(string $complaintId)` | 仅验签 |
| 投诉处理 | [获取协商历史](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_get_negotiation_history.html) | `getNegotiationHistory(string $complaintId, int $offset = 0, int $limit = 20)` | 仅验签 |
| 投诉处理 | [获取投诉图片签名](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_get_upload_file_sign.html) | `getUploadFileSign(string $wxpayUrl, bool $convertCos, string $complaintId)` | 仅验签 |
| 投诉处理 | [上传媒体文件](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_upload_vp_file.html) | `uploadVpFile(string $fileName, ?string $base64Img = null, ?string $imgUrl = null)` | 仅验签 |
| 投诉处理 | [回复用户](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_response_complaint.html) | `responseComplaint(string $complaintId, string $responseContent, array $responseImages = [])` | 仅验签 |
| 投诉处理 | [完成投诉处理](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_complete_complaint.html) | `completeComplaint(string $complaintId)` | 仅验签 |

## 回归测试

在主项目的 `tp6` 目录运行。客户端测试使用 EasyWeChat 实例和模拟 HTTP 响应，检查路径、令牌、请求体、签名、异常与响应保留，无需真实支付凭证。

```sh
php app/wechat/tests/VirtualPayClientTest.php
php tests/wechat_virtual_pay_live_test.php
php tests/wechat_virtual_pay_test.php
node tests/wechat_virtual_pay_excel_test.cjs
node tests/wechat_virtual_pay_view_test.cjs
```

页面测试需安装 `playwright-core` 和 Chrome，可用 CHROME_CHANNEL 指定浏览器通道。旧后台数据库兼容测试可通过 WX_TEST_SOCKET 指定独立测试 MySQL 的 Unix 套接字，测试会创建并清理随机测试库。未指定时跳过该部分。
