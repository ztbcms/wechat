<?php
/**
 * Author: Jayin Taung <tonjayin@gmail.com>
 */

namespace app\wechat\service\open;

use app\wechat\service\OpenService;

/**
 * 小程序流量主代运营相关接口
 * @see https://developers.weixin.qq.com/doc/oplatform/openApi/OpenApiDoc/ams/percentage/SetShareRatio.html
 */
class PublisherAgency
{
    /**
     * @var OpenService
     */
    private $openService;

    /**
     * @var \EasyWeChat\OpenPlatform\Application
     */
    private $openApp;

    public function __construct(OpenService $openService)
    {
        $this->openService = $openService;
        $this->openApp = $this->openService->getOpenApp();
    }

    /**
     * 获取小程序Application实例
     * @param $authorizer_appid
     * @return \EasyWeChat\MiniProgram\Application
     */
    private function miniProgramApp($authorizer_appid)
    {
        return $this->openService->miniProgramAgency($authorizer_appid)->getApp();
    }

    /**
     * 查询分账比例
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/OpenApiDoc/ams/percentage/GetShareRatio.html
     * @param $appid string 1、如果为服务商的APPID，则返回的是服务商此时生效的默认分账比例；2、如果为小程序的APPID，则返回的是小程序此时生效的分账比例，且分账比例为服务商分账比例，即服务商在该小程序的广告收益中的占比。
     */
    function getShareRatio($appid)
    {
        return $this->openApp->httpPostJson('/wxa/getdefaultamsinfo', [
            "appid" => $appid,
        ], [
            'action' => 'get_share_ratio'
        ]);
    }

    // 设置默认分账比例
    function setShareRatio($share_ratio)
    {
        return $this->openApp->httpPostJson('/wxa/setdefaultamsinfo', [
            "share_ratio" => $share_ratio,
        ], [
            'action' => 'set_share_ratio'
        ]);
    }

    // 设置自定义分账比例
    function setCustomShareRatio($appid, $share_ratio)
    {
        return $this->openApp->httpPostJson('/wxa/setdefaultamsinfo', [
            "appid" => $appid,
            "share_ratio" => $share_ratio,
        ], [
            'action' => 'agency_set_custom_share_ratio'
        ]);
    }

    // 查询自定义分账比例
    function getCustomShareRatio($appid)
    {
        return $this->openApp->httpPostJson('/wxa/getdefaultamsinfo', [
            "appid" => $appid,
        ], [
            'action' => 'agency_get_custom_share_ratio'
        ]);
    }

    // 检测是否能开通流量主
    function agencyCheckCanOpenPublisher($authorizer_appid)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [], [
            'action' => 'agency_check_can_open_publisher'
        ]);
    }

    // 开通流量主
    function agencyCreatePublisher($authorizer_appid)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [], [
            'action' => 'agency_create_publisher'
        ]);
    }

    // 获取广告位（除封面广告位）或指定广告单元的信息
    function getAdunitList($authorizer_appid, $page, $page_size, $ad_slot = '', $ad_unit_id = '')
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        $data = ['page' => intval($page),
            'page_size' => intval($page_size)];
        if (!empty($ad_slot)) {
            $data['ad_slot'] = $ad_slot;
        }
        if (!empty($ad_unit_id)) {
            $data['ad_unit_id'] = $ad_unit_id;
        }
        return $miniProgramApp->httpPostJson('/wxa/operationams', $data, [
            'action' => 'agency_get_adunit_list'
        ]);
    }

    /**
     * 获取原生模板广告自定义模板列表及绑定情况
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/ams/ad-mgnt/api_getagencytmplidlist.html
     * @param string $authorizer_appid 授权小程序 APPID
     * @param int $page 返回第几页数据
     * @param int $page_size 当页返回数据条数
     * @param string $ad_slot 广告位类型名称
     * @param string $tmpl_id 模板广告单元 ID（选填）
     * @param int $is_return_tmpl_bind_list 是否返回该模板广告单元 ID 绑定的商户广告单元信息（0否，1是）
     * @return mixed
     */
    function getAgencyTmplIdList($authorizer_appid, $page = 1, $page_size = 20, $ad_slot = 'SLOT_ID_WEAPP_TEMPLATE', $tmpl_id = '', $is_return_tmpl_bind_list = 0)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        $data = [
            'page' => intval($page),
            'page_size' => intval($page_size),
            'ad_slot' => !empty($ad_slot) ? $ad_slot : 'SLOT_ID_WEAPP_TEMPLATE',
        ];
        if (!empty($tmpl_id)) {
            $data['tmpl_id'] = $tmpl_id;
        }
        if (!empty($is_return_tmpl_bind_list)) {
            $data['is_return_tmpl_bind_list'] = intval($is_return_tmpl_bind_list);
        }
        return $miniProgramApp->httpPostJson('/wxa/operationams', $data, [
            'action' => 'get_agency_ad_unit_list'
        ]);
    }

    // 获取封面广告位状态
    function getCoverAdposStatus($authorizer_appid)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [], [
            'action' => 'agency_get_cover_adpos_status'
        ]);
    }

    // 设置封面广告位开关状态
    // status 开关状态：1开启，4关闭
    function setCoverAdposStatus($authorizer_appid, $status)
    {
        $status = intval($status);
        if (!in_array($status, [1, 4])) {
            throw new \Exception('status 参数错误');
        }
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [
            'status' => $status,
        ], [
            'action' => 'agency_set_cover_adpos_status'
        ]);
    }

    /**
     * 获取封面广告位场景设置
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/ams/ad-mgnt/api_getcoveradposscene.html
     * @param string $authorizer_appid 授权小程序 APPID
     * @return mixed
     */
    function getCoverAdposScene($authorizer_appid)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [], [
            'action' => 'agency_get_cover_adpos_scene'
        ]);
    }

    /**
     * 设置封面广告位场景值
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/ams/ad-mgnt/api_setcoveradposscene.html
     * @param string $authorizer_appid 授权小程序 APPID
     * @param string|array $cover_scene_list 封面广告场景值（逗号分隔字符串或数组）
     * @return mixed
     */
    function setCoverAdposScene($authorizer_appid, $cover_scene_list)
    {
        if (is_array($cover_scene_list)) {
            $cover_scene_list = implode(',', $cover_scene_list);
        }
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [
            'cover_scene_list' => trim((string)$cover_scene_list),
        ], [
            'action' => 'agency_set_cover_adpos_scene'
        ]);
    }

    /**
     * 创建广告单元
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/ams/ad-mgnt/api_agencycreateadunit.html
     * @param string $authorizer_appid 授权小程序 APPID
     * @param string $name 广告单元名称
     * @param string $type 广告单元类型
     * @param int $tmpl_type 模板广告固定模板样式编号
     * @param string $tmpl_id 模板广告自定义模板 ID
     * @param int $unlock_reward_duration 激励视频解锁激励时长（15/30）
     * @return mixed
     */
    function agencyCreateAdunit($authorizer_appid, $name, $type, $tmpl_type = 0, $tmpl_id = '', $unlock_reward_duration = 0)
    {
        $data = [
            'name' => $name,
            'type' => $type,
        ];
        if (!empty($tmpl_type)) {
            $data['tmpl_type'] = intval($tmpl_type);
        }
        if (!empty($tmpl_id)) {
            $data['tmpl_id'] = $tmpl_id;
        }
        if (!empty($unlock_reward_duration)) {
            $data['unlock_reward_duration'] = intval($unlock_reward_duration);
        }
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', $data, [
            'action' => 'agency_create_adunit'
        ]);
    }

    /**
     * 更新广告单元
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/ams/ad-mgnt/api_agencyupdateadunit.html
     * @param string $authorizer_appid 授权小程序 APPID
     * @param string $ad_unit_id 广告单元 ID
     * @param string $name 广告单元名称
     * @param string $status 广告单元开关状态：AD_UNIT_STATUS_ON开通，AD_UNIT_STATUS_OFF关闭
     * @param int $tmpl_type 模板广告固定模板样式编号
     * @param string $tmpl_id 模板广告自定义模板 ID
     * @param int $unlock_reward_duration 激励视频解锁激励时长（15/30）
     * @return mixed
     */
    function agencyUpdateAdunit($authorizer_appid, $ad_unit_id, $name, $status, $tmpl_type = 0, $tmpl_id = '', $unlock_reward_duration = 0)
    {
        $data = [
            'ad_unit_id' => $ad_unit_id,
            'name' => $name,
            'status' => $status,
        ];
        if (!empty($tmpl_type)) {
            $data['tmpl_type'] = intval($tmpl_type);
        }
        if (!empty($tmpl_id)) {
            $data['tmpl_id'] = $tmpl_id;
        }
        if (!empty($unlock_reward_duration)) {
            $data['unlock_reward_duration'] = intval($unlock_reward_duration);
        }
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', $data, [
            'action' => 'agency_update_adunit'
        ]);
    }

    /**
     * 获取广告单元代码
     * @param $authorizer_appid
     * @param $ad_unit_id string 广告位 ID
     * @return mixed
     */
    function getAdunitCode($authorizer_appid, $ad_unit_id)
    {
        $data = [
            'ad_unit_id' => $ad_unit_id,
        ];
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', $data, [
            'action' => 'agency_get_adunit_code'
        ]);
    }

    /**
     * 获取小程序广告汇总数据
     * @param $authorizer_appid string 小程序 APPID
     * @param $page
     * @param $page_size
     * @param $start_date string 获取数据的开始时间 yyyy-mm-dd
     * @param $end_date string 获取数据的结束时间 yyyy-mm-dd
     * @param $ad_slot string 广告位类型名称
     * @return mixed
     */
    function getAdposGenenral($authorizer_appid, $page, $page_size, $start_date, $end_date, $ad_slot = '')
    {
        $data = [
            'page' => intval($page),
            'page_size' => intval($page_size),
            'start_date' => $start_date,
            'end_date' => $end_date,
        ];
        if (!empty($ad_slot)) {
            $data['ad_slot'] = $ad_slot;
        }
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('wxa/operationams', $data, ['action' => 'agency_get_adpos_genenral']);
    }

    /**
     * 获取服务商广告汇总数据
     * @param $page
     * @param $page_size
     * @param $start_date string 获取数据的开始时间 yyyy-mm-dd
     * @param $end_date string 获取数据的结束时间 yyyy-mm-dd
     * @param $ad_slot string 广告位类型名称
     * @return mixed
     */
    function getAgencyAdsStat($page, $page_size, $start_date, $end_date, $ad_slot = '')
    {
        $data = [
            'page' => intval($page),
            'page_size' => intval($page_size),
            'start_date' => $start_date,
            'end_date' => $end_date,
        ];
        if (!empty($ad_slot)) {
            $data['ad_slot'] = $ad_slot;
        }
        return $this->openApp->httpPostJson('wxa/getdefaultamsinfo', $data, ['action' => 'get_agency_ads_stat']);
    }

    /**
     * 获取小程序结算收入数据
     *
     * @param $authorizer_appid string 小程序 APPID
     * @param $page
     * @param $page_size
     * @param $start_date
     * @param $end_date
     * @return mixed
     */
    function getSettlement($authorizer_appid, $page, $page_size, $start_date, $end_date)
    {
        $data = [
            'page' => intval($page),
            'page_size' => intval($page_size),
            'start_date' => $start_date,
            'end_date' => $end_date,
        ];
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('wxa/operationams', $data, ['action' => 'agency_get_settlement']);
    }

    /**
     * 获取服务商结算收入数据
     *
     * @param $page
     * @param $page_size
     * @param $start_date
     * @param $end_date
     * @return mixed
     */
    function getAgencySettlement($page, $page_size, $start_date, $end_date)
    {
        $data = [
            'page' => intval($page),
            'page_size' => intval($page_size),
            'start_date' => $start_date,
            'end_date' => $end_date,
        ];
        return $this->openApp->httpPostJson('wxa/getdefaultamsinfo', $data, ['action' => 'get_agency_settled_revenue']);
    }

    // 广告屏蔽 START

    /**
     * 获取屏蔽的广告主
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/OpenApiDoc/ams/ad-black/GetBlackList.html
     * @param $authorizer_appid string 小程序 APPID
     * @return mixed
     */
    function getBlackList($authorizer_appid)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [], [
            'action' => 'agency_get_black_list'
        ]);
    }

    /**
     * 设置屏蔽的广告主
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/OpenApiDoc/ams/ad-black/SetBlackList.html
     * @param $authorizer_appid string 小程序 APPID
     * @param $op int 1：设置屏蔽 2：删除屏蔽
     * @param $list array 屏蔽列表，格式为 [{"type":1,"id":"xxx"}]，type枚举：1=公众号(id为微信号)，2=iOS应用(id为APPID)，3=安卓应用(id为应用宝包名)，4=小程序/小游戏(id为原始ID)
     * @return mixed
     */
    function setBlackList($authorizer_appid, $op, $list)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [
            'op' => intval($op),
            'list' => json_encode($list, JSON_UNESCAPED_UNICODE),
        ], [
            'action' => 'agency_set_black_list'
        ]);
    }

    /**
     * 获取行业屏蔽信息
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/OpenApiDoc/ams/ad-black/GetAmsCategoryBlackList.html
     * @param $authorizer_appid string 小程序 APPID
     * @return mixed
     */
    function getAmsCategoryBlackList($authorizer_appid)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [], [
            'action' => 'agency_get_mp_amscategory_blacklist'
        ]);
    }

    /**
     * 设置行业屏蔽信息
     * @see https://developers.weixin.qq.com/doc/oplatform/openApi/OpenApiDoc/ams/ad-black/SetAmsCategoryBlackList.html
     * @param $authorizer_appid string 小程序 APPID
     * @param $ams_category string 屏蔽的行业类别，多个用|分隔，如：CHESS|ADULT_SUPPLIES
     *        枚举值：CHESS(棋牌游戏)、ADULT_SUPPLIES(成人用品)、MEDICAL_HEALTH(医疗健康)、
     *        INSURANCE(保险)、SECURITES(证券)、LOAN(贷款)、LIVING_SERVICES_BEAUTY(生活服务-丽人)、
     *        LIVING_SERVICES_ENTERTAINMENT(生活服务-休闲娱乐)、LIVING_SERVICES_OTHERS(生活服务-其他)、
     *        FOOD_INDUSTRY(餐饮)、RETAIL_AND_GENERAL_MERCHANDISE(零售和百货)、FOOD_AND_DRINK(食品饮料)、
     *        TECHNICAL_SERVICE(通讯与IT服务)
     * @return mixed
     */
    function setAmsCategoryBlackList($authorizer_appid, $ams_category)
    {
        $miniProgramApp = $this->miniProgramApp($authorizer_appid);
        return $miniProgramApp->httpPostJson('/wxa/operationams', [
            'ams_category' => $ams_category,
        ], [
            'action' => 'agency_set_mp_amscategory_blacklist'
        ]);
    }

    // 广告屏蔽 END
}