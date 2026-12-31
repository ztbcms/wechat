<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：道具管理。 */
trait GoodsTrait
{
    /**
     * 批量上传道具。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_upload_goods.html
     * @param array $uploadItem 道具列表，每项含 id、name、price（分）、remark 和 item_url，微信当前每次仅允许一项
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function startUploadGoods(array $uploadItem): array
    {
        if (count($uploadItem) !== 1 || !is_array($uploadItem[0] ?? null)) {
            throw new InvalidArgumentException('微信每次仅支持提交一个道具');
        }
        $item = $uploadItem[0];
        if (!is_string($item['id'] ?? null) || !preg_match('/^[a-zA-Z0-9_-]{1,20}$/D', $item['id'])) {
            throw new InvalidArgumentException('道具 ID 格式错误');
        }
        if (!is_int($item['price'] ?? null) || $item['price'] <= 0) {
            throw new InvalidArgumentException('道具价格必须为正整数（分）');
        }
        $this->required($item['name'] ?? '', $item['remark'] ?? '', $item['item_url'] ?? '');
        return $this->post('start_upload_goods', [
            'upload_item' => $uploadItem,
        ]);
    }

    /**
     * 查询批量上传道具任务。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_upload_goods.html
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryUploadGoods(): array
    {
        return $this->post('query_upload_goods');
    }

    /**
     * 启动批量发布道具任务。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_publish_goods.html
     * @param array $publishItem 发布列表，每项含 id，微信当前每次仅允许一项
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function startPublishGoods(array $publishItem): array
    {
        if (count($publishItem) !== 1 || !is_array($publishItem[0] ?? null)) {
            throw new InvalidArgumentException('微信每次仅支持提交一个道具');
        }
        $item = $publishItem[0];
        if (!is_string($item['id'] ?? null) || !preg_match('/^[a-zA-Z0-9_-]{1,20}$/D', $item['id'])) {
            throw new InvalidArgumentException('道具 ID 格式错误');
        }
        return $this->post('start_publish_goods', [
            'publish_item' => $publishItem,
        ]);
    }

    /**
     * 查询批量发布道具任务。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_publish_goods.html
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryPublishGoods(): array
    {
        return $this->post('query_publish_goods');
    }
}
