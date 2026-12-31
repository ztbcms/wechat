<?php

namespace app\wechat\controller\open;

use think\facade\Db;
use think\Request;
use think\response\Json;
use app\admin\service\AdminUserService;
use app\admin\service\UserOperateLogService;
use app\common\controller\AdminController;
use app\wechat\model\open\OpenAuthorizer;
use app\wechat\service\open\VirtualPayConfigService;
use app\wechat\service\open\VirtualPayLiveService;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** 授权小程序虚拟支付，各操作由 AdminAuth 分别鉴权。 */
class Xpay extends AdminController
{
    /**
     * 虚拟支付运营权限入口，实际操作仍按接口单独鉴权。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function live(Request $request)
    {
        return $this->workbench($request);
    }

    /**
     * 订单查询权限入口，实际操作仍按接口单独鉴权。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function query(Request $request)
    {
        return $this->workbench($request);
    }

    /**
     * 查看道具进度权限入口，实际操作仍按接口单独鉴权。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function index(Request $request)
    {
        return $this->workbench($request);
    }

    /**
     * 统一工作台。仅从服务端读取对应小程序和环境的支付密钥。
     * @param Request $request
     * @return Json|\think\response\View
     */
    private function workbench(Request $request)
    {
        if ($request->isGet() && !$request->get('data')) {
            return view('live');
        }
        try {
            $appid = $request->isGet() ? $request->get('authorizer_appid') : $request->post('authorizer_appid');
            $account = $this->account($appid);
            $user = AdminUserService::getInstance();
            $permissions = [];
            foreach (['live', 'index', 'upload', 'publish', 'query', 'refund', 'configure'] as $action) {
                $permissions[$action] = $user->hasPermission('wechat', 'open.xpay', $action);
            }
            $permissions['upload'] = $permissions['index'] && $permissions['upload'];
            $permissions['publish'] = $permissions['index'] && $permissions['publish'];
            $permissions['refund'] = $permissions['query'] && $permissions['refund'];
            if ($request->isGet()) {
                return self::returnSuccessJson([
                    'name' => $account->name,
                    'configured' => VirtualPayConfigService::getConfigStatus($appid),
                    'authorized' => $this->hasScope($account),
                    'permissions' => $permissions,
                    'rules' => array_map(static function (array $api): array {
                        return array_intersect_key($api, array_flip(['permission', 'environment', 'write', 'sign']));
                    }, VirtualPayLiveService::catalog()),
                ])->header(['Cache-Control' => 'no-store']);
            }
            if (!$request->isPost()) {
                return self::returnErrorJson('请求方式错误');
            }
            $operation = $request->post('operation');
            $api = VirtualPayLiveService::definition(is_string($operation) ? $operation : '');
            if (empty($permissions[$api['permission']])) {
                return self::returnErrorJson('缺少该操作权限', [], 403);
            }
            $env = $this->environment($request->post('env'));
            $direct = $operation === 'cancel_subscribe_contract';
            if (!$direct && !$this->hasScope($account)) {
                return self::returnErrorJson('缺少虚拟支付权限集 157');
            }
            if ($api['write'] && $request->post('confirmed') !== $operation) {
                return self::returnErrorJson('请先确认本次操作');
            }
            $input = $request->post('fields', []);
            $session = $request->post('session_key', '', null);
            $token = $request->post('access_token', '', null);
            if (!is_array($input) || !is_string($session) || !is_string($token)) {
                return self::returnErrorJson('参数格式错误');
            }
            if ($api['sign'] === 'session' && ($input['openid'] ?? '') !== $request->post('session_user')) {
                return self::returnErrorJson('当前用户与临时登录凭证不匹配，请重新配置');
            }
            $result = VirtualPayLiveService::request(
                $appid,
                $env,
                $operation,
                $input,
                $api['sign'] === 'token' ? '' : VirtualPayConfigService::getSigningKey($appid, $env),
                trim($session),
                trim($token)
            );
            return self::returnSuccessJson($result)->header(['Cache-Control' => 'no-store']);
        } catch (InvalidArgumentException $e) {
            return self::returnErrorJson($e->getMessage());
        } catch (Throwable $e) {
            if ($request->isGet()) {
                return self::returnErrorJson('工作台加载失败，请检查小程序授权及虚拟支付配置表');
            }
            return self::returnErrorJson('未能确认结果，请检查授权或网络。资金操作请先查询状态，勿重复提交。');
        }
    }

    /**
     * 保存或替换当前环境的 AppKey，旧配置入口也使用同一工作台。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function configure(Request $request)
    {
        if ($request->isGet()) {
            return $this->workbench($request);
        }
        if (!$request->isPost()) {
            return self::returnErrorJson('请求方式错误');
        }
        $user = AdminUserService::getInstance();
        if (!$user->hasPermission('wechat', 'open.xpay', 'configure')) {
            return self::returnErrorJson('缺少基础配置权限', [], 403);
        }
        try {
            $appid = $this->account($request->post('authorizer_appid'))->authorizer_appid;
            $env = $this->environment($request->post('env'));
            $key = $request->post('virtual_pay_key', '', null);
            $uid = $user->getInfo()['id'];
            Db::transaction(function () use ($appid, $env, $key, $uid) {
                VirtualPayConfigService::saveKey($appid, $env, is_string($key) ? $key : '', $uid);
                if (!UserOperateLogService::addUserOperateLog([
                    'source_type' => 'wechat_xpay',
                    'source' => 0,
                    'content' => "虚拟支付 更新 AppKey，小程序 {$appid}，环境 {$env}",
                ])) {
                    throw new RuntimeException('写入操作日志失败');
                }
            });
            return self::returnSuccessJson(['env' => $env]);
        } catch (InvalidArgumentException $e) {
            return self::returnErrorJson($e->getMessage());
        } catch (Throwable $e) {
            return self::returnErrorJson('保存失败，请检查配置表及操作日志');
        }
    }

    /**
     * 核对授权账号，不接受公众号或取消授权的小程序。
     * @param mixed $appid
     * @return OpenAuthorizer
     * @throws InvalidArgumentException
     */
    private function account($appid): OpenAuthorizer
    {
        $account = is_string($appid) ? OpenAuthorizer::getByAuthorizerAppid($appid) : null;
        if (!$account || (int) $account->account_type !== OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM
            || (int) $account->authorization_status !== OpenAuthorizer::AUTHORIZATION_STATUS_YES) {
            throw new InvalidArgumentException('请选择授权中的小程序');
        }
        return $account;
    }

    /**
     * 微信虚拟支付第三方代调用权限集。
     * @param OpenAuthorizer $account
     * @return bool
     */
    private function hasScope(OpenAuthorizer $account): bool
    {
        foreach ($account->authorization_info['func_info'] ?? [] as $scope) {
            if ((int) ($scope['funcscope_category']['id'] ?? 0) === 157) {
                return true;
            }
        }
        return false;
    }

    /**
     * 缺失环境时不得默认发往正式环境。
     * @param mixed $env
     * @return int
     * @throws InvalidArgumentException
     */
    private function environment($env): int
    {
        if (!in_array($env, ['0', '1', 0, 1], true)) {
            throw new InvalidArgumentException('请选择正式或沙箱环境');
        }
        return (int) $env;
    }
}
