<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：账单与下载。 */
trait BillTrait
{
    /**
     * 下载支付订单。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_download_order.html
     * @param int $beginDs 开始日期（YYYYMMDD）
     * @param int $endDs 结束日期（YYYYMMDD），间隔不超过 31 天
     * @param int $orderType 订单类型（1 代币 / 2 道具 / 3 订阅 / 4 退款）
     * @param int $payChannel 渠道（1 普通 / 2 苹果 IAP）
     * @param string|null $orderInfo 订单关键字
     * @param bool|null $isProvided 是否发货（道具和订阅必填）
     * @param int|null $refundStatus 退款状态（0 全部 / 2 已退款 / 4 处理中 / 5 失败）
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function startDownloadOrder(
        int $beginDs,
        int $endDs,
        int $orderType,
        int $payChannel,
        ?string $orderInfo = null,
        ?bool $isProvided = null,
        ?int $refundStatus = null
    ): array {
        if (!in_array($orderType, [1, 2, 3, 4], true) || !in_array($payChannel, [1, 2], true)) {
            throw new InvalidArgumentException('订单类型或支付渠道错误');
        }
        if (in_array($orderType, [2, 3], true) && $isProvided === null) {
            throw new InvalidArgumentException('道具与订阅订单须指定发货状态');
        }
        return $this->post('start_download_order', [
            'begin_ds' => $beginDs,
            'end_ds' => $endDs,
            'order_type' => $orderType,
            'pay_channel' => $payChannel,
            'order_info' => $orderInfo,
            'is_provided' => $isProvided,
            'refund_status' => $refundStatus,
        ]);
    }

    /**
     * 查询下载订单任务。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_download_order.html
     * @param string $taskId 下载任务 ID
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryDownloadOrder(string $taskId): array
    {
        $this->required($taskId);
        return $this->post('query_download_order', [
            'task_id' => $taskId,
        ]);
    }

    /**
     * 下载微信支付账单。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_download_bill_order.html
     * @param int $billDate 账期（YYYYMMDD）
     * @param string|null $subOfferId 子商户 Offer ID
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function startDownloadBillOrder(int $billDate, ?string $subOfferId = null): array
    {
        return $this->post('start_download_bill_order', [
            'bill_date' => $billDate,
            'sub_offer_id' => $subOfferId,
        ]);
    }

    /**
     * 下载小程序账单。仅正式环境。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_download_bill.html
     * @param int $beginDs 开始日期（YYYYMMDD）
     * @param int $endDs 结束日期（YYYYMMDD）
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function downloadBill(int $beginDs, int $endDs): array
    {
        return $this->post('download_bill', [
            'begin_ds' => $beginDs,
            'end_ds' => $endDs,
        ]);
    }

    /**
     * 下载苹果 IAP 月结账单。仅正式环境。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_download_ios_settlement_bill.html
     * @param string $startMonth 开始月份（YYYYMM）
     * @param string $endMonth 结束月份（YYYYMM）
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function downloadIosSettlementBill(string $startMonth, string $endMonth): array
    {
        $this->required($startMonth, $endMonth);
        return $this->post('download_ios_settlement_bill', [
            'start_month' => $startMonth,
            'end_month' => $endMonth,
        ]);
    }
}
