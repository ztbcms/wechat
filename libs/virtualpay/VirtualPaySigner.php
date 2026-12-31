<?php

namespace app\wechat\libs\virtualpay;

use InvalidArgumentException;

/** 以实际发送的 JSON 字节计算支付和用户态签名。 */
final class VirtualPaySigner
{
    /**
     * 生成微信签名参数，不包含调用令牌。
     * @param string $operation 接口名，不含 /xpay/ 前缀
     * @param string $body 最终 JSON 请求体
     * @param string $appKey 当前环境支付密钥
     * @param string $sessionKey 对应用户的登录密钥
     * @return array
     * @throws InvalidArgumentException
     */
    public static function query(string $operation, string $body, string $appKey, string $sessionKey = ''): array
    {
        $mode = VirtualPayProtocol::sign($operation);
        if ($mode === 'token') {
            return [];
        }
        if (trim($appKey) === '') {
            throw new InvalidArgumentException('请输入当前环境的 AppKey');
        }
        $query = ['pay_sig' => hash_hmac('sha256', '/xpay/' . $operation . '&' . $body, $appKey)];
        if ($mode === 'session') {
            if (trim($sessionKey) === '') {
                throw new InvalidArgumentException('请输入当前用户的 session_key');
            }
            $query['signature'] = hash_hmac('sha256', $body, $sessionKey);
        }
        return $query;
    }
}
