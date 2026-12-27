<?php

namespace app\wechat\service\open;

use app\wechat\service\OpenService;
use EasyWeChat\Kernel\Exceptions\HttpException;
use EasyWeChat\Kernel\Exceptions\RuntimeException as EasyWeChatRuntimeException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** 微信虚拟支付签名接口。 */
class VirtualPayClient
{
    /** @var object EasyWeChat 授权小程序客户端 */
    private $app;

    /** @var string 当前环境的虚拟支付 AppKey */
    private $key;

    /** @var int 微信环境 */
    private $env;

    /**
     * 使用现有第三方平台的授权凭证。
     * @param string $appid
     * @param int $env
     * @return self
     * @throws RuntimeException
     */
    public static function forAccount(string $appid, int $env): self
    {
        $key = VirtualPayConfigService::getSigningKey($appid, $env);
        $app = OpenService::getInstnace()->miniProgramAgency($appid)->getApp();
        $app->config->set('http.log_template', 'Virtual payment {method} {code}');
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
        $this->app = $app;
        $this->key = $key;
        $this->env = $env;
    }

    /**
     * 对实际发送的 JSON 字节签名，由授权客户端注入 access_token。
     * @param string $path
     * @param array $data
     * @return array
     * @throws RuntimeException
     */
    private function requestSigned(string $path, array $data = []): array
    {
        $body = json_encode(['env' => $this->env] + $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new RuntimeException('请求数据编码失败');
        }
        $signature = hash_hmac('sha256', $path . '&' . $body, $this->key);
        try {
            $response = $this->app->request($path, 'POST', [
                'query' => ['pay_sig' => $signature],
                'headers' => ['Content-Type' => 'application/json'],
                'body' => $body,
                'timeout' => 10,
            ]);
        } catch (Throwable $e) {
            // SDK 获取或刷新凭证时可能返回业务错误，也可能在令牌接口上超时。
            $tokenRequest = ($e instanceof ConnectException || $e instanceof RequestException)
                && in_array($e->getRequest()->getUri()->getPath(), [
                    '/cgi-bin/component/api_component_token',
                    '/cgi-bin/component/api_authorizer_token',
                ], true);
            if ($tokenRequest || $e instanceof HttpException || $e instanceof EasyWeChatRuntimeException) {
                throw new VirtualPayCredentialException('获取微信授权凭证失败，请检查第三方平台 Ticket 和小程序授权');
            }
            // SDK 异常可能包含带签名的完整 URL，不向页面或操作日志传递。
            throw new RuntimeException('未收到微信响应，请重新查询');
        }
        if (!is_array($response) || !isset($response['errcode']) || !is_numeric($response['errcode'])) {
            throw new RuntimeException('微信响应异常，请重新查询');
        }
        return $response;
    }

    /**
     * 启动上传。
     * @param array $item
     * @return array
     * @throws RuntimeException
     */
    public function startUpload(array $item): array
    {
        return $this->requestSigned('/xpay/start_upload_goods', ['upload_item' => [[
            'id' => $item['goods_id'],
            'name' => $item['name'],
            'price' => (int) $item['price_fen'],
            'remark' => $item['remark'],
            'item_url' => $item['item_url'],
        ]]]);
    }

    /**
     * 查询当前上传任务。
     * @return array
     * @throws RuntimeException
     */
    public function queryUpload(): array
    {
        return $this->requestSigned('/xpay/query_upload_goods');
    }

    /**
     * 发布开发版本中的道具。
     * @param string $id
     * @return array
     * @throws RuntimeException
     */
    public function startPublish(string $id): array
    {
        return $this->requestSigned('/xpay/start_publish_goods', ['publish_item' => [['id' => $id]]]);
    }

    /**
     * 查询当前发布任务。
     * @return array
     * @throws RuntimeException
     */
    public function queryPublish(): array
    {
        return $this->requestSigned('/xpay/query_publish_goods');
    }

    /**
     * 查询支付单或退款单。
     * @param array $data
     * @return array
     * @throws RuntimeException
     */
    public function queryOrder(array $data): array
    {
        $response = $this->requestSigned('/xpay/query_order', $data);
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
        return $this->requestSigned('/xpay/refund_order', $data);
    }
}
