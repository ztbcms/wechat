<?php

namespace app\wechat\controller\open;

use think\Request;
use think\response\Json;
use app\admin\service\AdminUserService;
use app\admin\service\UserOperateLogService;
use app\common\controller\AdminController;
use app\wechat\model\open\OpenAuthorizer;
use app\wechat\service\open\VirtualPayBatchService;
use app\wechat\service\open\VirtualPayClient;
use app\wechat\service\open\VirtualPayConfigService;
use InvalidArgumentException;
use Throwable;

/** 授权小程序虚拟支付，四个操作由 AdminAuth 分别鉴权。 */
class Xpay extends AdminController
{
    /**
     * 仅查看当前账号的本地记录，不推进任务。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function index(Request $request)
    {
        if (!$request->isGet()) {
            return self::returnErrorJson('请求方式错误');
        }
        if (!$request->get('data')) {
            return view('index');
        }
        try {
            $account = $this->account($request->get('authorizer_appid'));
            $appid = $account->authorizer_appid;
            $batch = new VirtualPayBatchService($appid, $this->environment($request->get('env')));
            $id = (int) $request->get('batch_id', 0);
            return self::returnSuccessJson([
                'name' => $account->name,
                'configured' => VirtualPayConfigService::getConfigStatus($appid),
                'authorized' => $this->hasScope($account),
                'permissions' => [
                    'upload' => AdminUserService::getInstance()->hasPermission('wechat', 'open.xpay', 'upload'),
                    'publish' => AdminUserService::getInstance()->hasPermission('wechat', 'open.xpay', 'publish'),
                    'configure' => AdminUserService::getInstance()->hasPermission('wechat', 'open.xpay', 'configure'),
                ],
                'detail' => $id ? $batch->detail($id) : null,
            ] + $batch->history(max(1, (int) $request->get('page', 1))));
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
            $uid = AdminUserService::getInstance()->getInfo()['id'];
            $id = 0;
            if ($operation === 'configure') {
                $key = $request->post('virtual_pay_key');
                VirtualPayConfigService::saveKey($appid, $env, is_string($key) ? $key : '', $uid);
                $label = '更新 AppKey';
            } else {
                if (!$this->hasScope($account)) {
                    return self::returnErrorJson('缺少虚拟支付权限集 157，请同步账号详情或重新授权');
                }
                $service = new VirtualPayBatchService($appid, $env);
                if ($request->post('mode') === 'advance') {
                    $id = (int) $request->post('batch_id');
                    $client = VirtualPayClient::forAccount($appid, $env);
                    $result = $service->advance($id, $operation, $client);
                    return self::returnSuccessJson($result + ['detail' => $service->detail($id)]);
                }
                $rows = json_decode((string) $request->post('items', ''), true);
                if ($request->post('mode') !== 'create' || !is_array($rows)) {
                    return self::returnErrorJson('请检查提交的道具信息');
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
            UserOperateLogService::addUserOperateLog([
                'source_type' => 'wechat_xpay',
                'source' => $id,
                'content' => "虚拟支付 {$label}，小程序 {$appid}，环境 {$env}",
            ]);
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
