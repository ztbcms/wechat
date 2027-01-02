<?php
/**
 * Author: Jayin Taung <tonjayin@gmail.com>
 */

namespace app\wechat\service\open;

use EasyWeChat\Kernel\Exceptions\HttpException;
use Throwable;
use app\common\service\BaseService;
use app\wechat\libs\utils\RequestUtils;
use app\wechat\model\open\OpenAuthorizer;
use app\wechat\service\OpenService;

/** 微信开放平台授权账号同步服务。 */
class OpenAuthorizerService extends BaseService
{
    /** 小程序访问数据允许排序的指标。 */
    private const VISIT_FIELDS = ['session_cnt', 'visit_pv', 'visit_uv', 'visit_uv_new'];

    /**
     * 将列表排序映射为固定字段，同值按 ID 倒序。
     * @param bool $miniProgram 是否小程序
     * @param mixed $field 排序选项
     * @return array
     */
    public static function visitOrder(bool $miniProgram, $field): array
    {
        if (!$miniProgram || $field === 'id') {
            return ['id' => 'desc'];
        }
        $field = in_array($field, self::VISIT_FIELDS, true) ? $field : 'visit_pv';
        return [$field => 'desc', 'id' => 'desc'];
    }

    /**
     * 获取全部小程序的同步前快照，独立于列表筛选和分页。
     * @return array
     * @throws \think\db\exception\DbException
     */
    public static function getVisitSyncTargets(): array
    {
        $items = OpenAuthorizer::where('account_type', OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM)
            ->field('name,authorizer_appid,authorization_status,visit_date,visit_pv')
            ->order('id', 'desc')->select()->toArray();
        return ['max_date' => date('Y-m-d', strtotime('yesterday')), 'items' => $items];
    }

    /**
     * 仅接受指定日期的完整单日数据，避免用缺失值覆盖已有统计。
     * @param array $response 微信响应
     * @param string $day 查询日期 Ymd
     * @return array|null
     */
    private static function parseDailyVisitTrend(array $response, string $day): ?array
    {
        $row = $response['list'][0] ?? null;
        if (!is_array($row) || (string) ($row['ref_date'] ?? '') !== $day) {
            return null;
        }
        $values = [];
        foreach (self::VISIT_FIELDS as $field) {
            $value = $row[$field] ?? null;
            if ((!is_int($value) && !is_string($value)) || !ctype_digit((string) $value) || $value > 4294967295) {
                return null;
            }
            $values[$field] = (int) $value;
        }
        return $values;
    }

    /**
     * 同步一个小程序的访问数据。仅明确未授权时清零，临时失败不写库。
     * @param string $appid 授权账号
     * @param string $date 数据日期 Y-m-d
     * @param MiniProgramAgency|null $agency 可注入的微信客户端
     * @return array
     */
    public static function syncVisitData(string $appid, string $date, ?MiniProgramAgency $agency = null): array
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1000-01-01' || $date >= date('Y-m-d')) {
            return self::createReturn(false, [], '请选择有效日期，最晚可选昨日');
        }
        try {
            $account = OpenAuthorizer::getByAuthorizerAppid($appid);
            if (!$account || (int) $account->account_type !== OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM) {
                return self::createReturn(false, [], '小程序不存在');
            }
            $wasAuthorized = (int) $account->authorization_status === OpenAuthorizer::AUTHORIZATION_STATUS_YES;
            $authorized = $wasAuthorized;
            if ($wasAuthorized) {
                $day = $parsed->format('Ymd');
                try {
                    $client = $agency ?? OpenService::getInstnace()->miniProgramAgency($appid);
                    $response = $client->getDailyVisitTrend($day, $day);
                } catch (HttpException $e) {
                    // 刷新授权令牌失败时，SDK 把微信错误放在异常内。
                    $response = $e->formattedResponse;
                    if (!is_array($response) || !RequestUtils::isUnauthorizationErrorCode($response)) {
                        throw $e;
                    }
                }
                if (!is_array($response)) {
                    trace("微信访问数据响应异常 appid=$appid date=$date", 'error');
                    return self::createReturn(false, [], '微信响应异常');
                }
                $authorized = !RequestUtils::isUnauthorizationErrorCode($response);
                if ($authorized && !RequestUtils::isRquestSuccessed($response)) {
                    $code = (int) ($response['errcode'] ?? $response['ret'] ?? 0);
                    trace("微信访问数据请求失败 appid=$appid date=$date errcode=$code", 'error');
                    return self::createReturn(false, [], RequestUtils::buildErrorMsg($response) ?: '微信请求失败');
                }
            }
            if ($authorized) {
                $values = self::parseDailyVisitTrend($response, $day);
                if ($values === null) {
                    return self::createReturn(false, [], '当日数据为空、不完整或日期不符');
                }
                $values['visit_date'] = $date;
                $values['visit_update_time'] = time();
            } else {
                $values = array_fill_keys(self::VISIT_FIELDS, 0);
                $values['visit_date'] = null;
                $values['visit_update_time'] = 0;
                $values['authorization_status'] = OpenAuthorizer::AUTHORIZATION_STATUS_NO;
            }
            $authorizationChanged = $wasAuthorized && !$authorized;
            if (!$authorizationChanged) {
                $account->isAutoWriteTimestamp(false);
            }
            if (!$account->save($values)) {
                trace("小程序访问数据保存失败 appid=$appid date=$date", 'error');
                return self::createReturn(false, [], '访问数据保存失败');
            }
        } catch (Throwable $e) {
            // SDK 的异常原文可能携带令牌或完整响应，只保留微信错误码。
            $hint = '同步异常，请稍后重试';
            if ($e instanceof HttpException) {
                $code = is_array($e->formattedResponse) ? ($e->formattedResponse['errcode'] ?? null) : null;
                $hint = is_numeric($code) ? '微信请求失败，错误码 ' . (int) $code : '微信请求失败，请稍后重试';
                $detail = $hint;
            } else {
                $detail = preg_replace(
                    '/(?:https?:\/\/|token|secret|password|authorization|ticket).*/is',
                    '[已隐藏]',
                    $e->getMessage()
                );
            }
            trace(sprintf('小程序访问同步失败 appid=%s date=%s %s %s', $appid, $date, get_class($e), $detail), 'error');
            return self::createReturn(false, [], $hint);
        }
        $values['authorization_changed'] = $authorizationChanged;
        $values['result'] = $authorized ? 'success' : 'unauthorized';
        $values['id'] = $account->id;
        return self::createReturn(true, $values, $authorized ? '同步成功' : '未授权，已清零');
    }

    /**
     * 同步授权用户信息
     * @param $authorizer_appid
     * @return array
     */
    static function syncAuthorizerInfo($authorizer_appid)
    {
        $authorizer = OpenAuthorizer::where(['authorizer_appid' => $authorizer_appid])->find();
        $open = OpenService::getInstnace();
        $resp = $open->getOpenApp()->getAuthorizer($authorizer_appid);
        if (!RequestUtils::isRquestSuccessed($resp)) {
            // 未授权或者授权已取消
            if (RequestUtils::isUnauthorizationErrorCode($resp) && $authorizer) {
                $authorizer->save([
                    'authorization_status' => OpenAuthorizer::AUTHORIZATION_STATUS_NO
                ]);
            }
            return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
        }
        // 不存在
        if (!$authorizer) {
            $authorizer = new OpenAuthorizer();
        }
        $authorizerInfo = $resp['authorizer_info'];
        $data = [
            'authorizer_appid' => $authorizer_appid,
            'name' => $authorizerInfo['nick_name'] ?? '',
            'head_img' => $authorizerInfo['head_img'] ?? '',
            'account_type' => isset($authorizerInfo['MiniProgramInfo']) ? OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM : OpenAuthorizer::ACCOUNT_TYPE_OFFICIAL_ACCOUNT,
            'account_status' => $authorizerInfo['account_status'] ?? 0,
            'is_verify' => $authorizerInfo['verify_type_info']['id'] >= 0 ? OpenAuthorizer::IS_VERTIFY_YES : OpenAuthorizer::IS_VERTIFY_NO,
            'qrcode_url' => $authorizerInfo['qrcode_url'] ?? '',
            'authorizer_info' => json_encode($resp['authorizer_info'] ?? '{}'),
            'authorization_info' => json_encode($resp['authorization_info'] ?? '{}'),
            'authorization_status' => OpenAuthorizer::AUTHORIZATION_STATUS_YES,
        ];

        $res = $authorizer->save($data);
        if ($res) {
            return self::createReturn(true, $resp, '同步成功');
        }
        return self::createReturn(false, null, '保存数据失败');
    }

    /**
     * 批量同步授权用户信息
     * @return void
     */
    static function batchSyncAuthorizerInfo($offset = 0, $count = 100)
    {
        $open = OpenService::getInstnace();
        // 获取授权列表
        $resp = $open->getOpenApp()->getAuthorizers($offset, $count);
        if (!RequestUtils::isRquestSuccessed($resp)) {
            return self::createReturn(false, $resp, RequestUtils::buildErrorMsg($resp));
        }
        $total_count = $resp['total_count'];
        $ret = [
            'offset' => intval($offset),
            'count' => intval($count),
            'total_count' => intval($total_count),
        ];
        foreach ($resp['list'] as $authorizer) {
            self::syncAuthorizerInfo($authorizer['authorizer_appid']);
        }

        return self::createReturn(true, $ret, '同步完成');
    }

}