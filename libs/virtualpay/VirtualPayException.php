<?php

namespace app\wechat\libs\virtualpay;

use RuntimeException;

/** 微信虚拟支付传输、凭证或响应解析失败。微信业务错误保留在响应中。 */
class VirtualPayException extends RuntimeException
{
    /** 获取或刷新调用凭证失败。 */
    public const CREDENTIAL = 1;

    /** 连接异常，写操作是否已生效需要另行核对。 */
    public const TRANSPORT = 2;

    /** 未收到符合微信协议的响应。 */
    public const RESPONSE = 3;
}
