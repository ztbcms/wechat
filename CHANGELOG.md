## 2.13.0

发布日期：2026-12-31

### Changes

- open: 提交小程序代码时，支持输入版本号筛选代码模板。
- open: 授权账号列表统一为一个「虚拟支付」入口。运营工作台按角色权限提供订单、道具、代币、订阅、资金、账单、广告金、投诉和账户设置等功能。
- open: 在「账户设置 → 基础配置」按小程序和环境保存或替换 AppKey。已有配置自动生效，页面仅显示配置状态。
- open: 道具上传和发布改用本页队列，可实时查询微信任务进度。刷新、关闭页面或切换环境会清空队列，旧版历史批次和跨页面恢复功能已移除。
- SDK: 独立封装 39 个虚拟支付接口，支持普通小程序直连和第三方平台代调用。商家解约需使用小程序自有凭证。详见[虚拟支付开发指南](docs/virtual-pay-sdk.md)。

### Fixes

无

### Upgrade Notes

1. 停用旧版道具批次处理程序，按实际表前缀备份 `wechat_open_virtual_pay_item` 和 `wechat_open_virtual_pay_batch`。如有外部代码调用 `VirtualPayBatchService` 或旧版道具方法，请按[迁移指南](docs/virtual-pay-sdk.md#从旧版道具批次迁移)改用实时接口。
2. 同步部署主项目的 `OperationlogModel` 和 wechat 模块，避免将支付凭证和业务数据写入操作日志。
3. 在主项目 `tp6/` 目录运行 `php think migrate:run`，执行 `20261231090000_drop_wechat_virtual_pay_tasks.php`，永久删除上述两张任务表，保留 AppKey 配置表。
4. 在同一目录运行 `php think module:menu-sync wechat`，仅向具备扣款、提现和广告金操作权限的管理员授予 `wechat/open.xpay/live`。

## 2.12.0

发布日期：2026-12-28

### Changes

- open: 移除对核心 ArrayHelper 的依赖
- open: 支持授权小程序虚拟支付道具上传与勾选发布
- open: 支持在浏览器本地导入微信道具 Excel 模板
- open: 为授权小程序增加虚拟支付查单、退款与结果复查
- open: 封装服务商原生模板列表接口并支持添加广告位下拉选择模板 ID
- open: 模板广告支持固定模板样式 tmpl_type 与自定义模板双模式
- open: 激励视频广告位创建与更新改为使用 unlock_reward_duration 参数
- open: 接入封面广告位场景值查询与分组配置能力

### Fixes

- open: 修复广告位列表模板 ID 列显示条件拼写错误
- open: 优化添加广告位表单提交交互与防重控制

### database change

新增 3 张授权小程序虚拟支付相关数据表（建表 SQL 见 `install/Wechat.sql`）：

- `cms_wechat_open_virtual_pay_config`（授权小程序虚拟支付配置）
- `cms_wechat_open_virtual_pay_batch`（授权小程序道具任务批次）
- `cms_wechat_open_virtual_pay_item`（授权小程序道具任务明细）

## 2.11.0

发布日期：2026-08-30

### Changes

- 移除 intervention/image 依赖，改用 GD 原生函数处理小程序码图片
- wechat: 接入开放平台半屏小程序管理
- open: 新增代商家小程序登录接口
- open: 新增小程序名称可用性检测页
- open: 代码提交审核支持审核反馈、反馈图片、提审页面截图和操作录屏
- open: 新增小程序运维中心
- open: 支持验证票据数据库兜底恢复
- open: 支持主动启动 Ticket 推送
- 更新模块依赖说明为 w7corp/easywechat

### Fixes

- open: 优化名称检测语义与后台页面展示
- open: 修复提审素材文件类型丢失

### database change

无
