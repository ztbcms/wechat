<?php

namespace app\wechat\service\open;

use Throwable;

/** 每次只处理一个已校验授权的小程序。 */
class MiniProgramBatchReleaseService
{
    /** @var MiniProgramAgency 微信发布客户端 */
    private $agency;

    /** @var MiniProgramVersionService 实时版本查询 */
    private $versions;

    /**
     * @param MiniProgramAgency $agency 当前账号客户端
     * @param MiniProgramVersionService|null $versions 版本服务
     */
    public function __construct(MiniProgramAgency $agency, ?MiniProgramVersionService $versions = null)
    {
        $this->agency = $agency;
        $this->versions = $versions ?: new MiniProgramVersionService($agency);
    }

    /**
     * @param array $versions 微信版本响应
     * @param array|null $audit 最新审核单
     * @return array
     */
    public static function evaluateReleaseEligibility(array $versions, ?array $audit): array
    {
        $online = $versions['release_info']['release_version'] ?? null;
        $target = $audit['user_version'] ?? null;
        $id = $audit['auditid'] ?? null;
        $status = $audit['status'] ?? null;
        $status = (is_int($status) || is_string($status)) && ctype_digit((string) $status) ? (int) $status : null;
        $id = is_int($id) || is_string($id) ? (string) $id : '';
        $states = [
            1 => ['rejected', '审核被拒'],
            2 => ['reviewing', '审核中'],
            3 => ['withdrawn', '已撤回'],
            4 => ['delayed', '审核延后'],
        ];
        if ($audit === null) {
            $decision = ['no_audit', '暂无审核版本'];
        } elseif ($status === null) {
            $decision = ['query_failed', '审核状态异常'];
        } elseif ($status !== 0) {
            $decision = $states[$status] ?? ['other_status', '未知审核状态'];
        } elseif (trim($id) === '' || !is_string($target) || trim($target) === '') {
            $decision = ['incomplete', '审核信息不完整'];
        } elseif (!array_key_exists('release_info', $versions)) {
            $decision = ['first_release', '首次发布'];
        } elseif (!is_string($online) || trim($online) === '') {
            $decision = ['incomplete', '线上版本信息不完整'];
        } else {
            $decision = $online === $target ? ['same_version', '版本一致'] : ['ready', '可发布'];
        }
        return [
            'release_version' => is_string($online) ? $online : null,
            'audit_version' => is_string($target) ? $target : null,
            'auditid' => $id === '' ? null : $id,
            'audit_status' => $status,
            'audit_desc' => $audit['user_desc'] ?? '',
            'submit_audit_time' => $audit['submit_audit_time'] ?? null,
            'check_status' => $decision[0],
            'check_message' => $decision[1],
            'can_release' => in_array($decision[0], ['ready', 'first_release'], true),
        ];
    }

    /**
     * @param string $appid 日志关联账号
     * @return array 实时预检结果
     */
    public function checkVersion(string $appid): array
    {
        try {
            $data = $this->versions->getReleaseAndAuditInfo();
            return self::evaluateReleaseEligibility($data['versions'], $data['audit']);
        } catch (Throwable $e) {
            $business = $e instanceof MiniProgramVersionException;
            if (!$business) {
                MiniProgramVersionException::report('check_version', $appid, $e);
            }
            return [
                'check_status' => 'query_failed',
                'check_message' => $business ? $e->getMessage() : '版本查询异常，请稍后重试',
                'wechat_errcode' => $business && $e->getCode() ? $e->getCode() : null,
                'can_release' => false,
            ];
        }
    }

    /**
     * 发布接口无法指定审核单，必须紧邻发布重新核对快照。
     * @param string $appid 已校验的授权账号
     * @param array $expected 管理员确认的版本及审核单
     * @return array
     */
    public function releaseOne(string $appid, array $expected): array
    {
        $check = $this->checkVersion($appid);
        $result = [
            'authorizer_appid' => $appid,
            'release_status' => 'skipped',
            'reason' => $check['check_message'],
            'wechat_errcode' => $check['wechat_errcode'] ?? null,
            'cache_status' => 'not_attempted',
            'observed_release_version' => $check['release_version'] ?? null,
        ];
        if (!$check['can_release']) {
            if (in_array($check['check_status'], ['query_failed', 'incomplete'], true)) {
                $result['release_status'] = 'check_failed';
            }
            return $result;
        }
        foreach (['auditid', 'audit_version', 'release_version'] as $key) {
            if (($expected['expected_' . $key] ?? null) !== (string) $check[$key]) {
                $result['reason'] = '审核单或版本已变更，请重新检查';
                return $result;
            }
        }
        $result['release_status'] = 'unknown';
        $result['reason'] = '未确认发布结果，请复查线上版本';
        try {
            $response = $this->agency->release();
        } catch (Throwable $e) {
            MiniProgramVersionException::report('release', $appid, $e);
            return $result;
        }
        $code = MiniProgramVersionService::errorCode($response['errcode'] ?? null);
        if ($code === null) {
            return $result;
        }
        $result['wechat_errcode'] = $code;
        if ($code !== 0) {
            $result['release_status'] = 'failed';
            $result['reason'] = MiniProgramVersionException::wechat($code, $response['errmsg'] ?? '')->getMessage();
            return $result;
        }
        $result['release_status'] = 'success';
        $result['observed_release_version'] = null;
        try {
            $info = $this->versions->refreshVersionCache($appid);
            $online = $info['release_info']['version'] ?? null;
            $result['observed_release_version'] = $online;
            $updated = $online === $check['audit_version'];
            $result['cache_status'] = $updated ? 'updated' : 'pending';
            $result['reason'] = $updated ? '线上版本已更新' : '已提交，线上版本待刷新';
        } catch (Throwable $e) {
            MiniProgramVersionException::report('refresh_cache', $appid, $e);
            $result['cache_status'] = 'failed';
            $result['reason'] = '发布成功，缓存刷新失败';
        }
        return $result;
    }
}
