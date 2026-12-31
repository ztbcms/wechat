<?php

namespace app\wechat\controller\open;

use think\facade\Db;
use think\Request;
use think\response\Json;
use app\admin\service\AdminUserService;
use app\admin\service\UserOperateLogService;
use app\common\controller\AdminController;
use app\wechat\model\open\OpenAuthorizer;
use app\wechat\service\open\VirtualPayBatchService;
use app\wechat\service\open\VirtualPayClient;
use app\wechat\service\open\VirtualPayConfigService;
use app\wechat\service\open\VirtualPayLiveService;
use app\wechat\service\open\VirtualPayOrderService;
use GuzzleHttp\Client;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** 授权小程序虚拟支付，各操作由 AdminAuth 分别鉴权。 */
class Xpay extends AdminController
{
    /**
     * 虚拟支付实时工具。沿用后台账号、权限和微信授权，不读写虚拟支付表。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function live(Request $request)
    {
        if ($request->isGet() && !$request->get('data')) {
            return view('live');
        }
        try {
            $appid = $request->isGet() ? $request->get('authorizer_appid') : $request->post('authorizer_appid');
            $account = $this->account($appid);
            $user = AdminUserService::getInstance();
            $permissions = ['live' => true];
            foreach (['index', 'upload', 'publish', 'query', 'refund'] as $action) {
                $permissions[$action] = $user->hasPermission('wechat', 'open.xpay', $action);
            }
            $permissions['refund'] = $permissions['query'] && $permissions['refund'];
            if ($request->isGet()) {
                return self::returnSuccessJson([
                    'name' => $account->name,
                    'authorized' => $this->hasScope($account),
                    'permissions' => $permissions,
                    'rules' => array_map(static function (array $api): array {
                        return array_intersect_key($api, array_flip(['permission', 'environment', 'write', 'sign']));
                    }, VirtualPayLiveService::catalog()),
                ]);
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
            $key = $request->post('virtual_pay_key', '', null);
            $session = $request->post('session_key', '', null);
            $token = $request->post('access_token', '', null);
            if (!is_array($input) || !is_string($key) || !is_string($session) || !is_string($token)) {
                return self::returnErrorJson('参数格式错误');
            }
            if ($api['sign'] === 'session' && ($input['openid'] ?? '') !== $request->post('session_user')) {
                return self::returnErrorJson('当前用户与临时登录凭证不匹配，请重新配置');
            }
            $client = $direct ? new VirtualPayClient(new Client(), trim($key), $env)
                : VirtualPayClient::forAccount($appid, $env, trim($key));
            $result = $client->live($operation, $input, trim($session), trim($token));
            return self::returnSuccessJson($result)->header(['Cache-Control' => 'no-store']);
        } catch (InvalidArgumentException $e) {
            return self::returnErrorJson($e->getMessage());
        } catch (Throwable $e) {
            return self::returnErrorJson('未能确认结果，请检查授权或网络。资金操作请先查询状态，勿重复提交。');
        }
    }

    /**
     * 仅查看当前账号的本地记录，不推进任务。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function index(Request $request)
    {
        return $this->page($request, true);
    }

    /**
     * 查询权限可独立进入订单页，无需查看道具。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function query(Request $request)
    {
        return $request->isGet() ? $this->page($request, false) : $this->orderAction($request, false);
    }

    /**
     * 发起资金退款，另由 AdminAuth 校验退款节点。
     * @param Request $request
     * @return Json
     */
    public function refund(Request $request): Json
    {
        if (!AdminUserService::getInstance()->hasPermission('wechat', 'open.xpay', 'query')) {
            return self::returnErrorJson('缺少订单查询权限', [], 403);
        }
        return $this->orderAction($request, true);
    }

    /**
     * 核对账号、环境和微信授权，审计只记操作范围。
     * @param Request $request
     * @param bool $refund
     * @return Json
     */
    private function orderAction(Request $request, bool $refund): Json
    {
        if (!$request->isPost()) {
            return self::returnErrorJson('请求方式错误');
        }
        try {
            $account = $this->account($request->post('authorizer_appid'));
            $appid = $account->authorizer_appid;
            $env = $this->environment($request->post('env'));
            if (!$this->hasScope($account)) {
                return self::returnErrorJson('缺少虚拟支付权限集 157');
            }
            $service = new VirtualPayOrderService(VirtualPayClient::forAccount($appid, $env));
            $label = $refund ? '请求退款' : '查询订单';
            UserOperateLogService::addUserOperateLog([
                'source_type' => 'wechat_xpay',
                'content' => "虚拟支付 {$label}，小程序 {$appid}，环境 {$env}",
            ]);
            $input = $request->post();
            $result = $refund ? $service->refundOrder($input) : $service->queryOrder($input);
            return self::returnSuccessJson($result);
        } catch (InvalidArgumentException $e) {
            return self::returnErrorJson($e->getMessage());
        } catch (Throwable $e) {
            return self::returnErrorJson('查单失败，请检查授权、网络和配置后重新查询');
        }
    }

    /**
     * 加载页面及当前入口允许访问的数据。
     * @param Request $request
     * @param bool $goods
     * @return Json|\think\response\View
     */
    private function page(Request $request, bool $goods)
    {
        if (!$request->isGet()) {
            return self::returnErrorJson('请求方式错误');
        }
        if (!$request->get('data')) {
            return view('index', ['xpayEntry' => $goods ? 'index' : 'query']);
        }
        try {
            $account = $this->account($request->get('authorizer_appid'));
            $appid = $account->authorizer_appid;
            $env = $this->environment($request->get('env'));
            $permissions = ['goods' => $goods];
            foreach (['upload', 'publish', 'configure', 'query', 'refund'] as $action) {
                $permissions[$action] = AdminUserService::getInstance()->hasPermission('wechat', 'open.xpay', $action);
            }
            $data = [
                'name' => $account->name,
                'configured' => VirtualPayConfigService::getConfigStatus($appid),
                'authorized' => $this->hasScope($account),
                'permissions' => $permissions,
            ];
            if ($goods) {
                $batch = new VirtualPayBatchService($appid, $env);
                $id = (int) $request->get('batch_id', 0);
                $data['detail'] = $id ? $batch->detail($id) : null;
                $data += $batch->history(max(1, (int) $request->get('page', 1)));
            }
            return self::returnSuccessJson($data);
        } catch (InvalidArgumentException $e) {
            return self::returnErrorJson($e->getMessage());
        } catch (Throwable $e) {
            return self::returnErrorJson('读取失败，请检查虚拟支付数据表是否已安装');
        }
    }

    /**
     * 保存一个环境的密钥。
     * @param Request $request
     * @return Json
     */
    public function configure(Request $request): Json
    {
        return $this->submit($request, 'configure');
    }

    /**
     * 创建或推进上传任务。
     * @param Request $request
     * @return Json
     */
    public function upload(Request $request): Json
    {
        return $this->submit($request, 'upload');
    }

    /**
     * 创建或推进发布任务。
     * @param Request $request
     * @return Json
     */
    public function publish(Request $request): Json
    {
        return $this->submit($request, 'publish');
    }

    /**
     * 操作类型只从已鉴权的控制器方法传入。
     * @param Request $request
     * @param string $operation
     * @return Json
     */
    private function submit(Request $request, string $operation): Json
    {
        if (!$request->isPost()) {
            return self::returnErrorJson('请求方式错误');
        }
        try {
            $account = $this->account($request->post('authorizer_appid'));
            $appid = $account->authorizer_appid;
            $env = $this->environment($request->post('env'));
            $mode = $request->post('mode');
            $service = new VirtualPayBatchService($appid, $env);
            if ($operation !== 'configure') {
                if (!$this->hasScope($account)) {
                    return self::returnErrorJson('缺少虚拟支付权限集 157，请同步账号详情或重新授权');
                }
                if (in_array($mode, ['advance', 'resume'], true)) {
                    $id = (int) $request->post('batch_id');
                    $client = VirtualPayClient::forAccount($appid, $env);
                    $result = $service->advance($id, $operation, $client, $mode === 'resume');
                    return self::returnSuccessJson($result + ['detail' => $service->detail($id)]);
                }
                if ($mode !== 'create') {
                    return self::returnErrorJson('请检查提交的道具信息');
                }
            }
            // 仅将本地写入和业务日志一起提交，微信调用在事务外完成。
            $id = Db::transaction(function () use ($request, $operation, $appid, $env, $service) {
                $uid = AdminUserService::getInstance()->getInfo()['id'];
                if ($operation === 'configure') {
                    $key = $request->post('virtual_pay_key');
                    VirtualPayConfigService::saveKey($appid, $env, is_string($key) ? $key : '', $uid);
                    $label = '更新 AppKey';
                    $id = 0;
                } else {
                    $rows = json_decode((string) $request->post('items', ''), true);
                    if (!is_array($rows)) {
                        throw new InvalidArgumentException('请检查提交的道具信息');
                    }
                    VirtualPayConfigService::getSigningKey($appid, $env);
                    if ($operation === 'upload') {
                        $id = $service->createUploadBatch($rows, $uid);
                        $label = '上传';
                    } else {
                        $id = $service->createPublishBatch((int) $request->post('source_batch_id'), $rows, $uid);
                        $label = '发布';
                    }
                }
                if (!UserOperateLogService::addUserOperateLog([
                    'source_type' => 'wechat_xpay',
                    'source' => $id,
                    'content' => "虚拟支付 {$label}，小程序 {$appid}，环境 {$env}",
                ])) {
                    throw new RuntimeException('写入操作日志失败');
                }
                return $id;
            });
            return self::returnSuccessJson(['batch_id' => $id]);
        } catch (InvalidArgumentException $e) {
            return self::returnErrorJson($e->getMessage());
        } catch (Throwable $e) {
            // 只展示本模块生成的业务提示，数据库及 SDK 错误可能含敏感信息。
            return self::returnErrorJson('操作失败，请检查服务端配置及授权');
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
