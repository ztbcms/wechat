<?php

namespace app\wechat\service\open;

use app\wechat\libs\virtualpay\VirtualPayClient as Sdk;
use app\wechat\service\OpenService;
use EasyWeChat\MiniProgram\Application;
use InvalidArgumentException;
use RuntimeException;

/** 运营工作台的微信请求适配器。通用业务请使用 libs\virtualpay 下的客户端。 */
class VirtualPayClient
{
    /** @var Sdk 通用微信客户端 */
    private $sdk;

    /** @var object EasyWeChat 授权客户端，商家解约时使用 Guzzle */
    private $app;

    /** @var string 当前环境的虚拟支付 AppKey */
    private $key;

    /** @var int 微信环境 */
    private $env;

    /**
     * 使用现有第三方平台的授权凭证。
     * @param string $appid
     * @param int $env
     * @param string|null $temporaryKey 已读取的服务端签名密钥，免签接口传空字符串
     * @return self
     * @throws RuntimeException
     */
    public static function forAccount(string $appid, int $env, ?string $temporaryKey = null): self
    {
        $key = $temporaryKey ?? VirtualPayConfigService::getSigningKey($appid, $env);
        $app = OpenService::getInstnace()->miniProgramAgency($appid)->getApp();
        return new self($app, $key, $env);
    }

    /**
     * 绑定当前账号与环境。
     * @param object $app
     * @param string $key
     * @param int $env
     */
    public function __construct($app, string $key, int $env)
    {
        $this->sdk = new Sdk($app, $key, $env);
        $this->app = $app;
        $this->key = $key;
        $this->env = $env;
    }

    /**
     * 按接口定义构造实时请求，不允许自定义路径或覆盖环境。
     * @param string $operation
     * @param array $input
     * @param string $sessionKey
     * @param string $token
     * @return array
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function live(string $operation, array $input, string $sessionKey = '', string $token = ''): array
    {
        $data = VirtualPayLiveService::payload($operation, $input, $this->env);
        if ($operation === 'refund_order') {
            return (new VirtualPayOrderService($this))->refundOrder($data);
        }
        if ($operation === 'query_order') {
            $order = (new VirtualPayOrderService($this))->queryOrder($data);
            return ['errcode' => 0, 'order' => $order];
        }
        $sdk = $this->sdk;
        if ($operation === 'cancel_subscribe_contract') {
            $http = $this->app instanceof Application ? null : $this->app;
            $sdk = Sdk::withAccessToken($token, $this->key, $this->env, $http);
        }
        return VirtualPayLiveService::dispatch($sdk, $operation, $data, $sessionKey);
    }

    /**
     * 查询支付单或退款单。
     * @param array $data
     * @return array
     * @throws RuntimeException
     */
    public function queryOrder(array $data): array
    {
        $response = $this->sdk->queryOrder($data['openid'], $data['order_id'] ?? null, $data['wx_order_id'] ?? null);
        // 微信请求使用 0/1，响应环境编码为 1/2。
        if (isset($response['order']['env_type']) && $response['order']['env_type'] !== $this->env + 1) {
            throw new InvalidArgumentException('微信返回的订单环境不一致');
        }
        return $response;
    }

    /**
     * 启动退款任务，最终结果需按退款单号查询。
     * @param array $data
     * @return array
     * @throws RuntimeException
     */
    public function refundOrder(array $data): array
    {
        return $this->sdk->refundOrder(
            $data['openid'],
            $data['refund_order_id'],
            $data['left_fee'],
            $data['refund_fee'],
            $data['refund_reason'],
            $data['req_from'],
            $data['biz_meta'],
            $data['order_id'] ?? null,
            $data['wx_order_id'] ?? null
        );
    }
}
