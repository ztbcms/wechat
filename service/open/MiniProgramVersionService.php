<?php

namespace app\wechat\service\open;

use app\common\service\kv\KV;
use app\wechat\libs\open\CacheKeyBuilder;
use Throwable;

/** 单个版本页与批量检查共用的微信实时版本查询。 */
class MiniProgramVersionService
{
    /** @var MiniProgramAgency 当前授权账号客户端 */
    private $agency;

    /**
     * @param MiniProgramAgency $agency 授权账号客户端
     */
    public function __construct(MiniProgramAgency $agency)
    {
        $this->agency = $agency;
    }

    /**
     * 兼容微信返回的整数及整数字符串，不把空值或 false 转为成功。
     * @param mixed $value 微信错误码
     * @return int|null
     */
    public static function errorCode($value): ?int
    {
        if (is_int($value) || (is_string($value) && (string) (int) $value === $value)) {
            return (int) $value;
        }
        return null;
    }

    /**
     * 只接受可识别的微信响应，避免把空响应视为无线上版本。
     * @param mixed $response
     * @return array
     * @throws MiniProgramVersionException
     */
    private function response($response): array
    {
        if (!is_array($response) || !$response) {
            throw new MiniProgramVersionException('微信查询响应为空或格式异常');
        }
        foreach (['errcode' => 'errmsg', 'ret' => 'err_msg'] as $key => $message) {
            if (!array_key_exists($key, $response)) {
                continue;
            }
            $code = self::errorCode($response[$key]);
            if ($code === null) {
                throw new MiniProgramVersionException('微信响应错误码异常');
            }
            if ($code !== 0) {
                throw MiniProgramVersionException::wechat($code, $response[$message] ?? '');
            }
        }
        return $response;
    }

    /**
     * 批量检查不查服务状态，不覆盖完整缓存。
     * @return array
     * @throws MiniProgramVersionException
     */
    public function getReleaseAndAuditInfo(): array
    {
        $versions = $this->response($this->agency->getVersionInfo());
        if (!isset($versions['release_info']) && !isset($versions['exp_info']['exp_version'])
            && !isset($versions['errcode'])) {
            throw new MiniProgramVersionException('版本响应异常');
        }
        $audit = $this->agency->getLatestAuditStatus();
        return [
            'versions' => $versions,
            'audit' => self::errorCode($audit['errcode'] ?? null) === 85058 ? null : $this->response($audit),
        ];
    }

    /**
     * @param mixed $time 可缺省的微信时间戳
     * @return string
     */
    private function formatTime($time): string
    {
        return is_numeric($time) && $time > 0 ? date('Y-m-d H:i', (int) $time) : '—';
    }

    /**
     * 保留版本管理页原有字段和时间格式。
     * @return array
     * @throws MiniProgramVersionException
     */
    public function getVersionInfo(): array
    {
        $data = $this->getReleaseAndAuditInfo();
        $result = ['exp_info' => null, 'release_info' => null, 'audit_info' => null];
        foreach (['exp', 'release'] as $prefix) {
            $key = $prefix . '_info';
            $item = $data['versions'][$key] ?? null;
            if ($item === null) {
                continue;
            }
            if (!isset($item[$prefix . '_version'])) {
                throw new MiniProgramVersionException('版本信息不完整');
            }
            $result[$key] = [
                'time' => $this->formatTime($item[$prefix . '_time'] ?? null),
                'version' => $item[$prefix . '_version'],
                'desc' => $item[$prefix . '_desc'] ?? '',
            ];
        }
        if ($result['release_info']) {
            $visit = $this->response($this->agency->getVisitStatus());
            if (!isset($visit['status'])) {
                throw new MiniProgramVersionException('服务状态缺失');
            }
            $result['release_info']['visit_status'] = $visit['status'];
        }
        $audit = $data['audit'];
        if ($audit !== null) {
            if (!isset($audit['auditid'], $audit['status'], $audit['user_version'])) {
                throw new MiniProgramVersionException('审核信息不完整');
            }
            $result['audit_info'] = [
                'auditid' => $audit['auditid'],
                'status' => $audit['status'],
                'reason' => $audit['reason'] ?? '',
                'screenshot' => $audit['screenshot'] ?? '',
                'user_version' => $audit['user_version'],
                'user_desc' => $audit['user_desc'] ?? '',
                'submit_audit_time' => $this->formatTime($audit['submit_audit_time'] ?? null),
            ];
        }
        return $result;
    }

    /**
     * 单个版本页允许缓存写入失败时仍查看实时数据。
     * @param string $appid 授权账号
     * @param bool $requireWrite 是否向调用方报告缓存失败
     * @return array
     * @throws MiniProgramVersionException
     */
    public function refreshVersionCache(string $appid, bool $requireWrite = true): array
    {
        $info = $this->getVersionInfo();
        $json = json_encode($info);
        try {
            $saved = $json !== false && KV::setKv(CacheKeyBuilder::makeVersionInfo($appid), $json);
        } catch (Throwable $e) {
            MiniProgramVersionException::report('write_cache', $appid, $e);
            $saved = false;
        }
        if (!$saved && $requireWrite) {
            throw new MiniProgramVersionException('版本缓存写入失败');
        }
        return $info;
    }
}
