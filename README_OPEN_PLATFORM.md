## 微信开放平台

[虚拟支付开发指南](docs/virtual-pay-sdk.md) · 普通小程序、第三方代调用、39 个接口及测试

## setup 流程

1. 微信开放平台：申请开放平台账号，创建开放平台应用，申请权限，开通流量主代运营等
2. 微信开放平台：配置开放平台应用（域名，token 等）
3. open 组件：配置 `open.php`

### 1. 配置

`.env`配置(或到`config/open.php`配置)
```ini
[wechat]
#开放平台配置
open_app_id=xxx
open_secret=xxx
open_token=xxx
open_aes_key=xxx
```

### 2. 代商家小程序登录

#### 前置条件

1. 小程序已经授权给当前第三方平台

#### Service 调用示例

```php
use app\wechat\libs\utils\RequestUtils;
use app\wechat\service\OpenService;

$agency = OpenService::getInstnace()->miniProgramAgency($authorizerAppid);
$response = $agency->code2Session($jsCode);

if (!RequestUtils::isRquestSuccessed($response)) {
    throw new \RuntimeException(RequestUtils::buildErrorMsg($response));
}

$openid = $response['openid'] ?? '';
$unionid = $response['unionid'] ?? '';
$sessionKey = $response['session_key'] ?? '';
```


#### 响应字段

| 字段 | 是否一定返回 | 说明 |
| --- | --- | --- |
| `openid` | 成功时是 | 用户在当前授权小程序下的唯一标识 |
| `session_key` | 成功时是 | 微信会话密钥，仅服务端使用 |
| `unionid` | 否 | 满足微信 UnionID 返回条件时提供 |
| `errcode` | 失败时是 | 微信错误码 |
| `errmsg` | 失败时是 | 微信错误信息 |

#### 常见错误

| 错误码 | 说明 | 处理建议 |
| --- | --- | --- |
| `40029` | `js_code` 无效 | 确认 code 来自对应小程序且未重复使用 |
| `41021` | 缺少 `component_access_token` | 检查开放平台配置和令牌获取状态 |
| `45011` | 调用频率超限 | 限制重试频率，下一分钟再试 |
| `61003` | 小程序未授权给当前第三方平台 | 检查本地授权状态和微信开放平台授权关系 |

#### 安全提醒

> `session_key` 不应返回给前端或通过网络在业务系统间随意传输。应由服务端使用 `openid` 建立业务登录关系，并向前端签发自身的登录凭证。

### 3. 半屏小程序管理

#### 前置条件

1. 第三方平台需要获得权限集 `18`
2. 目标账号必须是仍在授权状态的小程序
3. 接口使用授权小程序的 `authorizer_access_token`，由现有 EasyWeChat 授权小程序实例自动维护
4. 微信不支持个人主体小程序使用半屏小程序能力

后台入口位于“微信第三方平台 > 授权账号”，在小程序账号的操作列点击“半屏小程序”。管理页面分为“调用的半屏小程序”和“已授权调用方”两个页签。

#### Service 调用示例

```php
use app\wechat\libs\open\Constant;
use app\wechat\service\OpenService;

$agency = OpenService::getInstnace()->miniProgramAgency($authorizerAppid);

// 当前小程序作为调用方
$agency->addEmbedded($embeddedAppid, '业务接入');
$agency->getEmbeddedList(0, 10);
$agency->deleteEmbedded($embeddedAppid);

// 当前小程序作为半屏小程序
$agency->setAuthorizedEmbedded(Constant::EMBEDDED_AUTH_CONFIRM);
$agency->getOwnList(0, 10);
$agency->deleteAuthorizedEmbedded($authorizedAppid);
```

#### 授权方式

| 常量 | 值 | 说明 |
| --- | --- | --- |
| `Constant::EMBEDDED_AUTH_CONFIRM` | `0` | 需要管理员验证 |
| `Constant::EMBEDDED_AUTH_AUTO_APPROVE` | `1` | 自动通过授权 |
| `Constant::EMBEDDED_AUTH_AUTO_REJECT` | `2` | 自动拒绝授权 |

#### 微信侧限制

- 一个小程序最多调用 10 个半屏小程序
- 一个小程序一天最多申请 50 个半屏小程序
- 24 小时内最多申请 3 次同一个半屏小程序
- 一个半屏小程序最多授权给 10000 个小程序调用
- 服务商一天最多代 10 个小程序申请添加同一个半屏小程序


### 4. component_verify_ticket 缓存恢复

授权事件接收地址 `/wechat/open/wxcallback_component` 会将微信推送记录保存到 `{DB_PREFIX}wechat_open_wxcallback_component` 表。业务通过 `OpenService::getOpenApp()` 获取开放平台实例时，如果当前缓存中不存在 `component_verify_ticket`，系统会自动读取数据库中 11 小时安全窗口内最新的合法 Ticket 并回填缓存。

缓存恢复仅处理 MySQL、Redis 服务均正常但 Ticket 缓存缺失的场景。数据库连接、Redis 连接或缓存写入异常会继续向上抛出，不会被恢复逻辑隐藏。

恢复结果会记录以下日志：

- Notice：已从数据库恢复 `component_verify_ticket` 缓存
- Warning：数据库中不存在安全有效期内的 `component_verify_ticket`

排查缓存恢复问题时，依次确认：

1. 授权事件接收地址能够正常收到微信每 10 分钟推送的 Ticket
2. 回调记录表中存在 11 小时内且 `body.ComponentVerifyTicket` 非空的记录
3. Redis 服务和 EasyWeChat 缓存配置能够正常读写
4. 执行 `cd tp6 && php tests/wechat_open_verify_ticket_db_fallback_test.php` 验证恢复流程

### 5. 主动启动 Ticket 推送

新环境尚未收到第一条 `component_verify_ticket`，或授权事件接收 URL 长期收不到推送时，可以主动请求微信启动或恢复 Ticket 推送服务。

使用前确认：

1. 微信开放平台已配置并启用授权事件接收 URL `/wechat/open/wxcallback_component`
2. `open.app_id` 与 `open.secret` 配置正确

后台主入口位于“微信第三方平台 > 开发调试 > 授权事件推送”。点击“启动 Ticket 推送”并确认后，在同页日志中检查是否收到新的 `component_verify_ticket`。

SSH 或脚本场景可在 `tp6` 目录执行：

```bash
php think wechat:start-push-ticket
```

接口返回 `errcode = 0` 仅表示微信已接受请求，Ticket 仍会异步推送到授权事件接收 URL。

上一节的方案一（MySQL 自动恢复）负责在系统内部从数据库回填 Ticket 缓存，本功能负责向微信重新请求 Ticket，两者互为补充且没有代码耦合。

后台和命令均依赖 `OpenService` 能正常构造，不覆盖 Redis 宕机场景。此时可按微信官方接口说明，使用 curl 直接调用 `api_start_push_ticket`。

### 注意事项

1. 建议开启 redis 作为 easywechat 缓存，可以本地和远程共用同一套配置（vertify_key等）
2. 开启计划任务`OpenCleanWxcallbackLogScript`, 定期清理日志

## 授权小程序虚拟支付道具

从「微信第三方平台 → 授权账号」选择已授权小程序，进入「虚拟支付」。本功能仅维护提交任务和处理结果，不提供微信端全量道具列表。

### 部署准备

1. 确认小程序已开通虚拟支付并授权权限集 157，第三方平台的 Ticket 和授权令牌可用。缺少权限时先同步账号详情，必要时重新授权。
2. 各小程序的沙箱和现网 AppKey 以明文保存在配置表的 `app_key` 字段中。限制数据库、备份和 SQL 日志的读取权限。新装无需配置加密主密钥。
3. 新装随 `install/Wechat.sql` 建表。存量站点通过配套迁移或仅执行其中三条 `cms_wechat_open_virtual_pay_*` 建表语句，替换站点前缀。主应用的两张操作日志表需支持完整 IPv6 地址。先同步主应用的操作日志过滤，确保配置请求不会保存 `virtual_pay_key` 和响应正文，再开放配置权限。
4. 在 `tp6/` 运行 `php think module:menu-sync wechat --dry-run` 核对差异，再运行 `php think module:menu-sync wechat`。按角色授予查看道具任务权限，并按需分别授予上传、发布和基础配置权限。
5. 首次进入默认选中沙箱环境。管理员在「基础配置」分别保存小程序的沙箱和现网 AppKey。页面只能查看配置状态或替换 AppKey。部署后用沙箱检查上传、查询、发布和恢复，再由操作人员确认正式环境的发布。

### 从密文存储升级

已有 `key_ciphertext` 字段的站点请先暂停虚拟支付操作并备份配置表。在 `tp6/` 执行 `php think migrate:run`，仅执行建表 SQL 无法转换旧表。有历史密文时，迁移需临时保留 PHP Sodium 和原有的 `[wechat]` 下的 `virtual_pay_master_key`。解密失败时核对旧密钥后重试。升级并验证签名成功后可删除该配置。回退到密文版本时需恢复升级前的配置表和原主密钥。

### 操作与恢复

在「道具管理」选择环境，点击「上传道具」。可逐行填写，也可点击「从 Excel 导入」选择微信道具定价表，或下载空白模板填写。每个小程序可分别导入同一份文件，请在提交前核对账号和环境。

- 浏览器只读取 `.xlsx` 的首个工作表。首个非空行应包含「道具id、道具名称、道具图片、道具价格、备注」，列顺序不限。建议将 ID 列设为文本以保留前导零。价格按元填写，最多两位小数，服务端换算为分。图片可使用微信可访问的 JPG、PNG 地址或微信道具图片链接，优先读取单元格内有效的图片地址，其次读取超链接目标。备注空白时使用道具名称。
- 导入跳过空行，保留已填写的道具并追加有效数据。如果 ID 重复或内容不合规，整次导入取消并提示错误行号，修正后可重新选择文件。
- 文件在本地解析，导入后仍可编辑、增删。点击「提交上传」才会发送列表并创建当前账号和环境的任务。

独立部署模块时，需将 [SheetJS CE 0.20.3](https://cdn.sheetjs.com/xlsx-0.20.3/xlsx-0.20.3.tgz) 的 `dist/xlsx.mini.min.js` 和 `dist/LICENSE` 放在 `public/statics/admin/sheetjs/0.20.3/` 下。配套主应用已包含这两份文件。

![多行上传示例](docs/virtual-pay-upload.png)

上传到开发版本后，在详情勾选待发布的道具，核对环境和清单，再手动确认发布。未勾选的道具仍可在原上传批次中选择。发布失败时可以从来源批次查看原因。

![选择上传成功的道具发布](docs/virtual-pay-publish.png)

微信每次只处理一个道具，查询接口按环境返回当前结果。同一账号和环境一次处理一个批次。离开详情后停止轮询，微信已受理的任务仍可能完成。再次进入对应环境的「任务记录」，点击「继续处理」，先查询在途结果。仅有查看权限的人员不会推进任务。

若获取或刷新微信授权凭证失败，或微信提示签名或授权异常，整个批次暂停。检查第三方平台 Ticket、当前环境的 AppKey、授权和 IP 白名单，修正后由具备对应上传或发布权限的人员在详情中点击「恢复处理」。已受理的道具会继续查询。

![签名异常后暂停批次](docs/virtual-pay-paused.png)

上传成功时核对道具 ID、名称、价格和备注，图片经微信转存，地址不作比对。查询在途道具时，若微信返回无任务（`status=0`）或明细无法确认当前道具结果，系统标记「待核对」，确认微信空闲后继续下一条。请在微信公众平台核实该条的实际状态，避免重复操作。回退版本时保留道具批次和明细表，已发往微信的发布不会随代码回退撤销。

[微信接入指南](https://developers.weixin.qq.com/miniprogram/dev/platform-capabilities/business-capabilities/virtual-payment.html) · [上传](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_upload_goods.html) · [查上传](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_upload_goods.html) · [发布](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_start_publish_goods.html) · [查发布](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_publish_goods.html)

## 授权小程序虚拟支付订单查询与退款

沿用授权小程序的虚拟支付权限集 157、环境和 AppKey。仅支持现金单。无需新建订单表、退款表或定时任务。

### 授权和上线

1. 先配套升级主应用的 `OperationlogModel::record()`，将 `open.xpay` 的 `query`、`refund` 纳入日志过滤，避免保存 OpenID、单号、金额和响应正文。通用推送日志也不保存 `xpay_refund_notify` 的正文。
2. 在 `tp6/` 运行 `php think module:menu-sync wechat --dry-run` 核对差异，确认后运行 `php think module:menu-sync wechat`。为可进入「授权账号」的角色授予「虚拟支付 · 订单查询」。需要退款时再授予「虚拟支付 · 发起退款」。仅查单角色无需查看道具任务。
3. 使用测试小程序的沙箱订单验证查询、部分退款、剩余金额和到账状态。退款参数表列出了支付签名，注意事项还提及用户态签名。本实现沿用服务端支付签名。请先验证当前授权方式可用，再向正式操作人员授权。若微信要求额外的用户登录态，暂停开放退款，不向操作人员索取会话密钥。

### 订单查询

选择小程序和环境，输入下单用户的 OpenID 和下单时的商户订单号或微信内部单号。微信支付账单中的渠道单号、交易单号不能直接用于该接口。Apple 支付订单请用户从 App Store 申请退款。

![查询虚拟支付订单（模拟数据）](docs/virtual-pay-order.png)

### 发起和复查退款

金额默认等于全部剩余可退金额，可按元改小，最小 0.01 元。超过支付后 180 天平台不退还手续费，超过 365 天不能发起。余额变化后需重新确认。退款仅处理资金，业务权益需另行处理。

![退款确认（模拟数据）](docs/virtual-pay-refund.png)

**请在确认时复制退款单号。** 后台不保存退款记录。微信受理或商户扣款后仍需刷新，直到确认用户收款。提交超时时先用原退款单号核实，避免重复提交。关闭页面后，选择原小程序和环境，填入同一 OpenID，将商户退款单号填在「商户订单号」栏复查。

回退前撤销新增权限，保留在途单号，配套回退主应用和微信模块。代码回退无法撤销微信已受理的退款。

[查询创建的订单](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_query_order.html) · [启动订单退款任务](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_refund_order.html)

## 虚拟支付设置（运营工作台）

在「授权账号」中选择已授权小程序，打开「虚拟支付设置」。业务操作实时调用[微信虚拟支付接口](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/)。页面仅在本次打开期间保留操作进度、最近查询结果和临时凭证。刷新、关闭页面或切换环境前请复制需要复查的单号。

### 启用与权限

- 新权限节点为 `wechat/open.xpay/live`，包含提现、扣款、充值等操作，仅授予具备相应资金操作权限的管理员。存量站点按原有菜单同步流程加入该节点。查单、退款、查看道具任务、上传和发布的独立权限仍需分别授予。
- 沿用后台身份、权限与小程序授权信息，不需要虚拟支付业务表、迁移或后台队列。上线时同步主项目的 `OperationlogModel` 变更，确保请求和响应不写入后台操作日志。旧「虚拟支付」入口仍使用原有配置和批次记录。
- 请通过 HTTPS 操作。默认使用沙箱。部分查询仅用环境验签，返回正式数据。无环境字段的操作和仅验签的写操作需切换正式环境。
- 在「账户设置 → 基础配置」中临时填写当前环境 AppKey，订阅扣款还需支付应用编号。代币查询、扣减、退款需配置对应用户的 OpenID、当前登录密钥和用户 IP。仅有 OpenID 无法生成用户态签名。商家解约不支持代调用，需提供当前小程序自有令牌。

### 操作流程

| 模块 | 操作说明 |
| --- | --- |
| 订单管理 | 输入用户 OpenID 和一种单号查单。退款时复查余额及资格，申请后再查退款单。发货只通知微信，不补发商品。苹果订单先用收据单号查交易。 |
| 道具管理 | 可使用原有 Excel 模板。逐件上传、发布和核对结果，离开模块暂停后续提交。结果未知时先到任务进度核对，不自动重发。 |
| 代币管理 | 查询、赠送、扣减以枚为单位。退款可带入本次扣减凭证，也可输入历史支付单号。历史代币交易没有独立查单能力，退款由微信核验。 |
| 订阅管理 | 查协议后发预通知。到达约定时间后人工核对并发起扣款，按生成的商户单号查结果。可单独解约。 |
| 资金管理 | 先查余额，再输入明确的提现金额。按提现单号复查到账状态。 |
| 账单下载 | 按交易类型和日期筛选。支付订单和微信支付账单需凭任务号查询下载进度。日结、苹果月结按账期获取临时链接。 |
| 广告金 | 按结算周期查发放，下载通用赠送对应订单。绑定并审核通过后可选择账户充值，按时间查充值和回收记录。 |
| 投诉处理 | 按日期分页，状态只筛选当前页。详情内可查协商记录、查看图片、上传回复凭证、回复或完成处理。 |
| 账户设置 | 管理临时凭证，查看受限能力、管控原因和恢复指引。 |

超时或结果未知时先查单，勿重复提交。所有操作以微信最终状态为准。回退代码无法撤销已提交的交易。

在 `tp6/` 执行 `php tests/wechat_virtual_pay_live_test.php` 可离线检查全部实时请求。已安装 Chrome 且 Node 可解析 `playwright-core` 时，运行 `node tests/wechat_virtual_pay_view_test.cjs` 可编译正式模板并用拦截的微信响应测试页面，无需数据库及真实凭证。
