<?php

namespace app\wechat\service\open;

use think\facade\Db;
use InvalidArgumentException;

/** 管理每个授权小程序在不同环境下的虚拟支付密钥。 */
class VirtualPayConfigService
{
    /** 配置表，不包含站点表前缀。 */
    public const TABLE = 'wechat_open_virtual_pay_config';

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
        $account = ['authorizer_appid' => $appid, 'env' => $env];
        $data = [
            'app_key' => $key,
            'updated_by' => $uid,
            'update_time' => time(),
        ];
        if (Db::name(self::TABLE)->where($account)->value('id')) {
            Db::name(self::TABLE)->where($account)->update($data);
        } else {
            Db::name(self::TABLE)->insert($account + $data + ['create_time' => time()]);
        }
    }

    /**
     * 返回已配置的环境，不返回 AppKey。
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
        $value = Db::name(self::TABLE)->where(['authorizer_appid' => $appid, 'env' => $env])->value('app_key');
        if (!is_string($value) || $value === '') {
            throw new InvalidArgumentException('请先配置当前环境的 AppKey');
        }
        return $value;
    }
}
