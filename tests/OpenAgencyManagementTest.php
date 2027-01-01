<?php

declare(strict_types=1);

use app\wechat\service\OpenService;
use EasyWeChat\Factory;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__, 3) . '/vendor/autoload.php';

/**
 * 不依赖 PHP 断言开关。
 * @param bool $ok
 * @param string $case
 * @return void
 * @throws RuntimeException
 */
function checkPlatform(bool $ok, string $case): void
{
    if (!$ok) {
        throw new RuntimeException($case);
    }
}

/**
 * 检查无效参数与传输错误。
 * @param callable $operation
 * @param string $exception
 * @return void
 * @throws RuntimeException
 */
function expectPlatformError(callable $operation, string $exception): void
{
    try {
        $operation();
    } catch (Throwable $e) {
        checkPlatform($e instanceof $exception, get_class($e) . ' ' . $e->getMessage());
        return;
    }
    throw new RuntimeException('未抛出 ' . $exception);
}

/** 隔离配置、票据和外部网络。 */
$service = new class extends OpenService {
    /** @var object 测试平台 */
    private $platform;

    /** 初始化模拟平台。 */
    public function __construct()
    {
        $this->platform = Factory::openPlatform(['app_id' => 'wx-test']);
        $this->platform->rebind('cache', new ArrayAdapter());
    }

    /**
     * @return object
     */
    public function getOpenApp()
    {
        return $this->platform;
    }
};
$history = [];
$mock = new MockHandler();
$stack = HandlerStack::create($mock);
$stack->push(Middleware::history($history));
$app = $service->getOpenApp();
$app->rebind('http_client', new Client(['handler' => $stack, 'base_uri' => 'https://api.weixin.qq.com/']));
$app->verify_ticket->setTicket('mock-ticket');
$app->access_token->setToken('mock-platform');
$agency = $service->openAgency();
$ok = ['errcode' => 0];
$cases = [
    ['getTemplateDraftList', [], 'GET', 'wxa/gettemplatedraftlist', null, ['draft_list' => []]],
    ['getTemplateList', [], 'GET', 'wxa/gettemplatelist', null, $ok + ['template_list' => [['template_id' => 0]]]],
    ['addToTemplate', [0, 0], 'POST', 'wxa/addtotemplate', ['draft_id' => 0, 'template_type' => 0], $ok],
    ['addToTemplate', [1, 1], 'POST', 'wxa/addtotemplate', ['draft_id' => 1, 'template_type' => 1], $ok],
    ['deleteTemplate', [0], 'POST', 'wxa/deletetemplate', ['template_id' => 0], $ok],
    ['getJumpDomainConfirmFile', [], 'POST', 'cgi-bin/component/get_domain_confirmfile', null,
        $ok + ['file_name' => 'example.txt', 'file_content' => "test\r\n"]],
];
foreach (['modifyServerDomain' => 'wxa_server_domain', 'modifyJumpDomain' => 'wxa_jump_h5_domain'] as $method => $key) {
    $path = 'cgi-bin/component/' . ($method === 'modifyServerDomain' ? 'modify_wxa_server_domain' : 'modify_wxa_jump_domain');
    $cases[] = [$method, ['get'], 'POST', $path, ['action' => 'get'], $ok + ['testing_' . $key => '']];
    foreach (['add', 'delete', 'set'] as $action) {
        $sync = $action === 'set';
        $cases[] = [$method, [$action, " A.test\r\na.test\n\nb.test ", $sync], 'POST', $path, [
            'action' => $action,
            $key => 'a.test;b.test',
            'is_modify_published_together' => $sync,
        ], $ok];
    }
    $cases[] = [$method, ['get'], 'POST', $path, ['action' => 'get'], ['errcode' => 1009, 'invalid_' . $key => 'x.test']];
}
foreach ($cases as [$method, $args, $verb, $path, $params, $result]) {
    $mock->append(new Response(200, [], json_encode($result)));
    checkPlatform($agency->$method(...$args) === $result, $method . ' 响应');
    $request = end($history)['request'];
    checkPlatform($request->getMethod() === $verb, $method . ' 方法');
    checkPlatform((string) $request->getUri() === 'https://api.weixin.qq.com/' . $path . '?access_token=mock-platform', $path);
    checkPlatform(($params === null ? '' : json_encode($params)) === (string) $request->getBody(), $method . ' 请求体');
}
$invalid = [
    ['addToTemplate', [-1, 0]], ['addToTemplate', [1, 2]], ['deleteTemplate', [-1]],
    ['modifyJumpDomain', ['invalid', 'a.test']], ['modifyServerDomain', ['set', ' ']],
];
foreach (['https://a.test', 'a.test/path', 'a.test:80', 'a.test;b.test', '127.0.0.1'] as $domain) {
    $invalid[] = ['modifyServerDomain', ['add', $domain]];
}
foreach (['modifyServerDomain' => 1000, 'modifyJumpDomain' => 300] as $method => $limit) {
    $invalid[] = [$method, ['add', implode(".test\n", range(0, $limit)) . '.test']];
}
foreach ($invalid as [$method, $args]) {
    expectPlatformError(function () use ($agency, $method, $args) {
        $agency->$method(...$args);
    }, InvalidArgumentException::class);
}
checkPlatform(count($history) === count($cases), '无效请求不得出站');
foreach (['invalid', '{}', '{"errcode":"bad","template_list":[]}', '{"errcode":0,"template_list":false}'] as $body) {
    $mock->append(new Response(200, [], $body));
    expectPlatformError([$agency, 'getTemplateList'], UnexpectedValueException::class);
}
$mock->append(new Response(200, [], '{"errcode":0}'));
expectPlatformError([$agency, 'getJumpDomainConfirmFile'], UnexpectedValueException::class);
$mock->append(new ConnectException('offline', new Request('GET', '/')));
expectPlatformError([$agency, 'getTemplateDraftList'], ConnectException::class);
echo "OpenAgencyManagementTest OK\n";
