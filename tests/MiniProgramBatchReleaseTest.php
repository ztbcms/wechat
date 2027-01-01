<?php

declare(strict_types=1);

use think\App;
use think\facade\Db;
use app\common\service\kv\KV;
use app\wechat\libs\open\CacheKeyBuilder;
use app\wechat\service\open\MiniProgramAgency;
use app\wechat\service\open\MiniProgramBatchReleaseService;
use app\wechat\service\open\MiniProgramReleaseCandidates;
use app\wechat\service\open\MiniProgramVersionException;
use app\wechat\service\open\MiniProgramVersionService;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__, 3) . '/vendor/autoload.php';

/**
 * 离线断言，不依赖 PHP assert 开关。
 * @param bool $ok 结果
 * @param string $message 检查项
 * @return void
 * @throws RuntimeException
 */
function checkRelease(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

/** 只模拟实际用到的微信接口，禁止创建真实客户端。 */
class BatchReleaseFakeAgency extends MiniProgramAgency
{
    /** @var array 审核响应 */
    public $audit = [
        'auditid' => '9007199254740993', 'user_version' => '1.3.0', 'status' => 0, 'submit_audit_time' => 1700000000,
    ];

    /** @var array|null 版本响应，null 模拟传输异常 */
    public $versions = [
        'release_info' => ['release_version' => '1.2.0', 'release_time' => 1700000000],
        'exp_info' => ['exp_version' => '1.4.0', 'exp_time' => 1700000000],
    ];

    /** @var array|null 发布响应，null 模拟超时 */
    public $response = ['errcode' => 0];

    /** @var int 发布调用次数 */
    public $calls = 0;

    /** @var int 服务状态查询次数 */
    public $visits = 0;

    /** 禁止初始化微信连接。 */
    public function __construct()
    {
    }

    /** @return array 版本信息 */
    public function getVersionInfo()
    {
        if ($this->versions === null) {
            throw new RuntimeException('https://example.invalid/?access_token=fixture_secret');
        }
        return $this->versions;
    }

    /** @return array 审核状态 */
    public function getLatestAuditStatus()
    {
        return $this->audit;
    }

    /** @return array 服务状态 */
    public function getVisitStatus()
    {
        $this->visits++;
        return ['status' => 1];
    }

    /**
     * @return array
     * @throws RuntimeException
     */
    public function release()
    {
        $this->calls++;
        if ($this->response === null) {
            throw new RuntimeException('模拟超时');
        }
        return $this->response;
    }
}

/** 模拟发布后读取缓存成功、尚未同步、失败。 */
class BatchReleaseFakeVersions extends MiniProgramVersionService
{
    /** @var string 模拟线上版本 */
    public $online = '1.3.0';

    /**
     * @param string $appid 测试账号
     * @param bool $requireWrite 是否要求写入
     * @return array
     * @throws RuntimeException
     */
    public function refreshVersionCache(string $appid, bool $requireWrite = true): array
    {
        if (!$this->online) {
            throw new RuntimeException('刷新失败');
        }
        return ['release_info' => ['version' => $this->online]];
    }
}

$app = new App(dirname(__DIR__, 3));
$app->initialize();
$agency = new BatchReleaseFakeAgency();
$versions = new BatchReleaseFakeVersions($agency);
$service = new MiniProgramBatchReleaseService($agency, $versions);
$audit = $agency->audit;
$online = $agency->versions;
$expected = [
    'expected_auditid' => $audit['auditid'],
    'expected_audit_version' => '1.3.0',
    'expected_release_version' => '1.2.0',
];
foreach (['ready', 'rejected', 'reviewing', 'withdrawn', 'delayed', 'other_status'] as $status => $label) {
    $agency->audit['status'] = (string) $status;
    $check = $service->checkVersion('wx1');
    checkRelease($check['check_status'] === $label && $check['can_release'] === ($status === 0), $label);
}
foreach ([
    [[], $audit, 'query_failed'],
    [['errcode' => 61003], $audit, 'query_failed'],
    [$online, ['errcode' => 85058], 'no_audit'],
    [$online, ['errcode' => -1], 'query_failed'],
    [$online, ['status' => null] + $audit, 'query_failed'],
    [$online, ['auditid' => null] + $audit, 'incomplete'],
    [$online, ['user_version' => '1.2.0'] + $audit, 'same_version'],
    [['release_info' => null], $audit, 'query_failed'],
    [['release_info' => []], $audit, 'incomplete'],
] as [$agency->versions, $agency->audit, $state]) {
    checkRelease($service->checkVersion('wx1')['check_status'] === $state, $state);
    checkRelease($service->releaseOne('wx1', $expected)['release_status'] !== 'success', $state);
}
$agency->versions = $online;
$agency->audit = $audit;
foreach (array_keys($expected) as $key) {
    checkRelease($service->releaseOne('wx1', [$key => '变更'] + $expected)['release_status'] === 'skipped', $key);
}
unset($agency->versions['release_info']);
checkRelease($service->checkVersion('wx1')['check_status'] === 'first_release', '首次发布');
checkRelease($service->releaseOne('wx1', $expected)['release_status'] === 'skipped', '首次发布不能沿用旧快照');
checkRelease(!$agency->calls && !$agency->visits, '只读预检不发布、不查询服务状态');
$first = ['expected_release_version' => ''] + $expected;
checkRelease($service->releaseOne('wx1', $first)['release_status'] === 'success', '首次发布需明确空版本');
$agency->versions = $online;
$full = $versions->getVersionInfo();
checkRelease($full['release_info']['visit_status'] === 1 && $full['exp_info']['version'] === '1.4.0'
    && $full['audit_info']['auditid'] === $audit['auditid'], '单个版本管理完整快照');

$agency->versions = ['errcode' => 61003, 'errmsg' => 'api unauthorized'];
try {
    $versions->getVersionInfo();
    throw new RuntimeException('应返回微信业务错误');
} catch (MiniProgramVersionException $e) {
    checkRelease($e->getCode() === 61003 && strpos($e->getMessage(), 'api unauthorized') !== false, '单页错误');
}
$check = $service->checkVersion('wx1');
checkRelease($check['wechat_errcode'] === 61003 && strpos($check['check_message'], 'api unauthorized') !== false, '预检错误');
$agency->versions = null;
$check = $service->checkVersion('wx1');
checkRelease(!$check['can_release'] && strpos(json_encode($check), 'fixture_secret') === false, '底层异常脱敏');
checkRelease(strpos(json_encode(trace()), 'fixture_secret') === false, '日志脱敏');
$agency->versions = $online;
unset($agency->versions['exp_info']['exp_time'], $agency->versions['release_info']['release_time']);
unset($agency->audit['submit_audit_time']);
$partial = $versions->getVersionInfo();
checkRelease($partial['exp_info']['time'] === '—' && $partial['release_info']['time'] === '—'
    && $partial['audit_info']['submit_audit_time'] === '—', '缺少展示时间不影响版本管理');
$agency->audit = ['auditid' => '0', 'user_version' => '0'] + $audit;
$zero = $service->checkVersion('wx1');
checkRelease($zero['can_release'] && $zero['auditid'] === '0' && $zero['audit_version'] === '0', '保留字符串零');
$agency->versions = $online;
$agency->audit = $audit;
$agency->response = ['errcode' => 85019, 'errmsg' => 'review pending'];
$failure = $service->releaseOne('wx1', $expected);
checkRelease(strpos($failure['reason'], 'review pending') !== false && $failure['wechat_errcode'] === 85019, '发布原因');
$agency->response['errmsg'] = 'https://example.invalid/?access_token=fixture_secret';
checkRelease(strpos($service->releaseOne('wx1', $expected)['reason'], 'fixture_secret') === false, '微信错误脱敏');

foreach ([
    [null, '', 'unknown', 'not_attempted'],
    [[], '', 'unknown', 'not_attempted'],
    [['errcode' => false], '', 'unknown', 'not_attempted'],
    [['errcode' => 'bad'], '', 'unknown', 'not_attempted'],
    [['errcode' => '0'], '1.3.0', 'success', 'updated'],
    [['errcode' => 61003], '', 'failed', 'not_attempted'],
    [['errcode' => 0], '', 'success', 'failed'],
    [['errcode' => 0], '1.2.0', 'success', 'pending'],
    [['errcode' => 0], '1.3.0', 'success', 'updated'],
] as [$agency->response, $versions->online, $state, $cache]) {
    $before = $agency->calls;
    $result = $service->releaseOne('wx1', $expected);
    checkRelease($result['release_status'] === $state && $result['cache_status'] === $cache, $state . '/' . $cache);
    checkRelease($agency->calls === $before + 1, '禁止自动重发');
}
[$lines, $dup] = MiniProgramReleaseCandidates::parseAppids(" wx1 \r\n\nwx1\nwx2");
checkRelease($lines === ['wx1' => 1, 'wx2' => 4] && $dup === 1, '去重与原始行号');
echo "版本检查与发布测试通过\n";

if (!extension_loaded('pdo_sqlite')) {
    echo "缺少 pdo_sqlite，跳过内存名单测试\n";
    exit(0);
}
$app->config->set([
    'default' => 'release_test',
    'connections' => ['release_test' => ['type' => 'sqlite', 'database' => ':memory:', 'prefix' => '']],
], 'database');
checkRelease(Db::connect()->getConfig('database') === ':memory:', '仅允许内存数据库');
Db::execute('CREATE TABLE wechat_open_authorizer (id INTEGER PRIMARY KEY, authorizer_appid TEXT, name TEXT,
    account_type INTEGER, authorization_status INTEGER, authorization_info TEXT)');
Db::execute('CREATE TABLE wechat_open_wxcallback_biz (authorizer_appid TEXT, event TEXT, create_time INTEGER)');
foreach (range(1, 63) as $i) {
    Db::name('wechat_open_authorizer')->insert([
        'name' => '测试' . $i,
        'authorizer_appid' => 'wx' . $i,
        'account_type' => (int) ($i !== 61),
        'authorization_status' => (int) ($i !== 62),
        'authorization_info' => json_encode(['func_info' => [['funcscope_category' => ['id' => $i === 63 ? 30 : 18]]]]),
    ]);
}
$manual = MiniProgramReleaseCandidates::candidates(['source' => 'manual', 'appids' => "wx2\nwx2\nwx61\nwx62\nwx63\nwx64"]);
checkRelease($manual['items'][3]['valid'] && $manual['items'][3]['authorizer_appid'] === 'wx63',
    '本地权限集快照不作为拦截条件');
checkRelease($manual['valid_count'] === 2 && $manual['invalid_count'] === 3 && $manual['duplicate_count'] === 1, '账号校验');
$all = MiniProgramReleaseCandidates::candidates(['source' => 'all']);
checkRelease($all['valid_count'] === 61 && $all['total'] === 61, '跨页读取授权中小程序');
$day = '2026-12-31';
foreach ([['wx1', 0], ['wx1', 1], ['wx2', 86399], ['wx3', 86400], ['wx4', -1]] as [$appid, $seconds]) {
    Db::name('wechat_open_wxcallback_biz')->insert([
        'authorizer_appid' => $appid,
        'event' => 'weapp_audit_success',
        'create_time' => strtotime($day) + $seconds,
    ]);
}
$event = MiniProgramReleaseCandidates::candidates(['source' => 'event', 'start_date' => $day, 'end_date' => $day]);
checkRelease(array_column($event['items'], 'authorizer_appid') === ['wx2', 'wx1']
    && $event['items'][1]['last_event_time'] === $day . ' 00:00:01', '事件去重、排序与日期边界');
$empty = MiniProgramReleaseCandidates::candidates([
    'source' => 'event', 'start_date' => '2026-12-01', 'end_date' => '2026-12-01',
]);
checkRelease($empty['items'] === [] && !$empty['valid_count'], '无事件返回空名单');
foreach ([['2026-02-29', '2026-03-01'], ['2026-03-01', '2026-02-28']] as [$start, $end]) {
    try {
        MiniProgramReleaseCandidates::candidates(['source' => 'event', 'start_date' => $start, 'end_date' => $end]);
        throw new RuntimeException('应拒绝异常日期');
    } catch (InvalidArgumentException $e) {
        checkRelease($e->getMessage() !== '', '日期校验提示');
    }
}
echo "内存名单测试通过\n";

Db::execute('CREATE TABLE kv (id INTEGER PRIMARY KEY, key TEXT, value TEXT, create_time INTEGER, update_time INTEGER)');
$key = CacheKeyBuilder::makeVersionInfo('wx1');
$live = new MiniProgramBatchReleaseService($agency);
$agency->response = ['errcode' => 0];
$agency->versions = $online;
$live->checkVersion('wx1');
checkRelease(Db::name('kv')->count() === 0, '精简查询不写缓存');
$result = $live->releaseOne('wx1', $expected);
checkRelease($result['cache_status'] === 'pending', '成功但线上版本暂未同步');
$cached = KV::getKv($key);
checkRelease(json_decode($cached, true) === $full, '缓存包含完整版本数据');
$agency->versions['release_info']['release_version'] = '1.3.0';
$live->checkVersion('wx1');
checkRelease(KV::getKv($key) === $cached, '预检保留已有快照');
(new MiniProgramVersionService($agency))->refreshVersionCache('wx1');
checkRelease(json_decode(KV::getKv($key), true)['release_info']['version'] === '1.3.0', '完整刷新覆盖旧版本');
echo "版本缓存测试通过\n";
