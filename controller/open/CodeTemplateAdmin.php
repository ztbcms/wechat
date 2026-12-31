<?php

namespace app\wechat\controller\open;

use think\facade\Request;
use think\response\Json;

/** 第三方平台代码模板和草稿管理。 */
class CodeTemplateAdmin extends PlatformManagementAdmin
{
    /**
     * 展示页面或按需读取列表。
     * @return Json|\think\response\View
     */
    public function index()
    {
        $tab = Request::get('tab', '');
        if ($tab === '') {
            return $this->page(['addToTemplate', 'deleteTemplate']);
        }
        if ($tab === 'templates') {
            return $this->executePlatform('getTemplateList');
        }
        if ($tab === 'drafts') {
            return $this->executePlatform('getTemplateDraftList');
        }
        return self::returnErrorJson('未知列表');
    }

    /**
     * 提取非负整数，保留微信可能返回的 ID 0。
     * @param string $field
     * @return int|false
     */
    private function readId(string $field)
    {
        $value = Request::post($field);
        if (!is_string($value) && !is_int($value)) {
            return false;
        }
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    }

    /**
     * 将指定草稿加入普通或标准模板库。
     * @return Json
     */
    public function addToTemplate(): Json
    {
        $id = $this->readId('draft_id');
        $type = $this->readId('template_type');
        if ($id === false || !in_array($type, [0, 1], true)) {
            return self::returnErrorJson('草稿 ID 或模板类型无效');
        }
        return $this->executePlatform('addToTemplate', [$id, $type], "草稿 {$id} 入库，类型 {$type}");
    }

    /**
     * 删除代码模板。
     * @return Json
     */
    public function deleteTemplate(): Json
    {
        $id = $this->readId('template_id');
        if ($id === false) {
            return self::returnErrorJson('模板 ID 无效');
        }
        return $this->executePlatform('deleteTemplate', [$id], "删除模板 {$id}");
    }
}
