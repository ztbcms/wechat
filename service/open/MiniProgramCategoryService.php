<?php

namespace app\wechat\service\open;

use app\wechat\libs\utils\RequestUtils;

/** 授权小程序的类目查询、资质映射与提交校验。 */
class MiniProgramCategoryService
{
    /** @var MiniProgramAgency 当前授权账号的客户端 */
    private $agency;

    /** @param MiniProgramAgency $agency */
    public function __construct(MiniProgramAgency $agency)
    {
        $this->agency = $agency;
    }

    /**
     * 只向页面提供可操作的错误提示，避免回传微信原始报文。
     * @param mixed $response
     * @return array
     * @throws MiniProgramCategoryException
     */
    private function checked($response): array
    {
        if (!is_array($response) || !$response) {
            throw new MiniProgramCategoryException('微信响应异常，请先刷新核对结果');
        }
        if (!RequestUtils::isRquestSuccessed($response)) {
            $code = (int) ($response['errcode'] ?? $response['ret'] ?? -1);
            $messages = [
                40007 => '资质素材已失效，请重新上传',
                53300 => '本周期添加次数已用尽',
                53301 => '已达到类目数量上限',
                53302 => '当前主体不可设置此类目，请重新选择',
                53303 => '请核对类目和材料参数',
                53304 => '类目已存在，请刷新列表',
                53306 => '补交时不能修改类目',
                53307 => '仅审核未通过的类目可补交资质',
                53308 => '审核中的类目不可删除',
                53311 => '请补齐资质材料',
                61003 => '请同步账号授权信息并检查权限集 30',
            ];
            throw new MiniProgramCategoryException($messages[$code] ?? '微信接口调用失败，请刷新核对', $code);
        }
        return $response;
    }

    /**
     * 获取最新列表。字段缺失时不能按空列表处理。
     * @return array
     * @throws MiniProgramCategoryException
     */
    public function settings(): array
    {
        $data = $this->checked($this->agency->getSettingCategories());
        if (!is_array($data['categories'] ?? null)) {
            throw new MiniProgramCategoryException('微信未返回类目列表，请刷新');
        }
        $result = ['categories' => []];
        foreach (['limit', 'quota', 'category_limit'] as $key) {
            if (!is_numeric($data[$key] ?? null)) {
                throw new MiniProgramCategoryException('微信未返回类目额度，请刷新');
            }
            $result[$key] = (int) $data[$key];
        }
        foreach ($data['categories'] as $row) {
            $result['categories'][] = array_intersect_key($row, array_flip([
                'first', 'first_name', 'second', 'second_name', 'audit_status', 'audit_reason',
            ]));
        }
        return $result;
    }

    /**
     * 按主体查询仅用于参考，提交时始终使用当前账号的可选类目。
     * @param int|null $type
     * @return array
     * @throws MiniProgramCategoryException
     */
    public function options(?int $type = null): array
    {
        $response = $this->checked($type === null
            ? $this->agency->getAllCategories()
            : $this->agency->getAllCategoriesByType($type));
        $nodes = $response['categories_list']['categories'] ?? null;
        if (!is_array($nodes)) {
            throw new MiniProgramCategoryException('微信未返回可选类目，请重试');
        }
        return $this->buildCategoryTree($nodes);
    }

    /**
     * 按父子 ID 构建级联选项，忽略根节点和孤立节点。
     * @param array $nodes
     * @return array
     */
    private function buildCategoryTree(array $nodes): array
    {
        $parents = [];
        foreach ($nodes as $node) {
            if ((int) ($node['level'] ?? 0) === 1) {
                $parents[$node['id']] = ['value' => (int) $node['id'], 'label' => $node['name'], 'children' => []];
            }
        }
        foreach ($nodes as $node) {
            if ((int) ($node['level'] ?? 0) !== 2 || !isset($parents[$node['father']])) {
                continue;
            }
            $groups = [];
            foreach ($node['qualify']['exter_list'] ?? [] as $group) {
                $items = [];
                foreach ($group['inner_list'] ?? [] as $item) {
                    if (!empty($item['name'])) {
                        $items[] = ['name' => $item['name'], 'url' => $item['url'] ?? ''];
                    }
                }
                if ($items) {
                    $groups[] = ['inner_list' => $items];
                }
            }
            $parents[$node['father']]['children'][] = [
                'value' => (int) $node['id'],
                'label' => $node['name'],
                'sensitive' => (int) ($node['sensitive_type'] ?? 0) === 1,
                'groups' => $groups,
                'remark' => $node['qualify']['remark'] ?? '',
            ];
        }
        return array_values(array_filter($parents, static function ($item) {
            return !empty($item['children']);
        }));
    }

    /**
     * 校验实际图片格式并返回临时素材 ID。
     * @param string $path
     * @return string
     * @throws MiniProgramCategoryException
     */
    public function upload(string $path): string
    {
        $types = [IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
        $info = @getimagesize($path);
        if (!isset($types[$info[2] ?? 0]) || filesize($path) > 10 * 1024 * 1024) {
            throw new MiniProgramCategoryException('请选择不超过 10 MB 的 JPG、PNG 或 GIF 图片，建议 2 MB 以内');
        }
        $data = $this->checked($this->agency->uploadCategoryImage($path, $types[$info[2]]));
        if (empty($data['media_id'])) {
            throw new MiniProgramCategoryException('未获取到素材 ID，请重新上传');
        }
        return $data['media_id'];
    }

    /**
     * 写入前重新读取额度、审核状态和类目材料，避免依赖过期页面。
     * @param string $action
     * @param int $first
     * @param int $second
     * @param array $materials
     * @return void
     * @throws MiniProgramCategoryException
     */
    public function submit(string $action, int $first, int $second, array $materials): void
    {
        $this->validateSubmission($action, $first, $second);
        $category = compact('first', 'second');
        if ($action === 'delete') {
            $response = $this->agency->deleteCategory($first, $second);
        } else {
            $certificates = $this->buildCertificates($first, $second, $materials);
            if ($certificates) {
                $category['certicates'] = $certificates;
            }
            $response = $action === 'add'
                ? $this->agency->addCategory($category)
                : $this->agency->modifyCategory($category);
        }
        $result = $this->checked($response);
        if (!isset($result['errcode'])) {
            throw new MiniProgramCategoryException('提交结果未知，请刷新核对');
        }
    }

    /**
     * 校验复合类目 ID 与可用操作。
     * @param string $action
     * @param int $first
     * @param int $second
     * @return void
     * @throws MiniProgramCategoryException
     */
    private function validateSubmission(string $action, int $first, int $second): void
    {
        $data = $this->settings();
        $status = null;
        foreach ($data['categories'] as $row) {
            if ((int) $row['first'] === $first && (int) $row['second'] === $second) {
                $status = (int) ($row['audit_status'] ?? 0);
                break;
            }
        }
        if ($action === 'add') {
            if ($status !== null) {
                throw new MiniProgramCategoryException('该类目已设置，请刷新');
            }
            if ($data['quota'] <= 0 || count($data['categories']) >= $data['category_limit']) {
                throw new MiniProgramCategoryException('次数或数量已达上限，请刷新核对额度');
            }
        } elseif (!(($action === 'modify' && $status === 2)
            || ($action === 'delete' && in_array($status, [2, 3], true)))) {
            throw new MiniProgramCategoryException('当前类目状态不允许此操作，请刷新核对');
        }
    }

    /**
     * 按微信原始资质名称映射，保留多组材料的选择权，由微信裁定组合。
     * @param int $first
     * @param int $second
     * @param array $materials
     * @return array
     * @throws MiniProgramCategoryException
     */
    private function buildCertificates(int $first, int $second, array $materials): array
    {
        $parents = array_column($this->options(), null, 'value');
        $children = array_column($parents[$first]['children'] ?? [], null, 'value');
        $node = $children[$second] ?? null;
        if (!$node) {
            throw new MiniProgramCategoryException('当前小程序不可设置该类目，请重新选择');
        }
        if (!$node['sensitive']) {
            return [];
        }
        $names = [];
        foreach ($node['groups'] as $group) {
            foreach ($group['inner_list'] ?? [] as $item) {
                $names[$item['name']] = true;
            }
        }
        if (!$materials || !$names) {
            throw new MiniProgramCategoryException('请核对微信要求并上传资质图片');
        }
        $result = [];
        foreach ($materials as $item) {
            $name = $item['name'] ?? null;
            $media = $item['media_id'] ?? null;
            if (!is_string($name) || !isset($names[$name]) || !is_string($media) || trim($media) === '') {
                throw new MiniProgramCategoryException('请重新核对材料名称和图片');
            }
            $result[] = ['key' => $name, 'value' => $media];
            unset($names[$name]);
        }
        return $result;
    }
}
