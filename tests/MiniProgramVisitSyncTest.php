<?php

declare(strict_types=1);

use EasyWeChat\Kernel\Exceptions\HttpException;
use think\App;
use think\event\LogRecord;
use think\facade\Db;
use app\wechat\service\open\MiniProgramAgency;
use app\wechat\service\open\OpenAuthorizerService as Visits;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__, 3) . '/vendor/autoload.php';

/**
 * 检查离线同步结果。
 * @param bool $ok 断言结果
 * @param string $label 测试项
 * @return void
 * @throws RuntimeException
 */
function checkVisit(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}

/** 仅提供模拟的微信日趋势响应。 */
class VisitFakeAgency extends MiniProgramAgency
{
    /** @var array|Throwable|null null 模拟网络异常 */
    public $response;

    /** @var array 实际查询的日期 */
    public $calls = [];

    /** 跳过微信初始化。 */
    public function __construct()
    {
    }

    /**
     * 模拟查询单日数据。
     * @param string $begin_date 开始日期
     * @param string $end_date 结束日期
     * @return array
     * @throws Throwable
     */
    public function getDailyVisitTrend($begin_date, $end_date)
    {
        $this->calls[] = [$begin_date, $end_date];
        if ($this->response instanceof Throwable) {
            throw $this->response;
        }
        if ($this->response === null) {
            throw new RuntimeException('模拟超时');
        }
        return $this->response;
    }
}

$app = new App(dirname(__DIR__, 3));
$app->initialize();
$app->config->set([
    'default' => 'visit_test',
    'connections' => ['visit_test' => ['type' => 'sqlite', 'database' => ':memory:', 'prefix' => '']],
], 'database');
checkVisit(Db::connect()->getConfig('database') === ':memory:', '仅允许内存数据库');
$table = 'wechat_open_authorizer';
Db::execute("CREATE TABLE $table (id INTEGER PRIMARY KEY, authorizer_appid TEXT, name TEXT,
    account_type INTEGER, authorization_status INTEGER, session_cnt INTEGER DEFAULT 0, visit_pv INTEGER DEFAULT 0,
    visit_uv INTEGER DEFAULT 0, visit_uv_new INTEGER DEFAULT 0, visit_date TEXT, visit_update_time INTEGER DEFAULT 0,
    update_time INTEGER)");
foreach (['a', 'b', 'c', 'official'] as $appid) {
    Db::name($table)->insert([
        'authorizer_appid' => $appid, 'name' => $appid, 'update_time' => 123, 'account_type' => (int) ($appid !== 'official'),
        'authorization_status' => (int) ($appid !== 'b'), 'visit_pv' => 15, 'visit_date' => '2024-01-01',
    ]);
}
$agency = new VisitFakeAgency();
$date = date('Y-m-d', strtotime('yesterday'));
$day = str_replace('-', '', $date);
$targets = Visits::getVisitSyncTargets();
checkVisit($targets['max_date'] === $date && array_column($targets['items'], 'name') === ['c', 'b', 'a'], '全量名单');
foreach (['official', 'unknown'] as $appid) {
    checkVisit(!Visits::syncVisitData($appid, $date, $agency)['status'], '拒绝非小程序');
}
foreach (['2024-02-31', date('Y-m-d'), date('Y-m-d', strtotime('tomorrow')), '2024-1-1', ''] as $invalid) {
    checkVisit(!Visits::syncVisitData('a', $invalid, $agency)['status'], '拒绝非法日期');
}
$result = Visits::syncVisitData('b', $date, $agency);
checkVisit(!$agency->calls && $result['data']['result'] === 'unauthorized', '未授权不请求微信');
checkVisit(Db::name($table)->where('name', 'b')->value('visit_date') === null, '未授权清除日期');
checkVisit(!$result['data']['authorization_changed'], '本地未授权不重复记录授权变更');
checkVisit((int) Db::name($table)->where('name', 'b')->value('update_time') === 123, '本地清零不更新账号时间');
$row = ['ref_date' => $day, 'session_cnt' => 8, 'visit_pv' => '20', 'visit_uv' => 6, 'visit_uv_new' => 1];
$agency->response = ['list' => [$row]];
$result = Visits::syncVisitData('a', $date, $agency);
checkVisit($result['status'] && $agency->calls === [[$day, $day]], '单次查询同一天');
checkVisit(Visits::syncVisitData('a', $date, $agency)['status'], '重复同步');
$saved = Db::name($table)->where('name', 'a')->find();
checkVisit(!$result['data']['authorization_changed'] && (int) $saved['update_time'] === 123, '普通刷新不改账号时间');
checkVisit($saved['visit_date'] === $date && $saved['visit_update_time'] > 0, '保存统计日期与同步时间');
foreach (['visit_pv', 'session_cnt', 'visit_uv', 'visit_uv_new'] as $field) {
    checkVisit((int) $saved[$field] === (int) $row[$field], '保存 ' . $field);
    checkVisit(Visits::visitOrder(true, $field) === [$field => 'desc', 'id' => 'desc'], '排序 ' . $field);
}
checkVisit(Visits::visitOrder(true, 'id') === ['id' => 'desc'], '最新授权按 ID 倒序');
checkVisit(Visits::visitOrder(false, 'visit_uv') === ['id' => 'desc'], '公众号维持 ID 顺序');
checkVisit(Visits::visitOrder(true, 'unknown') === Visits::visitOrder(true, 'visit_pv'), '非法字段回退');
$errors = [];
$app->event->listen(LogRecord::class, function (LogRecord $event) use (&$errors) {
    if ($event->type === 'error') {
        $errors[] = $event->message;
    }
});
foreach ([null, new HttpException('mock-credential', null, ['errcode' => 40001]),
    new HttpException('mock-credential'), new RuntimeException('模拟请求失败 access_token=mock-credential'),
    ['errcode' => -1], ['list' => []], ['list' => [['ref_date' => $day]]],
    ['list' => [['ref_date' => '20000101'] + $row]], ['list' => [['visit_uv' => -1] + $row]],
    ['list' => [['session_cnt' => '1.2'] + $row]]] as $response) {
    $agency->response = $response;
    $result = Visits::syncVisitData('a', $date, $agency);
    checkVisit(!$result['status'] && $result['data'] === [], '异常响应失败且无冗余载荷');
    checkVisit(strpos($result['msg'], 'mock-credential') === false, '错误提示不包含凭证');
    checkVisit(Db::name($table)->where('name', 'a')->find() === $saved, '保留原记录');
}
$log = implode(' ', $errors);
checkVisit(strpos($log, 'mock-credential') === false, '异常日志不包含凭证');
checkVisit(strpos($log, "appid=a date=$date") !== false && strpos($log, '40001') !== false, '记录账号、日期和微信错误码');
checkVisit(strpos($log, HttpException::class) !== false && strpos($log, '模拟请求失败') !== false, '记录异常类型及摘要');

$agency->response = new HttpException('模拟刷新令牌失败', null, ['errcode' => 61003]);
$result = Visits::syncVisitData('a', $date, $agency);
checkVisit($result['status'] && $result['data']['result'] === 'unauthorized', '刷新令牌时确认取消授权');
checkVisit($result['data']['authorization_changed'], '取消授权需要审计');
$revoked = Db::name($table)->where('name', 'a')->find();
foreach (['session_cnt', 'visit_pv', 'visit_uv', 'visit_uv_new', 'visit_update_time', 'authorization_status'] as $field) {
    checkVisit((int) $revoked[$field] === 0, '令牌异常清零 ' . $field);
}
checkVisit($revoked['visit_date'] === null && $revoked['update_time'] > 123, '清空日期并更新授权变更时间');
Db::name($table)->where('name', 'a')->update(['authorization_status' => 1, 'visit_pv' => 20]);
$agency->response = ['list' => [[
    'ref_date' => '20230101', 'visit_pv' => 0, 'visit_uv' => 0, 'visit_uv_new' => 0, 'session_cnt' => 0,
]]];
checkVisit(Visits::syncVisitData('a', '2023-01-01', $agency)['status'], '历史零访问可覆盖');
checkVisit(Db::name($table)->where('name', 'a')->value('visit_date') === '2023-01-01', '零访问有日期');
$agency->response = ['errcode' => 61003];
checkVisit(Visits::syncVisitData('c', $date, $agency)['data']['result'] === 'unauthorized', '微信明确取消授权');
$cleared = Db::name($table)->where('name', 'c')->find();
checkVisit(!$cleared['authorization_status'] && !$cleared['visit_pv'] && !$cleared['visit_date'], '取消授权清零');
$ids = Db::name($table)->where('account_type', 1)->order(Visits::visitOrder(true, null))->page(2, 2)->column('id');
checkVisit(array_map('intval', $ids) === [1], '同值按 ID 降序后分页');
echo "小程序访问数据同步与排序测试通过\n";
