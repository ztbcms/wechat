<?php

namespace app\wechat\service\open;

use app\common\service\kv\KV;
use app\wechat\libs\open\CacheKeyBuilder;
use app\wechat\libs\utils\RequestUtils;
use RuntimeException;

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
     * 只接受可识别的微信响应，避免把空响应视为无线上版本。
     * @param mixed $response
     * @return array
     * @throws RuntimeException
     */
    private function response($response): array
    {
        if (!is_array($response) || !$response || !RequestUtils::isRquestSuccessed($response)
            || (array_key_exists('errcode', $response) && !in_array($response['errcode'], [0, '0'], true))) {
            $code = is_array($response) ? (int) ($response['errcode'] ?? 0) : 0;
            throw new RuntimeException('微信查询失败', $code);
        }
        return $response;
    }

    /**
     * 批量检查不查服务状态，不覆盖完整缓存。
     * @return array
     * @throws RuntimeException
     */
    public function getReleaseAndAuditInfo(): array
    {
        $versions = $this->response($this->agency->getVersionInfo());
        if (!isset($versions['release_info']) && !isset($versions['exp_info'])
            && !in_array($versions['errcode'] ?? null, [0, '0'], true)) {
            throw new RuntimeException('版本响应异常');
        }
        $audit = $this->agency->getLatestAuditStatus();
        return [
            'versions' => $versions,
            'audit' => (string) ($audit['errcode'] ?? '') === '85058' ? null : $this->response($audit),
        ];
    }

    /**
     * 保留版本管理页原有字段和时间格式。
     * @return array
     * @throws RuntimeException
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
            if (!isset($item[$prefix . '_time'], $item[$prefix . '_version'])) {
                throw new RuntimeException('版本信息不完整');
            }
            $result[$key] = [
                'time' => date('Y-m-d H:i', $item[$prefix . '_time']),
                'version' => $item[$prefix . '_version'],
                'desc' => $item[$prefix . '_desc'] ?? '',
            ];
        }
        if ($result['release_info']) {
            $visit = $this->response($this->agency->getVisitStatus());
            if (!isset($visit['status'])) {
                throw new RuntimeException('服务状态缺失');
            }
            $result['release_info']['visit_status'] = $visit['status'];
        }
        $audit = $data['audit'];
        if ($audit !== null) {
            if (!isset($audit['auditid'], $audit['status'], $audit['user_version'], $audit['submit_audit_time'])) {
                throw new RuntimeException('审核信息不完整');
            }
            $result['audit_info'] = [
                'auditid' => $audit['auditid'],
                'status' => $audit['status'],
                'reason' => $audit['reason'] ?? '',
                'screenshot' => $audit['screenshot'] ?? '',
                'user_version' => $audit['user_version'],
                'user_desc' => $audit['user_desc'] ?? '',
                'submit_audit_time' => date('Y-m-d H:i', $audit['submit_audit_time']),
            ];
        }
        return $result;
    }

    /**
     * 单个版本页允许缓存写入失败时仍查看实时数据。
     * @param string $appid 授权账号
     * @param bool $requireWrite 是否向调用方报告缓存失败
     * @return array
     * @throws RuntimeException
     */
    public function refreshVersionCache(string $appid, bool $requireWrite = true): array
    {
        $info = $this->getVersionInfo();
        $json = json_encode($info);
        try {
            $saved = $json !== false && KV::setKv(CacheKeyBuilder::makeVersionInfo($appid), $json);
        } catch (\Throwable $e) {
            $saved = false;
        }
        if (!$saved && $requireWrite) {
            throw new RuntimeException('版本缓存写入失败');
        }
        return $info;
    }
}
