<?php

namespace app\wechat\service\open;

use RuntimeException;
use Throwable;

/** 仅承载可向管理员展示的版本业务错误。 */
class MiniProgramVersionException extends RuntimeException
{
    /**
     * @param int $code 微信错误码
     * @param mixed $message 微信业务说明
     * @return self
     */
    public static function wechat(int $code, $message): self
    {
        $reason = $code === 61003 ? '接口未授权，请核对微信权限' : '微信接口返回错误';
        $text = is_string($message) ? trim($message) : '';
        if ($text !== '' && !preg_match('~https?://|token|secret|ticket|authorization|password|credential~i', $text)) {
            $reason = ($code === 61003 ? $reason . '，' : '') . mb_substr(strip_tags($text), 0, 300);
        }
        return new self("{$reason}（{$code}）", $code);
    }

    /**
     * 底层异常可能包含带凭证的 URL，只记录定位信息。
     * @param string $stage 调用阶段
     * @param string $appid 小程序账号
     * @param Throwable $error 原始异常
     * @return void
     */
    public static function report(string $stage, string $appid, Throwable $error): void
    {
        trace(sprintf(
            '小程序版本 %s %s %s code=%d %s:%d',
            $stage,
            preg_replace('/[^a-zA-Z0-9_-]/', '', $appid),
            get_class($error),
            $error->getCode(),
            basename($error->getFile()),
            $error->getLine()
        ), 'error');
    }
}
