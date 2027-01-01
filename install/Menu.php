<?php

return [
    [
        //父菜单ID，NULL或者不写系统默认，0为顶级菜单
        "parentid" => 0,
        //地址，[模块/]控制器/方法
        "route"    => "wechat/application/index",
        //类型，1：权限认证+菜单，0：只作为菜单
        "type"     => 0,
        //状态，1是显示，0不显示（需要参数的，建议不显示，例如编辑,删除等操作）
        "status"   => 1,
        //名称
        "name"     => "微信管理",
        //备注
        "remark"   => "",
        //子菜单列表
        "child"    => [
            [
                "route"  => "wechat/application/index",
                "type"   => 1,
                "status" => 1,
                "name"   => "应用管理",
                "remark" => ""
            ],
            [
                "route"  => "wechat/mini/users",
                "type"   => 1,
                "status" => 1,
                "name"   => "小程序",
                "remark" => "",
                "child"  => [
                    [
                        "route"  => "wechat/mini/users",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "授权用户",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/mini/code",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "小程序码",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/mini/subscribeMessage",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "订阅消息",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/mini/messageRecord",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "消息发送记录",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/mini/live",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "直播管理",
                        "remark" => "",
                    ]
                ]
            ],
            [
                "route"  => "wechat/office/users",
                "type"   => 1,
                "status" => 1,
                "name"   => "公众号",
                "remark" => "",
                "child"  => [
                    [
                        "route"  => "wechat/office/users",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "授权用户",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/office/templateList",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "消息模板",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/office/qrcode",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "参数二维码",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/office/eventMessage",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "事件消息",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/office/message",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "内容消息",
                        "remark" => "",
                    ],
                ]
            ],
            [
                "route"  => "wechat/wxpay/orders",
                "type"   => 1,
                "status" => 1,
                "name"   => "微信支付",
                "remark" => "",
                "child"  => [
                    [
                        "route"  => "wechat/wxpay/orders",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "支付订单",
                        "remark" => ""
                    ],
                    [
                        "route"  => "wechat/wxpay/refunds",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "退款订单",
                        "remark" => ""
                    ],
                    [
                        "route"  => "wechat/wxmchpay/mchpays",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "企业到付",
                        "remark" => ""
                    ],
                    [
                        "route"  => "wechat/wxpay/redpacks",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "微信红包",
                        "remark" => ""
                    ],
                ],
            ]
        ]
    ],
    [
        "parentid" => 0,
        "route"    => "wechat/application/index",
        "type"     => 0,
        "status"   => 1,
        "name"     => "微信第三方平台",
        "child"    => [
            [
                "route"  => "wechat/open.IndexAdmin/index",
                "type"   => 0,
                "status" => 1,
                "name"   => "授权入口",
            ],
            [
                "route"  => "wechat/open.CodeTemplateAdmin/index",
                "type"   => 1,
                "status" => 1,
                "name"   => "模板库管理",
                "child"  => [
                    [
                        "route"  => "wechat/open.CodeTemplateAdmin/addToTemplate",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "草稿入库",
                    ],
                    [
                        "route"  => "wechat/open.CodeTemplateAdmin/deleteTemplate",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "删除代码模板",
                    ],
                ],
            ],
            [
                "route"  => "wechat/open.PlatformDomainAdmin/index",
                "type"   => 1,
                "status" => 1,
                "name"   => "域名管理",
                "child"  => [
                    [
                        "route"  => "wechat/open.PlatformDomainAdmin/modifyServerDomain",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "修改服务器域名",
                    ],
                    [
                        "route"  => "wechat/open.PlatformDomainAdmin/modifyJumpDomain",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "修改业务域名",
                    ],
                    [
                        "route"  => "wechat/open.PlatformDomainAdmin/getJumpDomainConfirmFile",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "获取业务域名校验文件",
                    ],
                ],
            ],
            [
                "route"  => "wechat/open.AuthorizerAdmin/list",
                "type"   => 0,
                "status" => 1,
                "name"   => "授权账号",
                "child"  => [
                    [
                        "route"  => "wechat/open.MiniProgramBatchReleaseAdmin/index",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序批量发布 · 查看工作台",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramBatchReleaseAdmin/candidates",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序批量发布 · 获取名单",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramBatchReleaseAdmin/check",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序批量发布 · 实时检查",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramBatchReleaseAdmin/release",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序批量发布 · 执行发布",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramCategoryAdmin/index",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序类目 · 查看类目",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramCategoryAdmin/upload",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序类目 · 上传资质",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramCategoryAdmin/add",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序类目 · 添加类目",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramCategoryAdmin/modify",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序类目 · 补交资质",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramCategoryAdmin/delete",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "小程序类目 · 删除类目",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.xpay/live",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "虚拟支付 · 运营工作台（含扣款、提现、广告金）",
                        "remark" => "仅授予可操作资金的管理员",
                    ],
                    [
                        "route"  => "wechat/open.xpay/index",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "虚拟支付 · 查询道具进度",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.xpay/query",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "虚拟支付 · 订单查询",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.xpay/refund",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "虚拟支付 · 发起退款",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.xpay/upload",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "虚拟支付 · 上传道具",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.xpay/publish",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "虚拟支付 · 发布道具",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.xpay/configure",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "虚拟支付 · 基础配置",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramEmbeddedAdmin/index",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "半屏小程序管理",
                        "remark" => "",
                    ],
                    [
                        "route"  => "wechat/open.MiniProgramOperationAdmin/index",
                        "type"   => 1,
                        "status" => 0,
                        "name"   => "运维中心",
                        "remark" => "",
                    ],
                ],
            ],
            [
                "route"  => "wechat/open.MiniProgramNameCheckAdmin/index",
                "type"   => 1,
                "status" => 1,
                "name"   => "名称检测",
                "remark" => "",
            ],
            [
                "route"  => "wechat/open.PublisherAgencyAdmin/list",
                "type"   => 0,
                "status" => 1,
                "name"   => "小程序流量主",
            ],
            [
                "route"  => "wechat/open/debug",
                "type"   => 0,
                "status" => 1,
                "name"   => "开发调试",
                "child"  => [
                    [
                        "route"  => "wechat/open.WxcallbackAdmin/component",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "授权事件推送",
                    ],
                    [
                        "route"  => "wechat/open.WxcallbackAdmin/biz",
                        "type"   => 1,
                        "status" => 1,
                        "name"   => "消息和事件推送",
                    ],
                ]
            ],

        ]
    ]
];
