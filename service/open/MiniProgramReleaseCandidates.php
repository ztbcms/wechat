<?php

namespace app\wechat\service\open;

use app\wechat\model\open\OpenAuthorizer;
use app\wechat\model\open\OpenWxcallbackBiz;
use DateTimeImmutable;
use InvalidArgumentException;

/** 从本地日志和授权表生成待检查名单，不返回授权凭据。 */
class MiniProgramReleaseCandidates
{
    /**
     * @param string $text 每行一个 APPID
     * @return array
     */
    public static function parseAppids(string $text): array
    {
        $lines = [];
        $duplicates = 0;
        foreach (preg_split('/\r\n?|\n/', $text) as $index => $line) {
            $id = trim($line);
            if ($id === '') {
                continue;
            }
            if (isset($lines[$id])) {
                $duplicates++;
            } else {
                $lines[$id] = $index + 1;
            }
        }
        return [$lines, $duplicates];
    }

    /**
     * @param mixed $value 服务器时区自然日
     * @return DateTimeImmutable
     * @throws InvalidArgumentException
     */
    private static function day($value): DateTimeImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($day && $day->format('Y-m-d') === $value) {
                return $day;
            }
        }
        throw new InvalidArgumentException('请选择有效的起止日期');
    }

    /**
     * @param OpenAuthorizer|null $account 本地账号
     * @return string 空字符串表示可继续检查
     */
    public static function invalidReason(?OpenAuthorizer $account): string
    {
        if (!$account) {
            return '未找到授权账号';
        }
        if ((int) $account->account_type !== OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM) {
            return '非小程序账号';
        }
        if ((int) $account->authorization_status !== OpenAuthorizer::AUTHORIZATION_STATUS_YES) {
            return '已取消授权';
        }
        foreach ($account->authorization_info['func_info'] ?? [] as $scope) {
            if ((int) ($scope['funcscope_category']['id'] ?? 0) === 18) {
                return '';
            }
        }
        return '缺少微信权限集 18，请同步账号详情并核对授权';
    }

    /**
     * @param array $input 名单来源和筛选条件
     * @return array
     * @throws InvalidArgumentException
     * @throws \think\db\exception\DbException
     */
    public static function candidates(array $input): array
    {
        $source = $input['source'] ?? '';
        $lines = $events = [];
        $duplicates = 0;
        $query = OpenAuthorizer::field('authorizer_appid,name,account_type,authorization_status,authorization_info');
        if ($source === 'all') {
            $query->where('account_type', OpenAuthorizer::ACCOUNT_TYPE_MINI_PROGRAM)
                ->where('authorization_status', OpenAuthorizer::AUTHORIZATION_STATUS_YES)->order('id', 'desc');
        } elseif ($source === 'manual' && is_string($input['appids'] ?? null)) {
            [$lines, $duplicates] = self::parseAppids($input['appids']);
            if (!$lines) {
                throw new InvalidArgumentException('请至少输入一个 APPID');
            }
            $query->whereIn('authorizer_appid', array_keys($lines));
        } elseif ($source === 'event') {
            $start = self::day($input['start_date'] ?? null);
            $end = self::day($input['end_date'] ?? null);
            if ($start > $end) {
                throw new InvalidArgumentException('开始日期不能晚于结束日期');
            }
            $records = OpenWxcallbackBiz::where('event', 'weapp_audit_success')
                ->where('create_time', '>=', $start->getTimestamp())
                ->where('create_time', '<', $end->modify('+1 day')->getTimestamp())
                ->field('authorizer_appid, MAX(create_time) AS last_event_time')
                ->group('authorizer_appid')->order(['last_event_time' => 'desc', 'authorizer_appid' => 'asc'])
                ->select();
            foreach ($records as $record) {
                $events[$record->authorizer_appid] = date('Y-m-d H:i:s', $record->last_event_time);
            }
            $query->whereIn('authorizer_appid', array_keys($events));
        } else {
            throw new InvalidArgumentException('请选择有效的名单来源');
        }
        $accounts = [];
        foreach ($query->select() as $account) {
            $accounts[$account->authorizer_appid] = $account;
        }
        $items = [];
        $valid = 0;
        foreach (array_keys($source === 'all' ? $accounts : ($lines ?: $events)) as $id) {
            $account = $accounts[$id] ?? null;
            $reason = self::invalidReason($account);
            $valid += (int) ($reason === '');
            $items[] = [
                'authorizer_appid' => (string) $id,
                'name' => $account->name ?? '',
                'last_event_time' => $events[$id] ?? null,
                'line_no' => $lines[$id] ?? null,
                'valid' => $reason === '',
                'reason' => $reason,
            ];
        }
        return [
            'items' => $items,
            'total' => count($items),
            'valid_count' => $valid,
            'invalid_count' => count($items) - $valid,
            'duplicate_count' => $duplicates,
        ];
    }
}
