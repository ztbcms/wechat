<?php

namespace app\wechat\controller\open;

use think\App;
use think\facade\Log;
use think\facade\Request;
use think\response\Json;
use app\admin\middleware\OperationLog;
use app\admin\service\AdminUserService;
use app\admin\service\UserOperateLogService;
use app\common\controller\AdminController;
use app\wechat\libs\utils\RequestUtils;
use app\wechat\service\OpenService;
use InvalidArgumentException;
use Throwable;
use UnexpectedValueException;

/** 微信第三方平台管理的权限入口、请求处理和摘要日志。 */
abstract class PlatformManagementAdmin extends AdminController
{
    /**
     * 保留后台鉴权，避免通用日志重复记录完整请求和校验文件。
     * @param App $app
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->middleware = array_diff($this->middleware, [OperationLog::class]);
    }

    /**
     * 页面只接收有权限的操作地址。直接调用仍由 AdminAuth 验证。
     * @param string[] $actions
     * @return \think\response\View
     */
    protected function page(array $actions)
    {
        $controller = Request::controller();
        $base = 'wechat/' . $controller . '/';
        $urls = ['index' => build_url($base . 'index', [], false, false)];
        foreach ($actions as $action) {
            if (AdminUserService::getInstance()->hasPermission('wechat', $controller, $action)) {
                $urls[$action] = build_url($base . $action, [], false, false);
            }
        }
        return view('index', ['urls' => $urls]);
    }

    /**
     * 仅允许页面定义的操作，读取与写入分开。日志失败不改变微信执行结果。
     * @param string $method 平台方法，由控制器指定
     * @param array $args
     * @param string $summary 非空表示独立 POST 操作
     * @return Json
     */
    protected function executePlatform(string $method, array $args = [], string $summary = ''): Json
    {
        if ($summary !== '' && !Request::isPost()) {
            return self::returnErrorJson('请使用 POST 请求');
        }
        $data = [];
        $error = '';
        try {
            $data = OpenService::getInstnace()->openAgency()->$method(...$args);
            if (!RequestUtils::isRquestSuccessed($data)) {
                $error = RequestUtils::buildErrorMsg($data);
                if ((int) $data['errcode'] === 1009) {
                    $error = '域名请求处理中，请稍后刷新。' . $error;
                } elseif (in_array((int) $data['errcode'], [40001, 40014, 42001], true)) {
                    $error = '平台令牌无效或已过期，请检查平台配置及票据。' . $error;
                }
            }
        } catch (InvalidArgumentException | UnexpectedValueException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            $error = '微信请求未完成，请检查平台配置、票据及网络，刷新列表核对结果';
        }
        if ($summary !== '') {
            try {
                $logged = UserOperateLogService::addUserOperateLog([
                    'source_type' => 'wechat_open',
                    'source' => $method,
                    'content' => mb_substr(($error === '' ? '成功 ' : '失败 ') . $summary, 0, 250),
                ]);
            } catch (Throwable $e) {
                $logged = false;
            }
            if (!$logged) {
                Log::error('微信第三方平台操作日志写入失败：' . $method);
            }
        }
        return $error === '' ? self::returnSuccessJson($data) : self::returnErrorJson($error, $data);
    }
}
