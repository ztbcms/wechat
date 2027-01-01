<?php

namespace app\wechat\controller\open;

use think\facade\Request;
use think\response\Json;

/** 第三方平台服务器域名、业务域名和校验文件。 */
class PlatformDomainAdmin extends PlatformManagementAdmin
{
    /**
     * 展示页面或读取测试版与全网发布版域名。
     * @return Json|\think\response\View
     */
    public function index()
    {
        $tab = Request::get('tab', '');
        if ($tab === '') {
            return $this->page(['modifyServerDomain', 'modifyJumpDomain', 'getJumpDomainConfirmFile']);
        }
        if ($tab === 'server' || $tab === 'jump') {
            return $this->executePlatform($tab === 'server' ? 'modifyServerDomain' : 'modifyJumpDomain', ['get']);
        }
        return self::returnErrorJson('未知域名类型');
    }

    /**
     * 变更服务器域名。
     * @return Json
     */
    public function modifyServerDomain(): Json
    {
        return $this->modify(__FUNCTION__, '服务器域名');
    }

    /**
     * 变更业务域名。
     * @return Json
     */
    public function modifyJumpDomain(): Json
    {
        return $this->modify(__FUNCTION__, '业务域名');
    }

    /**
     * 仅允许显式选择同步发布。兼容 JSON 布尔值及表单 0/1。
     * @param string $method
     * @param string $label
     * @return Json
     */
    private function modify(string $method, string $label): Json
    {
        $action = Request::post('action');
        $domains = Request::post('domains');
        $sync = Request::post('is_modify_published_together', false);
        if (!in_array($action, ['add', 'delete', 'set'], true) || !is_string($domains)
            || !in_array($sync, [false, true, 0, 1, '0', '1'], true)) {
            return self::returnErrorJson('域名操作、域名列表或同步范围无效');
        }
        $scope = $sync ? '测试版和全网发布版' : '测试版';
        $summary = "{$label} {$action} {$scope} " . str_replace(["\r", "\n"], ['', ' '], $domains);
        return $this->executePlatform($method, [$action, $domains, (bool) $sync], $summary);
    }

    /**
     * 按需获取校验文件，无需写入本站。
     * @return Json
     */
    public function getJumpDomainConfirmFile(): Json
    {
        return $this->executePlatform('getJumpDomainConfirmFile', [], '获取业务域名校验文件');
    }
}
