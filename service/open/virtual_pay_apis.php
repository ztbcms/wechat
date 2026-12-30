<?php

/** 微信虚拟支付实时接口白名单。字段依次为显示名、类型、是否必填，嵌套结构由服务端组装。 */
return [
    // 订单与发货
    'query_order' => [
        'group' => '订单与发货', 'title' => '查询创建的订单', 'permission' => 'query',
        'sign' => 'pay', 'environment' => 'both', 'write' => false,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'order_id' => ['商户单号', 'string', false],
            'wx_order_id' => ['微信单号', 'string', false],
        ],
    ],
    'query_order_id_by_ios_order' => [
        'group' => '订单与发货', 'title' => '查询苹果订单对应单号', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'live', 'write' => false,
        'fields' => [
            'ios_order_id' => ['苹果订单号', 'string', true],
        ],
    ],
    'notify_provide_goods' => [
        'group' => '订单与发货', 'title' => '通知已发货完成', 'permission' => 'live',
        'sign' => 'token', 'environment' => 'both', 'write' => true,
        'fields' => [
            'order_id' => ['商户单号', 'string', false],
            'wx_order_id' => ['微信单号', 'string', false],
        ],
    ],
    'refund_order' => [
        'group' => '订单与发货', 'title' => '启动订单退款任务', 'permission' => 'refund',
        'sign' => 'pay', 'environment' => 'both', 'write' => true,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'order_id' => ['商户单号', 'string', false],
            'wx_order_id' => ['微信单号', 'string', false],
            'refund_order_id' => ['退款单号（8–32 位）', 'string', true],
            'left_fee' => ['剩余可退金额（分）', 'string', true],
            'refund_reason' => ['退款原因（0 无描述 / 1 产品 / 2 售后 / 3 意愿 / 4 价格 / 5 其他）', 'string', true],
            'amount' => ['退款金额（元）', 'string', true],
        ],
    ],
    // 道具管理
    'start_upload_goods' => [
        'group' => '道具管理', 'title' => '批量上传道具', 'permission' => 'upload',
        'sign' => 'pay', 'environment' => 'both', 'write' => true,
        'fields' => [
            'id' => ['道具 ID', 'string', true],
            'name' => ['道具名称', 'string', true],
            'price' => ['单价（分）', 'number', true],
            'remark' => ['备注', 'string', true],
            'item_url' => ['图片 URL', 'string', true],
        ],
    ],
    'query_upload_goods' => [
        'group' => '道具管理', 'title' => '查询批量上传道具任务', 'permission' => 'index',
        'sign' => 'pay', 'environment' => 'both', 'write' => false,
        'fields' => [
        ],
    ],
    'start_publish_goods' => [
        'group' => '道具管理', 'title' => '启动批量发布道具任务', 'permission' => 'publish',
        'sign' => 'pay', 'environment' => 'both', 'write' => true,
        'fields' => [
            'id' => ['道具 ID', 'string', true],
        ],
    ],
    'query_publish_goods' => [
        'group' => '道具管理', 'title' => '查询批量发布道具任务', 'permission' => 'index',
        'sign' => 'pay', 'environment' => 'both', 'write' => false,
        'fields' => [
        ],
    ],
    // 代币账户
    'query_user_balance' => [
        'group' => '代币账户', 'title' => '查询代币余额', 'permission' => 'live',
        'sign' => 'session', 'environment' => 'both', 'write' => false,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'user_ip' => ['用户 IP', 'string', true],
        ],
    ],
    'present_currency' => [
        'group' => '代币账户', 'title' => '代币赠送', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'both', 'write' => true,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'order_id' => ['商户单号', 'string', true],
            'amount' => ['代币数量', 'number', true],
        ],
    ],
    'currency_pay' => [
        'group' => '代币账户', 'title' => '扣减代币', 'permission' => 'live',
        'sign' => 'session', 'environment' => 'both', 'write' => true,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'user_ip' => ['用户 IP', 'string', true],
            'amount' => ['代币数量', 'number', true],
            'order_id' => ['商户单号', 'string', true],
            'payitem' => ['商品明细（JSON 数组字符串）', 'string', false],
            'remark' => ['备注', 'string', false],
        ],
    ],
    'cancel_currency_pay' => [
        'group' => '代币账户', 'title' => '代币支付退款', 'permission' => 'live',
        'sign' => 'session', 'environment' => 'both', 'write' => true,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'user_ip' => ['用户 IP', 'string', true],
            'pay_order_id' => ['原代币支付单号', 'string', true],
            'order_id' => ['代币退款单号', 'string', true],
            'amount' => ['代币数量', 'number', true],
        ],
    ],
    // 会员订阅
    'query_subscribe_contract' => [
        'group' => '会员订阅', 'title' => '查询签约关系', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'live', 'write' => false,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'product_id' => ['订阅道具 ID', 'string', true],
            'out_contract_code' => ['签约协议号', 'string', true],
        ],
    ],
    'send_subscribe_pre_payment' => [
        'group' => '会员订阅', 'title' => '预通知扣款', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'live', 'write' => true,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'deduct_price' => ['扣款金额（分）', 'number', true],
            'product_id' => ['订阅道具 ID', 'string', true],
            'out_contract_code' => ['签约协议号', 'string', true],
        ],
    ],
    'submit_subscribe_pay_order' => [
        'group' => '会员订阅', 'title' => '发起订阅扣款', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'live', 'write' => true,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'offer_id' => ['应用 Offer ID', 'string', true],
            'product_id' => ['订阅道具 ID', 'string', true],
            'deduct_price' => ['扣款金额（分）', 'number', true],
            'order_id' => ['商户单号', 'string', true],
            'attach' => ['透传数据', 'string', true],
        ],
    ],
    'cancel_subscribe_contract' => [
        'group' => '会员订阅', 'title' => '商家解约', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'live', 'write' => true,
        'fields' => [
            'openid' => ['用户 OpenID', 'string', true],
            'termination_reason' => ['解约原因', 'string', true],
            'product_id' => ['订阅道具 ID', 'string', true],
            'out_contract_code' => ['签约协议号', 'string', true],
        ],
    ],
    // 账单与下载
    'start_download_order' => [
        'group' => '账单与下载', 'title' => '下载支付订单', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => true,
        'fields' => [
            'begin_ds' => ['开始日期（YYYYMMDD）', 'number', true],
            'end_ds' => ['结束日期（YYYYMMDD）', 'number', true],
            'order_type' => ['订单类型（1 代币 / 2 道具 / 3 订阅 / 4 退款）', 'number', true],
            'order_info' => ['订单关键字', 'string', false],
            'is_provided' => ['是否发货（道具和订阅必填）', 'boolean', false],
            'refund_status' => ['退款状态（0 全部 / 2 已退款 / 4 处理中 / 5 失败）', 'number', false],
            'pay_channel' => ['渠道（1 普通 / 2 苹果 IAP）', 'number', true],
        ],
    ],
    'query_download_order' => [
        'group' => '账单与下载', 'title' => '查询下载订单任务', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'task_id' => ['下载任务 ID', 'string', true],
        ],
    ],
    'start_download_bill_order' => [
        'group' => '账单与下载', 'title' => '下载微信支付账单', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => true,
        'fields' => [
            'bill_date' => ['账期（YYYYMMDD）', 'number', true],
            'sub_offer_id' => ['子商户 Offer ID', 'string', false],
        ],
    ],
    'download_bill' => [
        'group' => '账单与下载', 'title' => '下载小程序账单', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'live', 'write' => false,
        'fields' => [
            'begin_ds' => ['开始日期（YYYYMMDD）', 'number', true],
            'end_ds' => ['结束日期（YYYYMMDD）', 'number', true],
        ],
    ],
    'download_ios_settlement_bill' => [
        'group' => '账单与下载', 'title' => '下载苹果 IAP 月结账单', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'live', 'write' => false,
        'fields' => [
            'start_month' => ['开始月份（YYYYMM）', 'string', true],
            'end_month' => ['结束月份（YYYYMM）', 'string', true],
        ],
    ],
    // 商户与提现
    'query_biz_balance' => [
        'group' => '商户与提现', 'title' => '查询商家账户可提现余额', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => false,
        'fields' => [
        ],
    ],
    'create_withdraw_order' => [
        'group' => '商户与提现', 'title' => '创建提现单', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'both', 'write' => true,
        'fields' => [
            'withdraw_no' => ['提现单号（8–32 位）', 'string', true],
            'withdraw_amount' => ['提现金额（元）', 'string', true],
        ],
    ],
    'query_withdraw_order' => [
        'group' => '商户与提现', 'title' => '查询提现单', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'both', 'write' => false,
        'fields' => [
            'withdraw_no' => ['提现单号（8–32 位）', 'string', true],
        ],
    ],
    'query_punishment_reasons' => [
        'group' => '商户与提现', 'title' => '商户被管控原因查询', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'live', 'write' => false,
        'fields' => [
        ],
    ],
    // 广告金
    'query_adver_funds' => [
        'group' => '广告金', 'title' => '查询广告金发放记录', 'permission' => 'live',
        'sign' => 'token', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'page' => ['页码（从 1 开始）', 'number', false],
            'page_size' => ['每页数量', 'number', false],
            'settle_begin' => ['结算开始时间（秒级时间戳）', 'number', false],
            'settle_end' => ['结算结束时间（秒级时间戳）', 'number', false],
            'fund_type' => ['发放原因（0 通用 / 1 广告 / 2 定向）', 'number', false],
        ],
    ],
    'download_adverfunds_order' => [
        'group' => '广告金', 'title' => '下载广告金订单', 'permission' => 'live',
        'sign' => 'token', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'fund_id' => ['发放 ID', 'string', true],
        ],
    ],
    'query_transfer_account' => [
        'group' => '广告金', 'title' => '查询广告金充值账户', 'permission' => 'live',
        'sign' => 'token', 'environment' => 'verify', 'write' => false,
        'fields' => [
        ],
    ],
    'bind_transfer_accout' => [
        'group' => '广告金', 'title' => '绑定广告金充值账户', 'permission' => 'live',
        'sign' => 'token', 'environment' => 'verify', 'write' => true,
        'fields' => [
            'transfer_account_uid' => ['充值账户 UID', 'number', false],
            'transfer_account_org_name' => ['账户主体名称', 'string', false],
        ],
    ],
    'create_funds_bill' => [
        'group' => '广告金', 'title' => '充值广告金', 'permission' => 'live',
        'sign' => 'token', 'environment' => 'verify', 'write' => true,
        'fields' => [
            'transfer_amount' => ['充值金额（分）', 'number', true],
            'transfer_account_uid' => ['充值账户 UID', 'number', true],
            'transfer_account_name' => ['充值账户名称', 'string', true],
            'transfer_account_agency_id' => ['服务商账号 ID', 'number', true],
            'request_id' => ['唯一请求 ID', 'string', true],
            'settle_begin' => ['结算开始时间（秒级时间戳）', 'number', true],
            'settle_end' => ['结算结束时间（秒级时间戳）', 'number', true],
            'authorize_advertise' => ['授权广告数据（0 否 / 1 是）', 'number', true],
            'fund_type' => ['发放原因（0 通用 / 1 广告 / 2 定向）', 'number', true],
        ],
    ],
    'query_funds_bill' => [
        'group' => '广告金', 'title' => '查询广告金充值记录', 'permission' => 'live',
        'sign' => 'token', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'page' => ['页码（从 1 开始）', 'number', true],
            'page_size' => ['每页数量', 'number', true],
            'oper_time_begin' => ['充值开始时间（秒级时间戳）', 'number', true],
            'oper_time_end' => ['充值结束时间（秒级时间戳）', 'number', true],
            'bill_id' => ['广告金单号', 'string', false],
            'request_id' => ['唯一请求 ID', 'string', false],
        ],
    ],
    'query_recover_bill' => [
        'group' => '广告金', 'title' => '查询广告金回收记录', 'permission' => 'live',
        'sign' => 'token', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'page' => ['页码（从 1 开始）', 'number', true],
            'page_size' => ['每页数量', 'number', true],
            'recover_time_begin' => ['回收开始时间（秒级时间戳）', 'number', true],
            'recover_time_end' => ['回收结束时间（秒级时间戳）', 'number', true],
            'bill_id' => ['广告金单号', 'string', false],
        ],
    ],
    // 投诉处理
    'get_complaint_list' => [
        'group' => '投诉处理', 'title' => '获取投诉列表', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'begin_date' => ['开始日期（YYYY-MM-DD）', 'string', true],
            'end_date' => ['结束日期（YYYY-MM-DD）', 'string', true],
            'offset' => ['偏移量（从 0 开始）', 'number', true],
            'limit' => ['返回条数', 'number', true],
        ],
    ],
    'get_complaint_detail' => [
        'group' => '投诉处理', 'title' => '获取投诉详情', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'complaint_id' => ['投诉 ID', 'string', true],
        ],
    ],
    'get_negotiation_history' => [
        'group' => '投诉处理', 'title' => '获取协商历史', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'complaint_id' => ['投诉 ID', 'string', true],
            'offset' => ['偏移量（从 0 开始）', 'number', true],
            'limit' => ['返回条数', 'number', true],
        ],
    ],
    'get_upload_file_sign' => [
        'group' => '投诉处理', 'title' => '获取投诉图片签名', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => false,
        'fields' => [
            'wxpay_url' => ['微信支付图片 URL', 'string', true],
            'convert_cos' => ['转存并获取临时链接', 'boolean', true],
            'complaint_id' => ['投诉 ID', 'string', true],
        ],
    ],
    'upload_vp_file' => [
        'group' => '投诉处理', 'title' => '上传媒体文件', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => true,
        'fields' => [
            'base64_img' => ['图片 Base64（最大 1 MB）', 'string', false],
            'img_url' => ['图片直链（最大 2 MB）', 'string', false],
            'file_name' => ['图片名称', 'string', true],
        ],
    ],
    'response_complaint' => [
        'group' => '投诉处理', 'title' => '回复用户', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => true,
        'fields' => [
            'complaint_id' => ['投诉 ID', 'string', true],
            'response_content' => ['回复内容', 'string', true],
            'response_images' => ['图片文件 ID 列表（JSON 数组，无图片填 []）', 'array', true],
        ],
    ],
    'complete_complaint' => [
        'group' => '投诉处理', 'title' => '完成投诉处理', 'permission' => 'live',
        'sign' => 'pay', 'environment' => 'verify', 'write' => true,
        'fields' => [
            'complaint_id' => ['投诉 ID', 'string', true],
        ],
    ],
];
