<?php
/**
 * Author: Jayin Taung <tonjayin@gmail.com>
 */

namespace app\wechat\controller\open;

use think\facade\Log;
use think\Request;
use Throwable;
use app\common\controller\AdminController;
use app\wechat\libs\utils\RequestUtils;
use app\wechat\model\open\OpenWxcallbackBiz;
use app\wechat\model\open\OpenWxcallbackComponent;
use app\wechat\service\OpenService;

/**
 * 回调消息管理
 */
class WxcallbackAdmin extends AdminController
{
    /**
     * 授权事件日志页面和操作入口
     *
     * @param Request $request 请求对象
     * @return \think\response\Json|\think\response\View
     */
    public function component(Request $request)
    {
        $action = trim((string) $request->param('_action', ''));
        if ($action === 'getList') {
            //获取列表信息
            $receive_time = input('receive_time', '');
            $page = input('page', 1);
            $page_size = input('page_size', 10);

            $where = [];
            if ($receive_time && count($receive_time) == 2) {
                $where[] = ['receive_time', 'BETWEEN', [strtotime($receive_time[0]), strtotime($receive_time[1])+24*60*60-1]];
            }
            $model = new OpenWxcallbackComponent();
            $lists = $model->where($where)->order('id', 'DESC')->page($page, $page_size)->select();
            foreach ($lists as &$item){
                $item['receive_time'] = date('Y-m-d H:i', $item['receive_time']);
            }
            $total_items = $model->where($where)->count();
            return self::returnSuccessJson([
                'items' => $lists,
                'total_items' => $total_items,
                'page' => intval($page),
                'limit' => intval($page_size),
            ]);
        }

        if ($action === 'startPushTicket') {
            if (!$request->isPost()) {
                return self::returnErrorJson('请求方式错误');
            }

            try {
                $response = OpenService::getInstnace()->openAgency()->startPushTicket();
            } catch (Throwable $exception) {
                Log::error('startPushTicket failed: ' . $exception->getMessage());
                return self::returnErrorJson('启动 Ticket 推送失败');
            }

            if (!RequestUtils::isRquestSuccessed($response)) {
                return self::returnErrorJson(RequestUtils::buildErrorMsg($response), $response);
            }

            return self::returnSuccessJson($response, '请求成功，请稍后在下方日志中查看是否收到 Ticket');
        }

        return view('component');
    }

    /**
     * 按微信侧事件时间和 Event 查询消息与事件推送日志。
     *
     * @param Request $request 请求对象
     * @return \think\response\Json|\think\response\View
     * @throws \think\db\exception\DbException
     */
    public function biz(Request $request)
    {
        if ($request->param('_action') !== 'getList') {
            return view('biz', ['today' => date('Y-m-d')]);
        }

        $event = $request->param('event', '');
        if (!is_string($event) || mb_strlen(trim($event)) > 64) {
            return self::returnErrorJson('Event 必须是长度不超过 64 个字符的字符串');
        }

        $where = [];
        $event = trim($event);
        if ($event !== '') {
            $where[] = ['event', '=', $event];
        }

        $range = $request->param('create_time');
        if ($range !== null) {
            if (!is_array($range) || array_keys($range) !== [0, 1]) {
                return self::returnErrorJson('请选择完整的事件时间范围');
            }
            foreach ($range as $value) {
                if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)
                    || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                    return self::returnErrorJson('事件日期无效，请使用 YYYY-MM-DD 格式');
                }
            }
            if ($range[0] > $range[1]) {
                return self::returnErrorJson('开始日期不能晚于结束日期');
            }
            $where[] = ['create_time', '>=', strtotime($range[0])];
            $where[] = ['create_time', '<', strtotime($range[1] . ' +1 day')];
        }

        $page = max(1, (int) $request->param('page', 1));
        $pageSize = max(1, (int) $request->param('page_size', 10));
        $model = new OpenWxcallbackBiz();
        $items = $model->where($where)->order('id', 'DESC')->page($page, $pageSize)->select();
        foreach ($items as $item) {
            $item->setDateFormat('Y-m-d H:i');
        }

        return self::returnSuccessJson([
            'items' => $items,
            'total_items' => $model->where($where)->count(),
            'page' => $page,
            'limit' => $pageSize,
        ]);
    }
}
