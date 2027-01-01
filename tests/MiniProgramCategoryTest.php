<?php

declare(strict_types=1);

use app\wechat\service\open\MiniProgramAgency;
use app\wechat\service\open\MiniProgramCategoryException;
use app\wechat\service\open\MiniProgramCategoryService;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__, 3) . '/vendor/autoload.php';

/**
 * 不依赖 assert 配置的离线检查。
 * @param bool $ok
 * @param string $message
 * @return void
 * @throws RuntimeException
 */
function checkCategory(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

/**
 * 对非法输入检查业务异常及原始微信错误码。
 * @param callable $action
 * @param int $code
 * @return void
 * @throws RuntimeException
 */
function rejectCategory(callable $action, int $code = 0): void
{
    try {
        $action();
    } catch (MiniProgramCategoryException $e) {
        checkCategory($e->getCode() === $code, '错误码不符');
        return;
    }
    throw new RuntimeException('应拒绝本次操作');
}

/** 在 EasyWeChat 边界截获调用，不连接数据库或微信。 */
class CategoryFakeClient
{
    /** @var array 模拟响应 */
    public $responses = [];

    /** @var array 请求记录 */
    public $calls = [];

    /**
     * @param string $method
     * @param array $args
     * @return array
     * @throws RuntimeException
     */
    public function __call(string $method, array $args): array
    {
        $this->calls[] = [$method, $args];
        checkCategory(isset($this->responses[$args[0]]), '未预期的地址 ' . $args[0]);
        return $this->responses[$args[0]];
    }
}

$fake = new CategoryFakeClient();
$class = new ReflectionClass(MiniProgramAgency::class);
$agency = $class->newInstanceWithoutConstructor();
$property = $class->getProperty('miniProgramApp');
$property->setAccessible(true);
$property->setValue($agency, $fake);
$service = new MiniProgramCategoryService($agency);
$prefix = 'cgi-bin/wxopen/';
$list = ['categories' => [], 'limit' => 5, 'quota' => 3, 'category_limit' => 20, 'private' => 'omit'];
$tree = ['categories_list' => ['categories' => [
    ['id' => 0, 'children' => [8]],
    ['id' => 39, 'level' => 2, 'father' => 8, 'name' => '出国移民', 'sensitive_type' => 1,
        'qualify' => ['exter_list' => [['inner_list' => [['name' => '资质证明']]]]]],
    ['id' => 8, 'level' => 1, 'name' => '教育', 'children' => [39, 40]],
    ['id' => 40, 'level' => 2, 'father' => 8, 'name' => '示例'],
]]];
$fake->responses = [
    $prefix . 'getcategory' => &$list,
    $prefix . 'getallcategories' => $tree,
    $prefix . 'getcategoriesbytype' => $tree,
    $prefix . 'addcategory' => ['errcode' => 0],
    $prefix . 'modifycategory' => ['errcode' => 0],
    $prefix . 'deletecategory' => ['errcode' => 0],
    'cgi-bin/media/upload' => ['media_id' => 'image'],
    'wxa/get_category' => ['category_list' => []],
];
checkCategory(!isset($service->settings()['private']), '返回字段');
checkCategory($fake->calls[0] === ['httpGet', [$prefix . 'getcategory']], '实时查询');
checkCategory($service->options(0)[0]['children'][0]['value'] === 39, '父子顺序');
checkCategory(end($fake->calls) === ['httpPostJson', [$prefix . 'getcategoriesbytype', ['verify_type' => 0]]], '个人主体');
$service->submit('add', 8, 40, []);
checkCategory(end($fake->calls) === ['httpPostJson', [$prefix . 'addcategory',
    ['categories' => [['first' => 8, 'second' => 40]]]]], '普通类目不传材料');
$materials = [['name' => '资质证明', 'media_id' => 'image']];
$payload = ['first' => 8, 'second' => 39, 'certicates' => [['key' => '资质证明', 'value' => 'image']]];
$service->submit('add', 8, 39, $materials);
checkCategory(end($fake->calls) === ['httpPostJson', [$prefix . 'addcategory', ['categories' => [$payload]]]], '敏感类目');
rejectCategory(function () use ($service) {
    $service->upload(__FILE__);
});
$file = tempnam(sys_get_temp_dir(), 'category-');
try {
    file_put_contents($file, base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='));
    checkCategory($service->upload($file) === 'image', '图片上传');
    [$method, $args] = end($fake->calls);
    checkCategory($method === 'request' && $args[0] === 'cgi-bin/media/upload' && $args[1] === 'POST'
        && $args[2]['query']['type'] === 'image' && $args[2]['multipart'][0]['name'] === 'media', '临时素材');
} finally {
    unlink($file);
}
foreach ([
    ['add', 8, 39, []],
    ['add', 8, 39, [['name' => '错误材料', 'media_id' => 'test']]],
    ['add', 9, 39, $materials],
    ['modify', 8, 39, $materials],
    ['delete', 8, 40, []],
] as $args) {
    rejectCategory(function () use ($service, $args) {
        $service->submit(...$args);
    });
}
$list['categories'][] = ['first' => 8, 'second' => 39, 'audit_status' => 1];
foreach (['add', 'modify', 'delete'] as $action) {
    rejectCategory(function () use ($action, $service, $materials) {
        $service->submit($action, 8, 39, $materials);
    });
}
foreach (['category_limit' => 1, 'quota' => 0] as $key => $value) {
    $old = $list[$key];
    $list[$key] = $value;
    rejectCategory(function () use ($service) {
        $service->submit('add', 8, 40, []);
    });
    $list[$key] = $old;
}
$list['quota'] = 0;
$list['categories'][0]['audit_status'] = 2;
$service->submit('modify', 8, 39, $materials);
checkCategory(end($fake->calls) === ['httpPostJson', [$prefix . 'modifycategory', $payload]], '补交不消耗新增额度');
$fake->responses[$prefix . 'modifycategory'] = ['errcode' => 40007];
rejectCategory(function () use ($service, $materials) {
    $service->submit('modify', 8, 39, $materials);
}, 40007);
$list['categories'][0]['audit_status'] = 3;
$service->submit('delete', 8, 39, []);
checkCategory(end($fake->calls) === ['httpPostJson', [$prefix . 'deletecategory',
    ['first' => 8, 'second' => 39]]], '删除');
$list = ['errcode' => 0];
rejectCategory([$service, 'settings']);
$agency->getAllCategoryName();
checkCategory(end($fake->calls) === ['httpGet', ['wxa/get_category']], '代码提审仍用原接口');
echo "类目接口、上传与业务校验通过\n";
