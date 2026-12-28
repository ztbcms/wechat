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
