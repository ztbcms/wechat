<?php

namespace app\wechat\controller\open;

use think\Request;
use think\response\Json;
use app\admin\service\AdminUserService;
use app\admin\service\UserOperateLogService;
use app\common\controller\AdminController;
use app\wechat\model\open\OpenAuthorizer;
use app\wechat\service\open\MiniProgramCategoryException;
use app\wechat\service\open\MiniProgramCategoryService;
use app\wechat\service\OpenService;
use Throwable;

/** 授权小程序的服务类目管理。 */
class MiniProgramCategoryAdmin extends AdminController
{
    /** 后台权限控制器名称。 */
    private const CONTROLLER = 'open.miniprogramcategoryadmin';

    /**
     * 返回管理页、实时列表、可选树或只读主体参考。
     * @param Request $request
     * @return Json|\think\response\View
     */
    public function index(Request $request)
    {
        if (!$request->isGet()) {
            return self::returnErrorJson('请使用 GET 请求');
        }
        $action = $request->get('_action', '');
        if ($action === '') {
            return view('index');
        }
        try {
            $account = $this->account($request->get('authorizer_appid'), 'index');
            $service = $this->service($account);
            if ($action === 'settings') {
                $data = $service->settings();
                $data['name'] = $account->name;
                foreach (['upload', 'add', 'modify', 'delete'] as $permission) {
                    $data['permissions'][$permission] = AdminUserService::getInstance()
                        ->hasPermission('wechat', self::CONTROLLER, $permission);
                }
                return self::returnSuccessJson($data);
            }
            if ($action === 'options') {
                return self::returnSuccessJson($service->options());
            }
            if ($action === 'reference') {
                $type = filter_var($request->get('verify_type'), FILTER_VALIDATE_INT);
                if ($type === false || $type < 0 || $type > 4) {
                    return self::returnErrorJson('请选择主体类型');
                }
                return self::returnSuccessJson($service->options($type));
            }
            return self::returnErrorJson('未知查询操作');
        } catch (Throwable $e) {
            return $this->failure($e);
        }
    }

    /**
     * 检查后台权限、账号类型、授权状态及微信权限集。
     * @param mixed $appid
     * @param string $action
     * @return OpenAuthorizer
     * @throws MiniProgramCategoryException
     */
    private function account($appid, string $action): OpenAuthorizer
    {
        $user = AdminUserService::getInstance();
        if (!$user->hasPermission('wechat', self::CONTROLLER, 'index')
            || ($action !== 'index' && !$user->hasPermission('wechat', self::CONTROLLER, $action))) {
            throw new MiniProgramCategoryException('无类目操作权限');
        }
        $account = is_string($appid) && $appid !== '' ? OpenAuthorizer::getByAuthorizerAppid($appid) : null;
        if (!$account || (int) $account->account_type !== OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM
            || (int) $account->authorization_status !== OpenAuthorizer::AUTHORIZATION_STATUS_YES) {
            throw new MiniProgramCategoryException('请选择授权中的小程序');
        }
        foreach ($account->authorization_info['func_info'] ?? [] as $scope) {
            if ((int) ($scope['funcscope_category']['id'] ?? 0) === 30) {
                return $account;
            }
        }
        throw new MiniProgramCategoryException('缺少微信权限集 30，请同步账号信息，若仍缺失请重新授权');
    }

    /**
     * 使用服务端保存的授权信息创建客户端。
     * @param OpenAuthorizer $account
     * @return MiniProgramCategoryService
     */
    private function service(OpenAuthorizer $account): MiniProgramCategoryService
    {
        return new MiniProgramCategoryService(OpenService::getInstnace()->miniProgramAgency($account->authorizer_appid));
    }

    /**
     * 上传资质。
     * @param Request $request
     * @return Json
     */
    public function upload(Request $request): Json
    {
        return $this->write($request, __FUNCTION__);
    }

    /**
     * 添加类目。
     * @param Request $request
     * @return Json
     */
    public function add(Request $request): Json
    {
        return $this->write($request, __FUNCTION__);
    }

    /**
     * 补交资质。
     * @param Request $request
     * @return Json
     */
    public function modify(Request $request): Json
    {
        return $this->write($request, __FUNCTION__);
    }

    /**
     * 删除类目。
     * @param Request $request
     * @return Json
     */
    public function delete(Request $request): Json
    {
        return $this->write($request, __FUNCTION__);
    }

    /**
     * 仅处理 POST，操作日志不包含素材、临时凭证或微信报文。
     * @param Request $request
     * @param string $action
     * @return Json
     */
    private function write(Request $request, string $action): Json
    {
        if (!$request->isPost()) {
            return self::returnErrorJson('请使用 POST 请求');
        }
        $target = '';
        try {
            $account = $this->account($request->post('authorizer_appid'), $action);
            $service = $this->service($account);
            $data = [];
            if ($action === 'upload') {
                $file = $request->file('file');
                if (!$file || is_array($file) || !$file->isValid()) {
                    throw new MiniProgramCategoryException('请选择有效的资质图片');
                }
                $data['media_id'] = $service->upload($file->getPathname());
            } else {
                $first = filter_var($request->post('first'), FILTER_VALIDATE_INT);
                $second = filter_var($request->post('second'), FILTER_VALIDATE_INT);
                $materials = $request->post('materials', [], null);
                if ($first < 1 || $second < 1 || !is_array($materials)) {
                    throw new MiniProgramCategoryException('类目或材料参数无效');
                }
                $target = "{$first}/{$second}";
                $service->submit($action, $first, $second, $materials);
            }
            $response = self::returnSuccessJson($data, '已提交');
            $result = '成功';
        } catch (Throwable $e) {
            $response = $this->failure($e);
            $result = '未确认成功';
        }
        if (isset($account)) {
            try {
                $logged = UserOperateLogService::addUserOperateLog([
                    'source_type' => 'wechat_category',
                    'source' => $account->id,
                    'content' => "小程序类目 {$action} {$account->authorizer_appid} {$target} {$result}",
                ]);
            } catch (Throwable $e) {
                $logged = false;
            }
            if (!$logged) {
                trace('小程序类目操作日志写入失败，账号 ' . $account->authorizer_appid, 'error');
            }
        }
        return $response;
    }

    /**
     * 仅展示业务异常，网络异常不暴露含令牌的请求地址。
     * @param Throwable $e
     * @return Json
     */
    private function failure(Throwable $e): Json
    {
        if ($e instanceof MiniProgramCategoryException) {
            return self::returnErrorJson($e->getMessage(), ['errcode' => $e->getCode()]);
        }
        return self::returnErrorJson('微信请求异常，请先刷新核对结果再操作');
    }
}
