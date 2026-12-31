<?php

namespace app\wechat\libs\virtualpay;

use app\wechat\libs\virtualpay\traits\AdvertisingTrait;
use app\wechat\libs\virtualpay\traits\BillTrait;
use app\wechat\libs\virtualpay\traits\ComplaintTrait;
use app\wechat\libs\virtualpay\traits\CurrencyTrait;
use app\wechat\libs\virtualpay\traits\FinanceTrait;
use app\wechat\libs\virtualpay\traits\GoodsTrait;
use app\wechat\libs\virtualpay\traits\MerchantTrait;
use app\wechat\libs\virtualpay\traits\OrderTrait;
use app\wechat\libs\virtualpay\traits\SubscriptionTrait;
use EasyWeChat\Kernel\Exceptions\HttpException;
use EasyWeChat\Kernel\Exceptions\RuntimeException as EasyWeChatRuntimeException;
use EasyWeChat\MiniProgram\Application;
use EasyWeChat\OpenPlatform\Authorizer\MiniProgram\Application as AuthorizerApplication;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * 小程序虚拟支付客户端。使用 EasyWeChat 或自有令牌，不读取项目配置、数据库或登录状态。
 * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/
 */
final class VirtualPayClient
{
    use AdvertisingTrait;
    use BillTrait;
    use ComplaintTrait;
    use CurrencyTrait;
    use FinanceTrait;
    use GoodsTrait;
    use MerchantTrait;
    use OrderTrait;
    use SubscriptionTrait;

    /** 正式环境。 */
    public const ENV_PRODUCTION = 0;

    /** 沙箱环境。 */
    public const ENV_SANDBOX = 1;

    /** @var object EasyWeChat 小程序或持有自有令牌时的 HTTP 客户端 */
    private $app;

    /** @var string 当前环境的支付密钥 */
    private $key;

    /** @var int 微信环境 */
    private $env;

    /** @var string|null 小程序自有令牌，SDK 模式由授权中间件自动提供 */
    private $token;

    /**
     * 绑定普通或授权小程序，沿用 SDK 的令牌管理。
     * @param object $app EasyWeChat 小程序 Application 或兼容 request 的客户端
     * @param string $appKey 当前环境支付密钥，仅调用免签接口时可以为空
     * @param int $env ENV_PRODUCTION 或 ENV_SANDBOX
     * @throws InvalidArgumentException
     */
    public function __construct($app, string $appKey, int $env)
    {
        if (!is_object($app) || !is_callable([$app, 'request']) || !in_array($env, [self::ENV_PRODUCTION, self::ENV_SANDBOX], true)) {
            throw new InvalidArgumentException('请检查小程序客户端和支付环境');
        }
        $this->app = $app;
        $this->key = $appKey;
        $this->env = $env;
    }

    /**
     * 直接使用普通小程序的 access_token，调用方负责刷新。
     * @param string $token 小程序自有令牌
     * @param string $appKey 当前环境支付密钥
     * @param int $env 微信环境
     * @param ClientInterface|object|null $http 可注入兼容 Guzzle 的客户端
     * @return self
     * @throws InvalidArgumentException
     */
    public static function withAccessToken(
        string $token,
        string $appKey,
        int $env,
        ?object $http = null
    ): self {
        if (trim($token) === '') {
            throw new InvalidArgumentException('请提供小程序自有 access_token');
        }
        $client = new self($http ?? new Client(), $appKey, $env);
        $client->token = $token;
        return $client;
    }

    /**
     * 检查必填字符串，不改变调用方提供的内容。
     * @param string ...$values 非空字段
     * @return void
     * @throws InvalidArgumentException
     */
    private function required(string ...$values): void
    {
        foreach ($values as $value) {
            if (trim($value) === '') {
                throw new InvalidArgumentException('请填写接口必填参数');
            }
        }
    }

    /**
     * 发送各方法固定的请求。仅移除可选的 null，保留 false、0 和空数组。
     * @param string $operation 微信接口名
     * @param array $fields 业务参数
     * @param string $sessionKey 当前用户的登录密钥
     * @return array 微信完整响应，含 errcode、errmsg 和所有业务字段
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    private function post(string $operation, array $fields = [], string $sessionKey = ''): array
    {
        $production = VirtualPayProtocol::environment($operation) === 'live';
        if ($production && $this->env !== self::ENV_PRODUCTION) {
            throw new InvalidArgumentException('此接口仅支持正式环境');
        }
        if ($operation === 'cancel_subscribe_contract' && $this->app instanceof AuthorizerApplication) {
            throw new InvalidArgumentException('商家解约不支持代调用，请使用小程序自有凭证');
        }
        $fields = array_filter($fields, static function ($value) {
            return $value !== null;
        });
        if (!$production || $operation === 'submit_subscribe_pay_order') {
            $fields = ['env' => $this->env] + $fields;
        }
        $body = json_encode((object) $fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new InvalidArgumentException('请求数据编码失败');
        }
        $path = '/xpay/' . $operation;
        $options = [
            'query' => VirtualPaySigner::query($operation, $body, $this->key, $sessionKey),
            'headers' => ['Content-Type' => 'application/json'],
            'body' => $body,
            'timeout' => 10,
            'allow_redirects' => false,
        ];
        try {
            if ($this->token !== null) {
                $options['query']['access_token'] = $this->token;
                $response = $this->app->request('POST', 'https://api.weixin.qq.com' . $path, $options);
            } elseif ($this->app instanceof Application) {
                // 不受调用方设置的 response_type 影响。
                $response = (new VirtualPayTransport($this->app))->request($path, 'POST', $options, true);
            } else {
                $response = $this->app->request($path, 'POST', $options);
            }
            if ($response instanceof ResponseInterface) {
                $response = json_decode((string) $response->getBody(), true, 512, JSON_BIGINT_AS_STRING);
            }
        } catch (Throwable $e) {
            $tokenRequest = ($e instanceof RequestException || $e instanceof ConnectException) && in_array($e->getRequest()->getUri()->getPath(), [
                '/cgi-bin/token', '/cgi-bin/component/api_component_token', '/cgi-bin/component/api_authorizer_token',
            ], true);
            if ($tokenRequest || $e instanceof HttpException || $e instanceof EasyWeChatRuntimeException) {
                throw new VirtualPayException('获取微信调用凭证失败', VirtualPayException::CREDENTIAL);
            }
            // 不转发可能包含令牌、签名或请求体的 SDK 异常。
            throw new VirtualPayException('未收到微信响应，请先核对处理结果', VirtualPayException::TRANSPORT);
        }
        if (!is_array($response) || !is_numeric($response['errcode'] ?? null)) {
            throw new VirtualPayException('微信响应异常，请先核对处理结果', VirtualPayException::RESPONSE);
        }
        return $response;
    }
}
