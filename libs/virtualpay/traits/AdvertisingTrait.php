<?php

namespace app\wechat\libs\virtualpay\traits;

use app\wechat\libs\virtualpay\VirtualPayException;
use InvalidArgumentException;

/** 微信虚拟支付：广告金。 */
trait AdvertisingTrait
{
    /**
     * 查询广告金发放记录。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_adver_funds.html
     * @param int|null $page 页码（从 1 开始）
     * @param int|null $pageSize 每页数量
     * @param int|null $settleBegin 结算开始时间（秒级时间戳）
     * @param int|null $settleEnd 结算结束时间（秒级时间戳）
     * @param int|null $fundType 发放原因（0 通用 / 1 广告 / 2 定向）
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryAdverFunds(
        ?int $page = null,
        ?int $pageSize = null,
        ?int $settleBegin = null,
        ?int $settleEnd = null,
        ?int $fundType = null
    ): array {
        if (($page !== null && $page < 1) || ($pageSize !== null && $pageSize < 1)) {
            throw new InvalidArgumentException('分页参数应为正整数');
        }
        $filter = array_filter([
            'settle_begin' => $settleBegin,
            'settle_end' => $settleEnd,
            'fund_type' => $fundType,
        ], static function ($value) {
            return $value !== null;
        });
        return $this->post('query_adver_funds', [
            'page' => $page,
            'page_size' => $pageSize,
            'filter' => $filter ?: null,
        ]);
    }

    /**
     * 下载广告金订单。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_download_adverfunds_order.html
     * @param string $fundId 发放 ID
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function downloadAdverFundsOrder(string $fundId): array
    {
        $this->required($fundId);
        return $this->post('download_adverfunds_order', [
            'fund_id' => $fundId,
        ]);
    }

    /**
     * 查询广告金充值账户。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_transfer_account.html
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryTransferAccount(): array
    {
        return $this->post('query_transfer_account');
    }

    /**
     * 绑定广告金充值账户。环境仅用于验签，业务数据为正式数据。微信路径保留 accout 拼写。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_bind_transfer_accout.html
     * @param int $transferAccountUid 充值账户 UID
     * @param string $transferAccountOrgName 账户主体名称
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function bindTransferAccount(int $transferAccountUid, string $transferAccountOrgName): array
    {
        $this->required($transferAccountOrgName);
        return $this->post('bind_transfer_accout', [
            'transfer_account_uid' => $transferAccountUid,
            'transfer_account_org_name' => $transferAccountOrgName,
        ]);
    }

    /**
     * 充值广告金。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_create_funds_bill.html
     * @param int $transferAmount 充值金额（分）
     * @param int $transferAccountUid 充值账户 UID
     * @param string $transferAccountName 充值账户名称
     * @param int $transferAccountAgencyId 服务商账号 ID
     * @param string $requestId 唯一请求 ID
     * @param int $settleBegin 结算开始时间（秒级时间戳）
     * @param int $settleEnd 结算结束时间（秒级时间戳）
     * @param int $authorizeAdvertise 授权广告数据（0 否 / 1 是）
     * @param int $fundType 发放原因（0 通用 / 1 广告 / 2 定向）
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function createFundsBill(
        int $transferAmount,
        int $transferAccountUid,
        string $transferAccountName,
        int $transferAccountAgencyId,
        string $requestId,
        int $settleBegin,
        int $settleEnd,
        int $authorizeAdvertise,
        int $fundType
    ): array {
        $this->required($transferAccountName, $requestId);
        if ($transferAmount < 1 || $settleBegin > $settleEnd) {
            throw new InvalidArgumentException('请检查充值金额及结算时间');
        }
        return $this->post('create_funds_bill', [
            'transfer_amount' => $transferAmount,
            'transfer_account_uid' => $transferAccountUid,
            'transfer_account_name' => $transferAccountName,
            'transfer_account_agency_id' => $transferAccountAgencyId,
            'request_id' => $requestId,
            'settle_begin' => $settleBegin,
            'settle_end' => $settleEnd,
            'authorize_advertise' => $authorizeAdvertise,
            'fund_type' => $fundType,
        ]);
    }

    /**
     * 查询广告金充值记录。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_funds_bill.html
     * @param int $page 页码（从 1 开始）
     * @param int $pageSize 每页数量
     * @param int $operTimeBegin 充值开始时间（秒级时间戳）
     * @param int $operTimeEnd 充值结束时间（秒级时间戳）
     * @param string|null $billId 广告金单号
     * @param string|null $requestId 唯一请求 ID
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryFundsBill(
        int $page,
        int $pageSize,
        int $operTimeBegin,
        int $operTimeEnd,
        ?string $billId = null,
        ?string $requestId = null
    ): array {
        if ($page < 1 || $pageSize < 1) {
            throw new InvalidArgumentException('分页参数应为正整数');
        }
        $filter = array_filter([
            'oper_time_begin' => $operTimeBegin,
            'oper_time_end' => $operTimeEnd,
            'bill_id' => $billId,
            'request_id' => $requestId,
        ], static function ($value) {
            return $value !== null;
        });
        return $this->post('query_funds_bill', [
            'page' => $page,
            'page_size' => $pageSize,
            'filter' => $filter ?: null,
        ]);
    }

    /**
     * 查询广告金回收记录。环境仅用于验签，业务数据为正式数据。
     * @see https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_recover_bill.html
     * @param int $page 页码（从 1 开始）
     * @param int $pageSize 每页数量
     * @param int $recoverTimeBegin 回收开始时间（秒级时间戳）
     * @param int $recoverTimeEnd 回收结束时间（秒级时间戳）
     * @param string|null $billId 广告金单号
     * @return array 微信原始响应
     * @throws InvalidArgumentException
     * @throws VirtualPayException
     */
    public function queryRecoverBill(
        int $page,
        int $pageSize,
        int $recoverTimeBegin,
        int $recoverTimeEnd,
        ?string $billId = null
    ): array {
        if ($page < 1 || $pageSize < 1) {
            throw new InvalidArgumentException('分页参数应为正整数');
        }
        $filter = array_filter([
            'recover_time_begin' => $recoverTimeBegin,
            'recover_time_end' => $recoverTimeEnd,
            'bill_id' => $billId,
        ], static function ($value) {
            return $value !== null;
        });
        return $this->post('query_recover_bill', [
            'page' => $page,
            'page_size' => $pageSize,
            'filter' => $filter ?: null,
        ]);
    }
}
