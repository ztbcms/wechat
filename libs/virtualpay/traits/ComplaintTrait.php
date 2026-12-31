<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：投诉处理。 */
trait ComplaintTrait
{
    /**
     * 获取投诉列表。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_get_complaint_list.html
     * @param string $beginDate 开始日期（YYYY-MM-DD）
     * @param string $endDate 结束日期（YYYY-MM-DD）
     * @param int $offset 偏移量（从 0 开始）
     * @param int $limit 返回条数
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function getComplaintList(string $beginDate, string $endDate, int $offset = 0, int $limit = 20): array
    {
        $this->required($beginDate, $endDate);
        if ($offset < 0 || $limit < 1) {
            throw new InvalidArgumentException('分页范围错误');
        }
        return $this->post('get_complaint_list', [
            'begin_date' => $beginDate,
            'end_date' => $endDate,
            'offset' => $offset,
            'limit' => $limit,
        ]);
    }

    /**
     * 获取投诉详情。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_get_complaint_detail.html
     * @param string $complaintId 投诉 ID
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function getComplaintDetail(string $complaintId): array
    {
        $this->required($complaintId);
        return $this->post('get_complaint_detail', [
            'complaint_id' => $complaintId,
        ]);
    }

    /**
     * 获取协商历史。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_get_negotiation_history.html
     * @param string $complaintId 投诉 ID
     * @param int $offset 偏移量（从 0 开始）
     * @param int $limit 返回条数
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function getNegotiationHistory(string $complaintId, int $offset = 0, int $limit = 20): array
    {
        $this->required($complaintId);
        if ($offset < 0 || $limit < 1) {
            throw new InvalidArgumentException('分页范围错误');
        }
        return $this->post('get_negotiation_history', [
            'complaint_id' => $complaintId,
            'offset' => $offset,
            'limit' => $limit,
        ]);
    }

    /**
     * 获取投诉图片签名。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_get_upload_file_sign.html
     * @param string $wxpayUrl 微信支付图片 URL
     * @param bool $convertCos 转存并获取临时链接
     * @param string $complaintId 投诉 ID
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function getUploadFileSign(string $wxpayUrl, bool $convertCos, string $complaintId): array
    {
        $this->required($wxpayUrl, $complaintId);
        return $this->post('get_upload_file_sign', [
            'wxpay_url' => $wxpayUrl,
            'convert_cos' => $convertCos,
            'complaint_id' => $complaintId,
        ]);
    }

    /**
     * 上传媒体文件。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_upload_vp_file.html
     * @param string $fileName 图片名称
     * @param string|null $base64Img 图片 Base64（最大 1 MB）
     * @param string|null $imgUrl 图片直链（最大 2 MB）
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function uploadVpFile(string $fileName, ?string $base64Img = null, ?string $imgUrl = null): array
    {
        $this->required($fileName);
        if (($base64Img === null) === ($imgUrl === null) || trim($base64Img ?? $imgUrl ?? '') === '') {
            throw new InvalidArgumentException('图片直链与 Base64 请填写其中一个');
        }
        return $this->post('upload_vp_file', [
            'file_name' => $fileName,
            'base64_img' => $base64Img,
            'img_url' => $imgUrl,
        ]);
    }

    /**
     * 回复用户。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_response_complaint.html
     * @param string $complaintId 投诉 ID
     * @param string $responseContent 回复内容
     * @param array $responseImages 图片 file_id 字符串列表，无图传空数组
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function responseComplaint(
        string $complaintId,
        string $responseContent,
        array $responseImages = []
    ): array {
        $this->required($complaintId, $responseContent);
        if (count(array_filter($responseImages, 'is_string')) !== count($responseImages)) {
            throw new InvalidArgumentException('图片列表必须为文件 ID 字符串');
        }
        return $this->post('response_complaint', [
            'complaint_id' => $complaintId,
            'response_content' => $responseContent,
            'response_images' => array_values($responseImages),
        ]);
    }

    /**
     * 完成投诉处理。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_complete_complaint.html
     * @param string $complaintId 投诉 ID
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function completeComplaint(string $complaintId): array
    {
        $this->required($complaintId);
        return $this->post('complete_complaint', [
            'complaint_id' => $complaintId,
        ]);
    }
}
