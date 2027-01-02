<?php
/**
 * Author: Jayin Taung <tonjayin@gmail.com>
 */

namespace app\wechat\controller\open;


use app\admin\service\AdminUserService;
use app\admin\service\UserOperateLogService;
use app\common\controller\AdminController;
use app\common\service\kv\KV;
use app\wechat\libs\open\CacheKeyBuilder;
use app\wechat\model\open\OpenAuthorizer;
use app\wechat\service\open\OpenAuthorizerService;
use think\Request;

/**
 * 授权账号管理
 */
class AuthorizerAdmin extends AdminController
{
    /**
     * 仅向有查看权限的后台用户提供类目管理入口。
     * @return string
     */
    private function categoryUrl(): string
    {
        return AdminUserService::getInstance()->hasPermission('wechat', 'open.miniprogramcategoryadmin', 'index')
            ? (string) api_url('/wechat/open.MiniProgramCategoryAdmin/index') : '';
    }

    /**
     * 按已有权限选择同一工作台的入口，避免向查单人员授予资金操作权限。
     * @return string
     */
    private function virtualPayUrl(): string
    {
        $user = AdminUserService::getInstance();
        foreach (['live', 'query', 'index', 'configure'] as $action) {
            if ($user->hasPermission('wechat', 'open.xpay', $action)) {
                return (string) api_url('/wechat/open.xpay/' . $action);
            }
        }
        return '';
    }

    /**
     * 授权账号列表
     * @param Request $request
     * @return \think\response\Json|\think\response\View
     * @throws \think\db\exception\DbException
     */
    public function list(Request $request)
    {
        $action = input('_action', '', 'trim');
        if ($action === 'getVisitSyncTargets') {
            if (!$request->isGet()) {
                return self::returnErrorJson('请使用 GET 查询同步名单');
            }
            return self::returnSuccessJson(OpenAuthorizerService::getVisitSyncTargets());
        }
        if ($action === 'syncVisitData') {
            $appid = $request->post('authorizer_appid');
            $appid = is_string($appid) ? trim($appid) : '';
            $date = $request->post('date');
            if (!$request->isPost() || $appid === '' || !is_string($date)) {
                return self::returnErrorJson('请通过 POST 提交小程序 AppID 和日期');
            }
            $result = OpenAuthorizerService::syncVisitData($appid, $date);
            if ($result['status'] && $result['data']['authorization_changed']) {
                try {
                    UserOperateLogService::addUserOperateLog([
                        'source_type' => 'wechat_visit_sync',
                        'source' => $result['data']['id'],
                        'content' => sprintf('同步 %s 访问数据时确认小程序 %s 已取消授权，访问数据已清零', $date, $appid),
                    ]);
                } catch (\Throwable $e) {
                    trace(sprintf('授权变更日志写入失败 appid=%s date=%s %s', $appid, $date, get_class($e)), 'error');
                }
            }
            return json($result);
        }
        //获取列表信息
        if ($action == 'getList') {
            $page = input('page', 1);
            $page_size = input('page_size', 10);
            $appid = input('appid', '');
            $name = input('name');
            $account_type = input('account_type');
            $authorizationStatus = $request->get('authorization_status', '');
            if(is_null($account_type)){
                return self::returnErrorJson('参数异常');
            }

            $where = [];
            if (!empty($appid)) {
                $where [] = ['authorizer_appid', '=', $appid];
            }
            if (!empty($name)) {
                $where [] = ['name', 'like', "%{$name}%"];
            }
            if ($account_type !== '') {
                $where [] = ['account_type', '=', $account_type];
            }
            if ($authorizationStatus !== '') {
                $allowedStatuses = [
                    (string) OpenAuthorizer::AUTHORIZATION_STATUS_NO,
                    (string) OpenAuthorizer::AUTHORIZATION_STATUS_YES,
                ];
                if (!in_array($authorizationStatus, $allowedStatuses, true)) {
                    return self::returnErrorJson('授权状态参数异常');
                }
                $where[] = ['authorization_status', '=', (int) $authorizationStatus];
            }
            $model = new OpenAuthorizer();
            $order = OpenAuthorizerService::visitOrder(
                $account_type == OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM,
                $request->get('sort_by')
            );
            $lists = $model->where($where)->append(['account_status_text'])->order($order)
                ->page($page, $page_size)->select()->toArray();
            // 小程序
            if($account_type == OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM){
                foreach ($lists as &$item){
                    $versionInfo = KV::getKv(CacheKeyBuilder::makeVersionInfo($item['authorizer_appid']));
                    $item['versionInfo'] = json_decode($versionInfo, true);
                }
            }
            $total_items = $model->where($where)->count();
            return self::returnSuccessJson([
                'items' => $lists,
                'batch_release_url' => AdminUserService::getInstance()
                    ->hasPermission('wechat', 'open.miniprogrambatchreleaseadmin', 'index')
                    ? (string) api_url('/wechat/open.MiniProgramBatchReleaseAdmin/index') : '',
                'category_url' => $this->categoryUrl(),
                'xpay_url' => $this->virtualPayUrl(),
                'total_items' => $total_items,
                'page' => intval($page),
                'limit' => intval($page_size),
            ]);
        }
        // 同步授权用户信息
        if ($action == 'syncAuthorizerInfo') {
            $data = $request->post();
            $res = OpenAuthorizerService::syncAuthorizerInfo($data['appid']);
            return json($res);
        }
        // 批量同步授权用户信息
        if ($action == 'batchSyncAuthorizerInfo') {
            $res = OpenAuthorizerService::batchSyncAuthorizerInfo();
            return json($res);
        }

        return view('list');
    }

    /**
     * 授权账号详情
     * @param Request $request
     */
    function detail()
    {
        $action = input('_action', '', 'trim');
        $authorizer_appid = input('get.authorizer_appid');
        if ($action == 'getDetail') {
            $model = new OpenAuthorizer();
            $row = $model->where('authorizer_appid', $authorizer_appid)->find();
            if (!$row) {
                return self::returnErrorJson('未找到授权账号');
            }
            return self::returnSuccessJson($row->toArray() + ['category_url' => $this->categoryUrl()]);
        }

        return view('detail');
    }

}
