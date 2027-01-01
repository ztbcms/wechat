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

## 虚拟支付运营工作台

在「微信第三方平台 → 授权账号」选择小程序，点击「虚拟支付」。默认进入沙箱。订单、道具、资金和投诉等业务实时请求[微信虚拟支付接口](https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/)。页面刷新、关闭或切换环境会清空临时凭证、本页队列和查询结果，操作前请复制需要复查的单号。

### 部署与权限

1. 确认小程序已开通虚拟支付并授权权限集 157，平台 Ticket 和授权令牌可用。使用 HTTPS 访问后台。
2. 新装使用 `install/Wechat.sql` 中的 `cms_wechat_open_virtual_pay_config` 表。已使用明文 AppKey 的站点可沿用原配置。若仅部署过实时入口，请按站点前缀补建配置表。无需道具批次表、明细表或后台队列。主项目提供迁移清理旧任务表，升级步骤见下文。
3. 同步主项目的 `OperationlogModel` 变更。业务请求和响应不写操作日志。配置操作记录小程序、环境和操作人，不记录密钥。确认操作日志表支持 IPv6。
4. 在 `tp6/` 运行 `php think module:menu-sync wechat --dry-run` 核对菜单，需要同步时运行 `php think module:menu-sync wechat`。授权账号页仅展示一个入口，使用已有权限节点决定可操作范围。

| wechat/open.xpay 下的节点 | 权限 |
| --- | --- |
| configure | 在账户设置中保存和替换 AppKey |
| query | 查询订单，可仅授予此项 |
| refund | 申请退款，需同时有 query |
| index | 实时查询微信当前道具任务 |
| upload、publish | 分别上传、发布道具，均需 index 核对进度 |
| live | 其余实时业务，含发货、扣款、提现、广告金等，仅授予具备相应资金操作权限的人员 |

### 清理旧版道具任务表

1. 升级前核对未完成的任务，停用旧版批次处理程序。按实际表前缀备份 `wechat_open_virtual_pay_item` 和 `wechat_open_virtual_pay_batch`。如有外部代码调用旧批次服务，请先改用实时接口。
2. 部署工作台及配套主项目后，在主项目 `tp6/` 目录运行 `php think migrate:run`。仍使用旧版密文配置的站点请先阅读下方密文升级说明。
3. 迁移 `20261231090000` 仅删除当前表前缀下的道具明细表和批次表，缺表时跳过。原有 `wechat_open_virtual_pay_config` 配置表保留。首次安装模块的 SQL 无需创建任务表。

**删除任务历史不可逆。** 回退旧版批次功能需从备份恢复两张表。删除本地历史不会取消微信已受理的操作，请在工作台核对微信当前任务，避免重复提交。

### 账户设置

- 在「账户设置 → 基础配置」核对小程序和当前环境，输入 AppKey 并确认保存或替换。正式和沙箱独立配置。原有 AppKey 自动生效，页面仅显示当前环境是否已配置。保存成功仅表示写入完成，建议先查单验证签名。
- 配置表沿用明文 `app_key` 字段，请限制数据库、备份和 SQL 日志的读取权限。签名在服务端完成，常规业务请求不传 AppKey。
- 订阅扣款的支付应用编号、代币操作所需的 OpenID、登录密钥和 IP、商家解约所需的小程序自有令牌均只应用到当前页面。清除临时凭证不影响已保存的 AppKey。
- 部分查询即使使用沙箱凭证也会返回正式数据。正式专用接口和仅验签的写操作需要切换至正式环境。

### 从密文存储升级

已有 `key_ciphertext` 字段的站点请先暂停虚拟支付操作并备份配置表。在 `tp6/` 执行 `php think migrate:run`，仅执行建表 SQL 无法转换旧表。有历史密文时，迁移需临时保留 PHP Sodium 和原有的 `[wechat]` 下的 `virtual_pay_master_key`。解密失败时核对旧密钥后重试。升级并验证签名成功后可删除该配置。回退到密文版本时需恢复升级前的配置表和原主密钥。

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
| 账户设置 | 保存或替换 AppKey，管理临时凭证，查看受限能力、管控原因和恢复指引。 |

道具列表只在本页维护。关闭后不能恢复队列，可在「任务进度」查询微信当前任务。升级前请先核对旧版未完成的任务。

退款后请保留退款单号。复查时填写原 OpenID，将退款单号填入商户订单号。超时或结果未知时先查单，勿重复提交。所有操作以微信最终状态为准。回退代码无法撤销已提交的交易。

在 `tp6/` 执行 `php tests/wechat_virtual_pay_live_test.php` 可离线检查全部实时请求。已安装 Chrome 且 Node 可解析 `playwright-core` 时，运行 `node tests/wechat_virtual_pay_view_test.cjs` 可编译正式模板并用拦截的微信响应测试页面，无需数据库及真实凭证。

## 授权小程序的服务类目

从「微信第三方平台 → 授权账号 → 小程序 → 类目管理」或账号详情进入。管理页实时查询微信，详情查询失败时显示上次同步的名称。按主体查类目仅供参考，实际可添加范围取自当前小程序。代码提审仍使用权限集 18 的类目名称接口。

![已设置类目与额度](docs/category-list.png)

### 上线与授权

1. 配套部署主应用对 `open.MiniProgramCategoryAdmin` 的通用操作日志过滤，避免保存素材 ID 与上传响应。业务日志只记录操作人、账号、动作、类目和结果。无需新表、队列或环境变量。
2. 在主应用 `tp6/` 执行 `php think module:menu-sync wechat`。授权账号下新增五个隐藏节点。查看需要 index，添加、补交和删除分别另需 add、modify、delete。上传图片另需 upload。沿用授权账号列表的后台角色范围。
3. 小程序须处于授权中并授权权限集 30。缺失时先同步账号详情，仍缺失再重新授权。用测试小程序核对资质分组和上传限制，确认第三方平台业务回调能收到 `wxa_category_audit`。审核通过和驳回会在 HTTP 响应发送后同步账号快照，失败时可手动同步。

### 操作与复查

- 已设置条数受 category_limit 限制，本周期剩余添加次数为 quota，周期上限为 limit。删除后重新查询微信，不假定退回次数。
- 每次添加一个二级类目。按微信原分组及备注上传材料，服务端核对名称，组合要求由微信判定。支持 JPG、PNG、GIF，建议每张 2 MB 以内，应用最多接收 10 MB，实际还受服务器和微信限制。临时素材失效后重新上传。
- 审核中不可删除。未通过可按原因补交，不能改类目 ID。提交成功后刷新查看实际状态。超时或刷新失败时先复查，避免重复提交。回退前撤销写权限，代码回退无法撤销已提交的微信操作。

![补交资质](docs/category-edit.png)

在主应用 `tp6/` 运行 `php app/wechat/tests/MiniProgramCategoryTest.php`。配套主仓库另提供 `php tests/wechat_category_admin_test.php` 和 `node tests/wechat_category_view_test.cjs`，浏览器测试依赖 Chrome 和 playwright-core。测试及截图使用模拟数据。

### 授权小程序批量发布版本

在「微信第三方平台 → 授权账号 → 小程序」进入「批量发布版本」。仅处理授权中的小程序。接口权限以微信实时响应为准，本地权限集快照缺失不阻止检查。遇到 61003 时请核对微信授权并同步账号。

#### 部署与授权

在主项目的 tp6/ 目录运行以下命令，确认预览的变更符合预期后再执行同步。无需新增数据表、配置项或队列进程。

```sh
php think module:menu-sync wechat --dry-run
php think module:menu-sync wechat
```

为已有授权账号列表权限的角色分配 wechat/open.MiniProgramBatchReleaseAdmin 下的节点。只读角色授予 index（查看与检查），发布角色同时授予 index 和 release（执行发布）。名单和检查均使用 POST 请求访问 index，分别带上查询参数 \`_action=candidates\` 和 \`_action=check\`。若已试用四节点版本，刷新工作台并核对原 candidates、check 遗留权限。原有单个版本管理的授权独立保留，配置只读角色时还需核对其原有权限。

#### 使用与异常处理

1. 默认查询近 7 个自然日的 weapp_audit_success，按微信事件时间去重。日志可能被清理或漏推，可改选全部授权小程序，或每行粘贴一个 APPID 后识别名单。
2. 点击检查版本。浏览器最多同时检查 3 个账号，直接查询微信。筛选目标审核版本后全选，隐藏项自动取消勾选。首次发布需单独勾选。同版本号不同代码请在原有单个版本管理中人工核实。
3. 核对分组数量后确认一次。每次发送一个发布请求，服务器复查账号、审核单、审核版本、原线上版本。微信发布接口不能指定审核单，执行期间请避免对同一账号再次提审、发布或回退。
4. 保留工作台页面。暂停、停止或关闭页面均不能撤销已发出的请求。浏览器超时后服务端可能仍在执行。页面关闭不保存队列，重新进入需重新检查。账号操作日志的来源标识为 wechat_batch_release。
5. 结果行展示微信错误码、安全的业务说明及查询到的线上版本。系统异常可按 APPID 和执行阶段排查错误日志。失败项可复制或重新检查后再次确认。待确认项先复查线上版本，勿直接重发。线上版本与目标相同只表示已上线。微信已确认成功但刷新失败时，可打开单个版本管理刷新缓存。
6. 回退功能前先停止后续发布、核对在途项、撤回批量权限，再回退模块代码。已上线版本需按账号单独评估回退。

#### 离线验证

从 tp6/ 运行 `php app/wechat/tests/MiniProgramBatchReleaseTest.php`。发布测试使用模拟客户端，名单测试使用 PDO SQLite 内存库。另运行 `php app/wechat/tests/MiniProgramCategoryTest.php` 和 `php app/wechat/tests/OpenAgencyManagementTest.php` 回归现有接口。上线前在测试账号上核对真实首次发布响应、权限集及缓存刷新结果。
