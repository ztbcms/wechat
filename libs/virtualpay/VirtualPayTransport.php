<?php

namespace app\wechat\libs\virtualpay;

use Closure;
use EasyWeChat\Kernel\BaseClient;
use GuzzleHttp\MessageFormatter;
use GuzzleHttp\Middleware;
use Psr\Log\LogLevel;

/** 沿用 EasyWeChat 的令牌和重试中间件，支付请求不记录 URL 和正文。 */
final class VirtualPayTransport extends BaseClient
{
    /**
     * 只限制本客户端的日志，不修改宿主应用的日志配置。
     * @return Closure
     */
    protected function logMiddleware(): Closure
    {
        $formatter = new MessageFormatter('Virtual payment {method} {code}');
        return Middleware::log($this->app['logger'], $formatter, LogLevel::DEBUG);
    }
}
