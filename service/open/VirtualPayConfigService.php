<?php

namespace app\wechat\service\open;

use think\facade\Db;
use app\wechat\libs\WechatConfig;
use InvalidArgumentException;

/** 管理每个授权小程序在不同环境下的虚拟支付密钥。 */
class VirtualPayConfigService
{
    /** 配置表，不包含站点表前缀。 */
    public const TABLE = 'wechat_open_virtual_pay_config';

    /**
     * 解析部署密钥，配置缺失时禁止明文回退。
     * @return string
     * @throws InvalidArgumentException
     */
    private static function masterKey(): string
    {
        $key = base64_decode(WechatConfig::get('virtual_pay.master_key', ''), true);
        if (!extension_loaded('sodium') || !$key || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new InvalidArgumentException('请检查服务器 Sodium 扩展及虚拟支付主密钥配置');
        }
        return $key;
    }

    /**
     * 新增或替换单个环境的 AppKey。
     * @param string $appid
     * @param int $env
     * @param string $key
     * @param int $uid
     * @return void
     * @throws InvalidArgumentException
     */
    public static function saveKey(string $appid, int $env, string $key, int $uid): void
    {
        $key = trim($key);
        if ($key === '' || strlen($key) > 1024 || !in_array($env, [0, 1], true)) {
            throw new InvalidArgumentException('请检查环境和 AppKey');
        }
        $master = self::masterKey();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $account = ['authorizer_appid' => $appid, 'env' => $env];
        $data = [
            'key_ciphertext' => base64_encode($nonce . sodium_crypto_secretbox($key, $nonce, $master)),
            'updated_by' => $uid,
            'update_time' => time(),
        ];
        if (Db::name(self::TABLE)->where($account)->find()) {
            Db::name(self::TABLE)->where($account)->update($data);
        } else {
            Db::name(self::TABLE)->insert($account + $data + ['create_time' => time()]);
        }
    }

    /**
     * 返回已配置的环境，不返回密文或密钥片段。
     * @param string $appid
     * @return int[]
     */
    public static function getConfigStatus(string $appid): array
    {
        return array_map('intval', Db::name(self::TABLE)->where('authorizer_appid', $appid)->column('env'));
    }

    /**
     * 仅供服务端支付签名使用。
     * @param string $appid
     * @param int $env
     * @return string
     * @throws InvalidArgumentException
     */
    public static function getSigningKey(string $appid, int $env): string
    {
        $value = Db::name(self::TABLE)->where(['authorizer_appid' => $appid, 'env' => $env])->value('key_ciphertext');
        if (!$value) {
            throw new InvalidArgumentException('请先配置当前环境的 AppKey');
        }
        $master = self::masterKey();
        $raw = base64_decode($value, true);
        $size = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        $key = $raw && strlen($raw) > $size
            ? sodium_crypto_secretbox_open(substr($raw, $size), substr($raw, 0, $size), $master)
            : false;
        if ($key === false) {
            throw new InvalidArgumentException('无法读取 AppKey，请核对服务器主密钥');
        }
        return $key;
    }
}
