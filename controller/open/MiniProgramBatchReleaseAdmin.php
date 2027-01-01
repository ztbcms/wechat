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
use app\wechat\service\open\MiniProgramVersionException;
use app\wechat\service\OpenService;
use InvalidArgumentException;
use Throwable;

/** 授权小程序批量检查与逐项发布。 */
class MiniProgramBatchReleaseAdmin extends AdminController
{
    /** 后台权限节点。 */
    private const CONTROLLER = 'open.miniprogrambatchreleaseadmin';

    /**
     * 查看、名单和版本检查共用 index 权限，由 AdminAuth 校验当前动作。
     * @param Request $request 工作台请求
     * @return Json|\think\response\View
     */
    public function index(Request $request)
    {
        $action = $request->get('_action', '');
        if ($action === '' && $request->isGet()) {
            return view('index', [
                'canRelease' => (int) AdminUserService::getInstance()->hasPermission('wechat', self::CONTROLLER, 'release'),
                'today' => date('Y-m-d'),
            ]);
        }
        if (!$request->isPost()) {
            return self::returnErrorJson('请使用 POST 请求查询名单或检查版本');
        }
        if ($action === 'check') {
            return $this->handleAccount($request, 'check');
        }
        if ($action !== 'candidates') {
            return self::returnErrorJson('未知查询操作');
        }
        try {
            return self::returnSuccessJson(MiniProgramReleaseCandidates::candidates($request->post()));
        } catch (InvalidArgumentException $e) {
            return self::returnErrorJson($e->getMessage());
        } catch (Throwable $e) {
            MiniProgramVersionException::report('candidates', '', $e);
            return self::returnErrorJson('读取授权名单失败，请重试');
        }
    }

    /**
     * @param Request $request 单个 APPID 和确认快照
     * @return Json
     */
    public function release(Request $request): Json
    {
        if (!$request->isPost()) {
            return self::returnErrorJson('请使用 POST 请求发布');
        }
        if (!AdminUserService::getInstance()->hasPermission('wechat', self::CONTROLLER, 'index')) {
            return self::returnErrorJson('无权访问批量发布工作台', [], 403);
        }
        return $this->handleAccount($request, 'release');
    }

    /**
     * @param Request $request 当前请求
     * @param string $action 由控制器方法确定，禁止从请求覆盖
     * @return Json
     */
    private function handleAccount(Request $request, string $action): Json
    {
        $input = $request->post('', [], null);
        $appid = is_string($input['authorizer_appid'] ?? null) ? trim($input['authorizer_appid']) : '';
        if ($appid === '') {
            return self::returnErrorJson('请提供 APPID');
        }
        if ($action === 'release') {
            foreach (['expected_auditid', 'expected_audit_version', 'expected_release_version'] as $key) {
                if (!is_string($input[$key] ?? null) || ($key !== 'expected_release_version' && trim($input[$key]) === '')) {
                    return self::returnErrorJson('缺少确认版本，请重新检查');
                }
            }
        }
        $stage = 'account';
        try {
            $account = OpenAuthorizer::getByAuthorizerAppid($appid);
            $reason = MiniProgramReleaseCandidates::invalidReason($account);
            if ($reason !== '') {
                $data = $action === 'release'
                    ? ['release_status' => 'skipped', 'reason' => $reason, 'cache_status' => 'not_attempted']
                    : ['check_status' => 'invalid_account', 'can_release' => false, 'check_message' => $reason];
            } else {
                $stage = 'init_client';
                $agency = OpenService::getInstnace()->miniProgramAgency($account->authorizer_appid);
                $service = new MiniProgramBatchReleaseService($agency);
                $stage = $action;
                $data = $action === 'release' ? $service->releaseOne($appid, $input) : $service->checkVersion($appid);
            }
        } catch (Throwable $e) {
            MiniProgramVersionException::report($stage, $appid, $e);
            if ($stage !== 'release') {
                return self::returnErrorJson('账号或微信服务异常，请稍后重试');
            }
            $data = ['release_status' => 'unknown', 'reason' => '发布结果异常，请复查线上版本'];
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
                    $input['expected_release_version'] === '' ? '首次' : $input['expected_release_version'],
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
