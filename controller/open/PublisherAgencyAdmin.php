<?php
/**
 * Author: Jayin Taung <tonjayin@gmail.com>
 */

namespace app\wechat\controller\open;

use app\common\controller\AdminController;
use app\wechat\libs\utils\RequestUtils;
use app\wechat\libs\WechatConfig;
use app\wechat\model\open\OpenPublisher;
use app\wechat\service\open\PublisherAgencyService;
use app\wechat\service\OpenService;

/**
 * 流量主代运营管理
 */
class PublisherAgencyAdmin extends AdminController
{
    // 小程序流量主管理
    function list()
    {
        $action = input('_action');
        if ($action == 'getList') {
            // 获取列表信息
            $page = input('page', 1);
            $page_size = input('page_size', 10);
            $appid = input('appid', '');

            $where = [];
            if (!empty($appid)) {
                $where [] = ['authorizer_appid', '=', $appid];
            }
            $model = new OpenPublisher();
            $lists = $model->where($where)->with(['authorizerInfo'])->order('id', 'DESC')->page($page, $page_size)->select();
            $total_items = $model->where($where)->count();
            return self::returnSuccessJson([
                'items' => $lists,
                'total_items' => $total_items,
                'page' => intval($page),
                'limit' => intval($page_size),
            ]);
        }
        // 同步默认分成比例
        if ($action == 'syncDefaultShareRatio') {
            $appid = WechatConfig::get('open.app_id');
            $res = PublisherAgencyService::syncShareRatio($appid);
            return json($res);
        }
        // 设置默认分成比例
        if ($action == 'setDefaultShareRatio') {
            $share_ratio = intval(input('post.share_ratio'));
            $res = PublisherAgencyService::setDefaultShareRatio($share_ratio);
            return json($res);
        }
        // 添加小程序授权账号
        if ($action == 'addAuthorizer') {
            $authorizer_appid = input('post.authorizer_appid');
            $res = PublisherAgencyService::addAuthorizer($authorizer_appid);
            return json($res);
        }
        // 删除小程序授权账号
        if ($action == 'delAuthorizer') {
            $authorizer_appid = input('post.authorizer_appid');
            $res = PublisherAgencyService::delAuthorizer($authorizer_appid);
            return json($res);
        }
        // 同步小程序生效的分成比例
        if ($action == 'syncAuthorizerShareRatio') {
            $authorizer_appid = input('post.authorizer_appid');
            $res = PublisherAgencyService::syncAuthorizerShareRatio($authorizer_appid);
            return json($res);
        }
        // 同步小程序生效的分成比例
        if ($action == 'syncAuthorizerCustomShareRatio') {
            $authorizer_appid = input('post.authorizer_appid');
            $res = PublisherAgencyService::syncAuthorizerCustomShareRatio($authorizer_appid);
            return json($res);
        }
        // 设置小程序自定义分成比例
        if ($action == 'setAuthorizerCustomShareRatio') {
            $authorizer_appid = input('post.authorizer_appid');
            $share_ratio = intval(input('post.share_ratio'));
            $res = PublisherAgencyService::setAuthorizerCustomShareRatio($authorizer_appid, $share_ratio);
            return json($res);
        }
        // 同步小程序的流量主开通状态
        if ($action == 'syncPublisherStatus') {
            $authorizer_appid = input('post.authorizer_appid');
            $res = PublisherAgencyService::syncAuthorizerPublisherStatus($authorizer_appid);
            return json($res);
        }
        // 开通小程序流量主
        if ($action == 'createPublisher') {
            $authorizer_appid = input('post.authorizer_appid');
            $res = PublisherAgencyService::createPublisher($authorizer_appid);
            return json($res);
        }
        // 确认已开通流量主
        if ($action == 'confirmEnablePublisher') {
            $authorizer_appid = input('post.authorizer_appid');
            $publisher = OpenPublisher::getByAppid($authorizer_appid);
            if (!$publisher) {
                return self::createReturn(false, null, '找不到流量主记录：' . $authorizer_appid);
            }
            $publisher->save(['publisher_status' => OpenPublisher::PUBLISH_STATUS_YSE]);
            return json(self::createReturn(true, null, '操作成功'));
        }
        return view('list');
    }

    // 小程序广告数据
    function adData()
    {
        $action = input('_action');
        // 拉取广告数据
        if ($action == 'getData') {
            $authorizer_appid = input('authorizer_appid');
            $date = input('date');
            $ad_slot = input('ad_slot');
            $page = input('page', 1);
            $page_size = input('page_size', 50);
            $start_date = $date[0];
            $end_date = $date[1];
            $res = PublisherAgencyService::getAdposGenenral($authorizer_appid, $page, $page_size, $start_date, $end_date, $ad_slot);
            return json($res);
        }
        return view('adData');
    }

    // 服务商广告数据
    function agencyAdData()
    {
        $action = input('_action');
        // 拉取广告数据
        if ($action == 'getData') {
            $date = input('date');
            $ad_slot = input('ad_slot');
            $page = input('page', 1);
            $page_size = input('page_size', 50);
            $start_date = $date[0];
            $end_date = $date[1];
            $res = PublisherAgencyService::getAgencyAdsStat($page, $page_size, $start_date, $end_date, $ad_slot);
            return json($res);
        }
        return view('agencyAdData');
    }

    // 小程序结算收入数据
    function settlement()
    {
        $action = input('_action');
        // 拉取广告数据
        if ($action == 'getData') {
            $authorizer_appid = input('authorizer_appid');
            $date = input('date');
            $page = input('page', 1);
            $page_size = input('page_size', 50);
            $start_date = $date[0];
            $end_date = $date[1];
            $res = PublisherAgencyService::getSettlement($authorizer_appid, $page, $page_size, $start_date, $end_date);
            return json($res);
        }
        return view('settlement');
    }

    // 服务商结算收入数据
    function agencySettlement()
    {
        $action = input('_action');
        // 拉取广告数据
        if ($action == 'getData') {
            $date = input('date');
            $page = input('page', 1);
            $page_size = input('page_size', 50);
            $start_date = $date[0];
            $end_date = $date[1];
            $res = PublisherAgencyService::getAgencySettlement($page, $page_size, $start_date, $end_date);
            return json($res);
        }
        return view('agencySettlement');
    }

    // 小程序广告位
    function adUnits()
    {
        $action = input('_action');
        // 拉取广告数据
        if ($action == 'getData') {
            $authorizer_appid = input('authorizer_appid');
            $page = intval(input('page'));
            $ad_slot = input('ad_slot');
            $page_size = 20;
            $resp = OpenService::getInstnace()->publisherAgency()->getAdunitList($authorizer_appid, $page, $page_size, $ad_slot);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, ['list' => $resp['ad_unit'] ?? [], 'page' => $page]);
        }
        // 获取封面广告位状态
        if ($action == 'getCoverAdposStatus') {
            $authorizer_appid = input('authorizer_appid');
            $resp = OpenService::getInstnace()->publisherAgency()->getCoverAdposStatus($authorizer_appid);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, $resp);
        }
        // 设置封面广告位状态
        if ($action == 'setCoverAdposStatus') {
            $authorizer_appid = input('post.authorizer_appid');
            $status = input('post.status');
            $resp = OpenService::getInstnace()->publisherAgency()->setCoverAdposStatus($authorizer_appid, $status);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, $resp);
        }
        // 获取封面广告位场景设置
        if ($action == 'getCoverAdposScene') {
            $authorizer_appid = trim((string)input('authorizer_appid', ''));
            if (empty($authorizer_appid)) {
                return self::createReturn(false, null, '参数异常：authorizer_appid');
            }
            $resp = OpenService::getInstnace()->publisherAgency()->getCoverAdposScene($authorizer_appid);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            $sceneListStr = trim((string)($resp['scene_list'] ?? ''));
            $scenes = [];
            if ($sceneListStr !== '') {
                foreach (explode(',', $sceneListStr) as $item) {
                    $sceneId = trim($item);
                    if ($sceneId !== '' && !in_array($sceneId, $scenes, true)) {
                        $scenes[] = $sceneId;
                    }
                }
            }
            return self::createReturn(true, [
                'scene_list' => implode(',', $scenes),
                'scenes' => $scenes,
            ]);
        }
        // 设置封面广告位场景值
        if ($action == 'setCoverAdposScene') {
            $authorizer_appid = trim((string)input('post.authorizer_appid', ''));
            $rawSceneList = trim((string)input('post.cover_scene_list', ''));
            if (empty($authorizer_appid)) {
                return self::createReturn(false, null, '参数异常：authorizer_appid');
            }
            $scenes = [];
            if ($rawSceneList !== '') {
                foreach (explode(',', $rawSceneList) as $item) {
                    $sceneId = trim($item);
                    if ($sceneId === '') {
                        continue;
                    }
                    if (!preg_match('/^\d+$/', $sceneId)) {
                        return self::createReturn(false, null, '参数异常：包含非法场景值 ' . $sceneId);
                    }
                    if (!in_array($sceneId, $scenes, true)) {
                        $scenes[] = $sceneId;
                    }
                }
            }
            if (empty($scenes)) {
                return self::createReturn(false, null, '请至少选择 1 个封面广告场景值');
            }
            $normalizedSceneList = implode(',', $scenes);
            $resp = OpenService::getInstnace()->publisherAgency()->setCoverAdposScene($authorizer_appid, $normalizedSceneList);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                $retCode = isset($resp['ret']) ? intval($resp['ret']) : null;
                if ($retCode === 1808) {
                    return self::createReturn(false, $resp, '[ErrorCode:1808]: 封面广告已关闭，请先开启封面广告后再设置场景值');
                }
                if ($retCode === 2068) {
                    return self::createReturn(false, $resp, '[ErrorCode:2068]: 新开通流量主，请一小时后重试');
                }
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, [
                'scene_list' => $normalizedSceneList,
                'scenes' => $scenes,
            ], '操作成功');
        }
        // 更新广告位
        if ($action == 'setAdUnit') {
            $authorizer_appid = input('post.authorizer_appid');
            $ad_unit_id = input('post.ad_unit_id');
            $ad_unit_name = input('post.ad_unit_name');
            $ad_unit_status = input('post.ad_unit_status');
            $status = intval($ad_unit_status) === 1 ? 'AD_UNIT_STATUS_ON' : 'AD_UNIT_STATUS_OFF';
            $unlock_reward_duration = intval(input('post.unlock_reward_duration', 0));
            if ($unlock_reward_duration > 0 && !in_array($unlock_reward_duration, [15, 30], true)) {
                return self::returnErrorJson('参数异常：unlock_reward_duration');
            }
            $resp = OpenService::getInstnace()->publisherAgency()->agencyUpdateAdunit($authorizer_appid, $ad_unit_id, $ad_unit_name, $status, 0, '', $unlock_reward_duration);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, $resp, '操作成功');
        }
        // 获取广告单元代码
        if ($action == 'getAdunitCode') {
            $authorizer_appid = input('post.authorizer_appid');
            $ad_unit_id = input('post.ad_unit_id');
            $resp = OpenService::getInstnace()->publisherAgency()->getAdunitCode($authorizer_appid, $ad_unit_id);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, ['code' => $resp['code']], '操作成功');
        }
        return view('adUnits');
    }

    // 广告屏蔽设置
    function adBlackList()
    {
        $action = input('_action');
        $authorizer_appid = input('authorizer_appid');

        // 获取屏蔽的广告主列表
        if ($action == 'getBlackList') {
            $resp = OpenService::getInstnace()->publisherAgency()->getBlackList($authorizer_appid);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, [
                'blacklist_biz' => $resp['blacklist_biz'] ?? [],
                'blacklist_weapp' => $resp['blacklist_weapp'] ?? [],
                'blacklist_ios' => $resp['blacklist_ios'] ?? [],
                'blacklist_android' => $resp['blacklist_android'] ?? [],
            ]);
        }

        // 设置屏蔽的广告主
        if ($action == 'setBlackList') {
            $op = intval(input('post.op'));
            $list = input('post.list', '', 'trim');
            $listArr = json_decode($list, true);
            if (empty($listArr)) {
                return self::createReturn(false, null, '参数错误：list');
            }
            $resp = OpenService::getInstnace()->publisherAgency()->setBlackList($authorizer_appid, $op, $listArr);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, null, '操作成功');
        }

        // 获取屏蔽的行业列表
        if ($action == 'getAmsCategoryBlackList') {
            $resp = OpenService::getInstnace()->publisherAgency()->getAmsCategoryBlackList($authorizer_appid);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, [
                'ams_category' => $resp['ams_category'] ?? '',
            ]);
        }

        // 设置屏蔽的行业
        if ($action == 'setAmsCategoryBlackList') {
            $ams_category = input('post.ams_category', '');
            $resp = OpenService::getInstnace()->publisherAgency()->setAmsCategoryBlackList($authorizer_appid, $ams_category);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, null, '操作成功');
        }

        return view('adBlackList');
    }

    // 添加或编辑广告位
    function addOrEditAdUnit()
    {
        $action = input('_action');
        // 获取服务商原生模板广告自定义模板列表
        if ($action == 'getTmplList') {
            $authorizer_appid = trim((string)input('authorizer_appid', ''));
            if (empty($authorizer_appid)) {
                return self::createReturn(false, null, '参数异常：authorizer_appid');
            }
            $publisherAgency = OpenService::getInstnace()->publisherAgency();
            $page = 1;
            $pageSize = 50;
            $maxPages = 10;
            $list = [];
            $seen = [];
            $totalNum = 0;

            while ($page <= $maxPages) {
                $resp = $publisherAgency->getAgencyTmplIdList($authorizer_appid, $page, $pageSize, 'SLOT_ID_WEAPP_TEMPLATE');
                if (!RequestUtils::isRquestSuccessed($resp)) {
                    return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
                }
                $totalNum = intval($resp['total_num'] ?? 0);
                $items = $resp['ad_unit_list'] ?? [];
                if (!is_array($items) || empty($items)) {
                    break;
                }
                foreach ($items as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $tmplId = trim((string)($item['tmpl_id'] ?? ''));
                    if ($tmplId === '' || isset($seen[$tmplId])) {
                        continue;
                    }
                    $seen[$tmplId] = true;
                    $list[] = [
                        'tmpl_id' => $tmplId,
                        'ad_unit_name' => trim((string)($item['ad_unit_name'] ?? '')),
                        'ad_slot' => (string)($item['ad_slot'] ?? ($item['slot_id'] ?? 'SLOT_ID_WEAPP_TEMPLATE')),
                    ];
                }
                if (count($items) < $pageSize || ($totalNum > 0 && count($list) >= $totalNum)) {
                    break;
                }
                $page++;
            }

            return self::createReturn(true, [
                'list' => $list,
                'total_num' => $totalNum > 0 ? $totalNum : count($list),
            ]);
        }
        // 提交创建广告位
        if ($action == 'submit') {
            $authorizer_appid = trim((string)input('post.authorizer_appid', ''));
            $name = trim((string)input('post.name', ''));
            $ad_slot = trim((string)input('post.ad_slot', ''));
            $unlock_reward_duration_input = intval(input('post.unlock_reward_duration', 0));
            $tmpl_mode = trim((string)input('post.tmpl_mode', ''));
            $tmpl_id = trim((string)input('post.tmpl_id', ''));
            $tmpl_type_input = intval(input('post.tmpl_type', 0));
            $unlock_reward_duration = 0;
            $tmpl_type = 0;

            if (empty($authorizer_appid) || empty($name) || empty($ad_slot)) {
                return self::returnErrorJson('参数异常');
            }

            // 激励视频广告
            if ($ad_slot === 'SLOT_ID_WEAPP_REWARD_VIDEO') {
                if (!in_array($unlock_reward_duration_input, [15, 30], true)) {
                    return self::returnErrorJson('参数异常：unlock_reward_duration');
                }
                $unlock_reward_duration = $unlock_reward_duration_input;
            }

            // 模板广告：tmpl_id 与 tmpl_type 严格二选一
            if ($ad_slot === 'SLOT_ID_WEAPP_TEMPLATE') {
                if ($tmpl_mode === '') {
                    $tmpl_mode = ($tmpl_type_input > 0 && $tmpl_id === '') ? 'tmpl_type' : 'tmpl_id';
                }
                if ($tmpl_mode === 'tmpl_type') {
                    $allowed_tmpl_types = [6, 7, 12, 13, 2, 3, 4, 11, 9, 10, 20, 100001, 100003];
                    if (!in_array($tmpl_type_input, $allowed_tmpl_types, true)) {
                        return self::returnErrorJson('参数异常：tmpl_type');
                    }
                    $tmpl_type = $tmpl_type_input;
                    $tmpl_id = '';
                } elseif ($tmpl_mode === 'tmpl_id') {
                    if (empty($tmpl_id)) {
                        return self::returnErrorJson('参数异常：tmpl_id');
                    }
                    $tmpl_type = 0;
                } else {
                    return self::returnErrorJson('参数异常：tmpl_mode');
                }
            } else {
                $tmpl_id = '';
                $tmpl_type = 0;
            }
            $resp = OpenService::getInstnace()->publisherAgency()->agencyCreateAdunit($authorizer_appid, $name, $ad_slot, $tmpl_type, $tmpl_id, $unlock_reward_duration);
            if (!RequestUtils::isRquestSuccessed($resp)) {
                return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
            }
            return self::createReturn(true, $resp, '操作成功');
        }
        return view('addOrEditAdUnit');
    }

}