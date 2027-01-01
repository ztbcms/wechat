<?php

namespace app\wechat\controller\open;

use think\Request;
use think\response\Json;
use app\admin\service\AdminUserService;
use app\admin\service\UserOperateLogService;
use app\common\controller\AdminController;
use app\wechat\model\open\OpenAuthorizer;
use app\wechat\service\open\MiniProgramBatchReleaseService;
use app\wechat\service\open\MiniProgramReleaseCandidates;
use app\wechat\service\OpenService;
use InvalidArgumentException;
use Throwable;

/** 授权小程序批量检查与逐项发布。 */
class MiniProgramBatchReleaseAdmin extends AdminController
{
    /** 后台权限节点。 */
    private const CONTROLLER = 'open.miniprogrambatchreleaseadmin';

    /**
     * @param string $action 当前操作
     * @return bool
     */
    private function allowed(string $action): bool
    {
        $user = AdminUserService::getInstance();
        return $user->hasPermission('wechat', self::CONTROLLER, 'index')
            && ($action === 'index' || $user->hasPermission('wechat', self::CONTROLLER, $action));
    }

    /**
     * @param Request $request 页面请求
     * @return Json|\think\response\View
     */
    public function index(Request $request)
    {
        if (!$request->isGet() || !$this->allowed('index')) {
            return self::returnErrorJson('无权访问', [], 403);
        }
        return view('index', [
            'canRelease' => (int) $this->allowed('release'),
            'today' => date('Y-m-d'),
        ]);
    }

    /**
     * @param Request $request 本地候选名单
     * @return Json
     */
    public function candidates(Request $request): Json
    {
        if (!$request->isPost() || !$this->allowed('candidates')) {
            return self::returnErrorJson('无权读取名单', [], 403);
        }
        try {
            return self::returnSuccessJson(MiniProgramReleaseCandidates::candidates($request->post()));
        } catch (InvalidArgumentException $e) {
            return self::returnErrorJson($e->getMessage());
        } catch (Throwable $e) {
            return self::returnErrorJson('读取授权名单失败，请重试');
        }
    }

    /**
     * @param Request $request 单个 APPID
     * @return Json
     */
    public function check(Request $request): Json
    {
        return $this->handleAccount($request, 'check');
    }

    /**
     * @param Request $request 单个 APPID 和确认快照
     * @return Json
     */
    public function release(Request $request): Json
    {
        return $this->handleAccount($request, 'release');
    }

    /**
     * @param Request $request 当前请求
     * @param string $action 由控制器方法确定，禁止从请求覆盖
     * @return Json
     */
    private function handleAccount(Request $request, string $action): Json
    {
        if (!$request->isPost() || !$this->allowed($action)) {
            return self::returnErrorJson('无权执行该操作', [], 403);
        }
        $input = $request->post('', [], null);
        $appid = $input['authorizer_appid'] ?? null;
        if (!is_string($appid) || trim($appid) === '') {
            return self::returnErrorJson('请提供 APPID');
        }
        if ($action === 'release') {
            foreach (['expected_auditid', 'expected_audit_version', 'expected_release_version'] as $key) {
                if (!is_string($input[$key] ?? null) || ($key !== 'expected_release_version' && !trim($input[$key]))) {
                    return self::returnErrorJson('缺少确认版本，请重新检查');
                }
            }
        }
        try {
            $account = OpenAuthorizer::getByAuthorizerAppid($appid);
            $reason = MiniProgramReleaseCandidates::invalidReason($account);
            if ($reason !== '') {
                $data = $action === 'release'
                    ? ['release_status' => 'skipped', 'reason' => $reason, 'cache_status' => 'not_attempted']
                    : ['check_status' => 'invalid_account', 'can_release' => false, 'check_message' => $reason];
            } else {
                $agency = OpenService::getInstnace()->miniProgramAgency($account->authorizer_appid);
                $service = new MiniProgramBatchReleaseService($agency);
                $data = $action === 'release' ? $service->releaseOne($appid, $input) : $service->checkVersion();
            }
        } catch (Throwable $e) {
            return self::returnErrorJson('账号复查失败，请同步授权信息后重试');
        }
        if ($action === 'release' && $account) {
            $this->logRelease($account, $input, $data);
        }
        return self::returnSuccessJson(['authorizer_appid' => $appid, 'name' => $account->name ?? ''] + $data);
    }

    /**
     * 日志异常不得触发重复提交。
     * @param OpenAuthorizer $account 账号
     * @param array $input 确认快照
     * @param array $data 发布结果
     * @return void
     */
    private function logRelease(OpenAuthorizer $account, array $input, array $data): void
    {
        try {
            $saved = UserOperateLogService::addUserOperateLog([
                'source_type' => 'wechat_batch_release',
                'source' => $account->id,
                'content' => sprintf(
                    '批量发布 %s %s → %s 审核单 %s %s %s 微信码 %s',
                    $account->authorizer_appid,
                    $input['expected_release_version'] ?: '首次',
                    $input['expected_audit_version'],
                    $input['expected_auditid'],
                    $data['release_status'],
                    $data['reason'],
                    $data['wechat_errcode'] ?? '-'
                ),
            ]);
        } catch (Throwable $e) {
            $saved = false;
        }
        if (!$saved) {
            trace('批量发布日志写入失败 ' . $account->authorizer_appid, 'error');
        }
    }
}
