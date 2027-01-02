<div id="app" v-cloak>
    <el-card>
        <div slot="header" class="clearfix">
            <span>授权账号</span>
        </div>

        <div style="margin-bottom: 20px;">
            <el-alert
                    style="margin-bottom: 15px;"
                    title=""
                    type="info"
                    :closable="false">
                <p style="font-weight: bold">
                    授权帐号指的是获得公众号或者小程序管理员授权的帐号，服务商可为授权帐号提供代开发、代运营等服务</p>
            </el-alert>
        </div>

        <div class="filter-container" style="margin-top: 15px;">
            <el-form :inline="true" :model="searchForm" size="small">
                <el-form-item label="APPID">
                    <el-input v-model="searchForm.appid" placeholder="不支持模糊搜索"></el-input>
                </el-form-item>
                <el-form-item label="名称">
                    <el-input v-model="searchForm.name" placeholder=""></el-input>
                </el-form-item>
                <el-form-item label="授权状态">
                    <el-select v-model="searchForm.authorization_status" style="width: 120px">
                        <el-option label="全部" value=""></el-option>
                        <el-option label="已授权" value="1"></el-option>
                        <el-option label="未授权" value="0"></el-option>
                    </el-select>
                </el-form-item>
                <el-form-item v-if="searchForm.account_type === '1'" label="排序方式">
                    <el-select v-model="searchForm.sort_by" @change="search" style="width: 150px">
                        <el-option v-for="metric in visitMetrics" :key="metric.key" :value="metric.key"
                                   :label="metric.label + ' ↓'"></el-option>
                        <el-option label="最新授权" value="id"></el-option>
                    </el-select>
                </el-form-item>
                <el-form-item label="">
                    <el-button type="primary" @click="search">查询</el-button>
                    <el-button type="success" @click="handleBatchSyncAuthorizerInfo">批量拉取授权用户</el-button>
                    <el-button v-if="searchForm.account_type === '1'" type="primary"
                               :loading="visitLoading" @click="openVisitSyncDialog">批量同步访问数据</el-button>
                    <el-button v-if="searchForm.account_type === '1' && batchReleaseUrl" type="primary"
                               @click="openNewIframeByUrl('批量发布版本', batchReleaseUrl)">批量发布版本</el-button>
                </el-form-item>
            </el-form>
        </div>

        <el-tabs v-model="searchForm.account_type" @tab-click="handleSwitchAccountType">
            <el-tab-pane label="小程序" name="1"></el-tab-pane>
            <el-tab-pane label="公众号" name="0"></el-tab-pane>
        </el-tabs>

        <el-table
                :data="lists"
                highlight-current-row
                style="width: 100%">

            <el-table-column
                    label="账号"
                    :min-width="searchForm.account_type === '1' ? 190 : 100">
                <template slot-scope="props">
                    <p style="font-weight: bold;margin: 0;">{{props.row.name}}</p>
                    <p style="margin: 0;">{{props.row.authorizer_appid}}</p>
                </template>

            </el-table-column>

            <el-table-column v-if="searchForm.account_type === '1'" label="访问数据" min-width="220" key="visits">
                <template slot-scope="{row}">
                    <template v-if="row.visit_date">
                        <div class="visit-metrics">
                            <span v-for="metric in visitMetrics" :key="metric.key"
                                  :class="{'visit-selected': metric.key === searchForm.sort_by}">
                                {{ metric.short }} <span>{{ formatCount(row[metric.key]) }}</span>
                            </span>
                        </div>
                        <small :title="'同步时间 ' + formatVisitTime(row.visit_update_time)">
                            {{ row.visit_date }}
                        </small>
                    </template>
                    <small v-else>{{ Number(row.authorization_status) ? '暂未同步' : '未授权' }}</small>
                </template>
            </el-table-column>

            <el-table-column
                    label="账号类型"
                    min-width="80">
                <template slot-scope="props">
                    <template v-if="props.row.account_type == 0">
                        <span>公众号</span>
                    </template>
                    <template v-else>
                        <span>小程序</span>
                    </template>
                </template>
            </el-table-column>

            <el-table-column
                    label="认证状态"
                    min-width="80">
                <template slot-scope="props">
                    <template v-if="props.row.is_verify == 0">
                        <span style="color: red;">未认证</span>
                    </template>
                    <template v-else>
                        <span>已认证</span>
                    </template>
                </template>
            </el-table-column>

            <el-table-column
                    prop="account_status_text"
                    label="运营状态"
                    min-width="80">
                <template slot-scope="props">
                    <template v-if="props.row.account_status_text == '正常'">
                        <span>{{ props.row.account_status_text }}</span>
                    </template>
                    <template v-else>
                        <span style="color: red;">{{ props.row.account_status_text }}</span>
                    </template>
                </template>
            </el-table-column>

            <el-table-column
                    prop="authorization_status"
                    label="授权状态"
                    min-width="80">
                <template slot-scope="props">
                    <template v-if="props.row.authorization_status == 0">
                        <span style="color: red">未授权</span>
                    </template>
                    <template v-else>
                        <span>已授权</span>
                    </template>
                </template>
            </el-table-column>

            <el-table-column
                    v-if="searchForm.account_type === '1'"
                    label="小程序版本"
                    min-width="100">
                <template slot-scope="props">
                    <p  style="margin:0;font-size: 12px;">
                        线上:
                        <span v-if="props.row.versionInfo && props.row.versionInfo.release_info" style="font-weight: bold;">{{ props.row.versionInfo.release_info.version }}</span>
                        <span v-else>-</span>

                    </p>
                    <p style="margin:0;">
                        <el-button @click="handleMiniProgramVersion(props.row)" type="text" size="mini">版本管理
                        </el-button>
                    </p>
                </template>
            </el-table-column>

            <el-table-column
                    fixed="right"
                    width="320"
                    align="center"
                    label="操作">
                <template slot-scope="props">
                    <el-button @click="handleSyncAuthorizerInfo(props.row)" type="text" size="mini">同步账号详情
                    </el-button>
                    <el-button @click="handleViewAuthorizerInfo(props.row)" type="text" size="mini">查看详情</el-button>
                    <!--小程序 S-->
                    <template v-if="props.row.account_type == 1">
                        <el-button @click="handleMiniProgramDomain(props.row)" type="text" size="mini">域名管理
                        </el-button>
                        <el-button @click="handleMiniProgramAnalysis(props.row)" type="text" size="mini">数据分析
                        </el-button>
                        <el-button @click="handleMiniProgramOperation(props.row)" type="text" size="mini">运维中心
                        </el-button>
                        <el-button @click="handleMiniProgramPrivacySetting(props.row)" type="text" size="mini">隐私指引
                        </el-button>
                        <el-button
                                @click="handleMiniProgramEmbedded(props.row)"
                                type="text"
                                size="mini"
                                :disabled="props.row.authorization_status != 1">
                            半屏小程序
                        </el-button>
                        <el-button v-if="categoryUrl" type="text" size="mini"
                                   :disabled="props.row.authorization_status != 1"
                                   :title="props.row.authorization_status != 1 ? '请重新授权' : ''"
                                   @click="handleMiniProgramCategory(props.row)">类目管理</el-button>
                        <el-button v-if="xpayUrl" type="text" size="mini"
                                   :disabled="props.row.authorization_status != 1"
                                   @click="handleVirtualPayment(props.row)">虚拟支付</el-button>
                    </template>
                    <!--小程序 E-->
                </template>
            </el-table-column>

        </el-table>
        <div style="margin-top: 20px">
            <el-pagination
                    background
                    @current-change="currentPageChange"
                    layout="prev, pager, next, total"
                    :current-page="currentPage"
                    :page-count="totalCount"
                    :page-size="pageSize"
                    :total="totalCount">
            </el-pagination>
        </div>
    </el-card>
    <el-dialog v-if="visitBatch" title="批量同步访问数据" :visible="true" width="860px" top="5vh"
               custom-class="visit-dialog" :close-on-click-modal="false" :before-close="closeVisitBatch">
        <div class="visit-summary">
            <label>数据日期
                <el-date-picker type="date" size="small" value-format="yyyy-MM-dd" v-model="visitBatch.date"
                                :picker-options="visitBatch.options" :clearable="false"
                                :disabled="visitBatch.started"></el-date-picker>
            </label>
            <span>全部 {{ visitBatch.rows.length }} 个小程序 · 已授权 {{ visitStats.authorized }} · 未授权 {{ visitBatch.rows.length - visitStats.authorized }}</span>
        </div>
        <el-alert v-if="!visitBatch.started" type="warning" :closable="false" show-icon
                  title="将覆盖全部小程序的访问数据，选择更早日期也会覆盖较新的数据。未授权账号将清零。"></el-alert>
        <el-table :data="visitBatch.rows" size="small" :max-height="visitTableHeight" empty-text="暂无小程序">
            <el-table-column label="小程序" min-width="175">
                <template slot-scope="{row}">{{ row.name }}<br><small>{{ row.authorizer_appid }}</small></template>
            </el-table-column>
            <el-table-column label="原数据日期" width="110">
                <template slot-scope="{row}">{{ row.visit_date || '—' }}</template>
            </el-table-column>
            <el-table-column label="原访问次数" width="105" align="right">
                <template slot-scope="{row}">{{ row.visit_date ? formatCount(row.visit_pv) : '—' }}</template>
            </el-table-column>
            <el-table-column label="新访问次数" width="105" align="right">
                <template slot-scope="{row}">{{ row.newPv === null ? '—' : formatCount(row.newPv) }}</template>
            </el-table-column>
            <el-table-column label="同步状态" min-width="165">
                <template slot-scope="{row}"><span :class="'visit-' + row.state">{{ row.message }}</span></template>
            </el-table-column>
        </el-table>
        <div class="visit-summary">
            <span>{{ visitBatch.running ? '同步中' : visitBatch.started ? '同步结束' : '待同步' }}
                {{ visitStats.done }} / {{ visitBatch.rows.length }}</span>
            <span class="visit-success">成功 {{ visitStats.success }}</span>
            <span class="visit-failed">失败 {{ visitStats.failed }}</span>
            <span>未授权 {{ visitStats.unauthorized }}</span>
        </div>
        <el-progress :percentage="visitStats.percent" :show-text="false"></el-progress>
        <div slot="footer">
            <el-button @click="closeVisitBatch">{{ visitBatch.running ? '停止同步' : visitBatch.started ? '关闭' : '取消' }}</el-button>
            <el-button type="primary" v-if="!visitBatch.started" :disabled="!visitBatch.rows.length"
                       @click="startVisitSync(false)">确认同步</el-button>
            <el-button type="primary" v-else-if="!visitBatch.running && visitStats.failed"
                       @click="startVisitSync(true)">重试失败项</el-button>
        </div>
    </el-dialog>
</div>
<style>
    .visit-metrics {display:grid; grid-template-columns:1fr 1fr; gap:0 14px; font-size:12px}
    .visit-metrics > span, .visit-summary {display:flex; justify-content:space-between; gap:6px}
    .visit-summary {align-items:center; flex-wrap:wrap; margin:12px 0}
    .visit-selected, .visit-running {color:#409eff; font-weight:600}
    .visit-success {color:#409430}
    .visit-failed, .visit-unauthorized {color:#e45656}
    .visit-dialog {max-width:96vw; margin-bottom:5vh}
    .visit-dialog .el-dialog__body {padding:0 20px}
</style>
<script>
    $(function () {
        new Vue({
            el: "#app",
            data: {
                searchForm: {
                    appid: '',
                    name: '',
                    account_type: '1',
                    sort_by: 'visit_pv',
                    authorization_status: '',
                },
                visitMetrics: [
                    {key: 'session_cnt', label: '打开次数', short: '打开'},
                    {key: 'visit_pv', label: '访问次数', short: '访问'},
                    {key: 'visit_uv', label: '访问人数', short: '人数'},
                    {key: 'visit_uv_new', label: '新用户数', short: '新增'}
                ],
                visitLoading: false,
                visitBatch: null,
                visitTableHeight: 320,
                batchReleaseUrl: '',
                categoryUrl: '',
                xpayUrl: '',
                lists: [],
                totalCount: 0,
                pageSize: 10,
                pageCount: 0,
                currentPage: 1,
            },
            computed: {
                visitStats() {
                    const stats = {authorized: 0, success: 0, failed: 0, unauthorized: 0}
                    const rows = this.visitBatch ? this.visitBatch.rows : []
                    for (const row of rows) {
                        if (Number(row.authorization_status)) stats.authorized++
                        if (['success', 'failed', 'unauthorized'].includes(row.state)) stats[row.state]++
                    }
                    stats.done = stats.success + stats.failed + stats.unauthorized
                    stats.percent = rows.length ? Math.round(stats.done * 100 / rows.length) : 0
                    return stats
                }
            },
            mounted: function () {
                var that = this
                that.getList();
            },
            methods: {
                formatVisitTime(value) {
                    return this.$options.filters.getFormatDatetime(value)
                },
                formatCount(value) {
                    return Number(value).toLocaleString('zh-CN')
                },
                async visitRequest(action, params) {
                    let response
                    try {
                        response = await $.ajax({
                            url: '/wechat/open.AuthorizerAdmin/list',
                            type: params ? 'POST' : 'GET',
                            data: Object.assign({_action: action}, params),
                            dataType: 'json',
                            global: false,
                            timeout: 45000
                        })
                    } catch (e) {
                        throw new Error('请求超时或响应异常，请刷新核对')
                    }
                    if (!response || !response.status || !response.data) {
                        throw new Error((response && response.msg) || '请求失败')
                    }
                    return response.data
                },
                async openVisitSyncDialog() {
                    this.visitLoading = true
                    try {
                        const data = await this.visitRequest('getVisitSyncTargets')
                        const maxDate = data.max_date
                        this.visitTableHeight = Math.max(150, Math.floor(window.innerHeight * 0.9) - 340)
                        this.visitBatch = {
                            date: maxDate, maxDate, started: false, running: false,
                            options: {disabledDate: day => day > new Date(maxDate + 'T00:00:00')},
                            rows: data.items.map(row => Object.assign({}, row, {
                                state: 'waiting', newPv: null,
                                message: Number(row.authorization_status) ? '等待同步' : '未授权 · 待清零'
                            }))
                        }
                    } catch (e) {
                        this.$message.error(e.message)
                    } finally {
                        this.visitLoading = false
                    }
                },
                async startVisitSync(retry) {
                    const batch = this.visitBatch
                    if (!batch.date || batch.date > batch.maxDate) {
                        return this.$message.error('最晚可选 ' + batch.maxDate)
                    }
                    if (batch.running) return
                    batch.started = batch.running = true
                    const queue = batch.rows.filter(row => !retry || row.state === 'failed')
                    if (retry) {
                        for (const row of queue) {
                            row.state = 'waiting'
                            row.message = '等待同步'
                        }
                    }
                    for (const row of queue) {
                        // 等待停止确认，取消后再发下一条请求。
                        if (batch.confirming) await batch.confirming
                        if (this.visitBatch !== batch) break
                        row.state = 'running'
                        row.message = '同步中…'
                        try {
                            const data = await this.visitRequest('syncVisitData', {
                                date: batch.date, authorizer_appid: row.authorizer_appid
                            })
                            row.newPv = data.visit_pv
                            row.state = data.result
                            if (data.result === 'unauthorized') row.authorization_status = 0
                            row.message = data.result === 'success' ? '同步成功' : '未授权 · 已清零'
                        } catch (e) {
                            row.state = 'failed'
                            row.message = e.message
                        }
                    }
                    batch.running = false
                    if (this.visitBatch === batch) this.search()
                },
                closeVisitBatch() {
                    const batch = this.visitBatch
                    if (batch.confirming) return
                    if (!batch.running) {
                        this.visitBatch = null
                        return
                    }
                    const left = batch.rows.length - this.visitStats.done
                    batch.confirming = this.$confirm('还有 ' + left + ' 个账号未完成。已保存的数据会保留，已发出的请求可能完成。',
                        '停止同步并关闭？', {confirmButtonText: '停止并关闭', cancelButtonText: '继续同步'})
                        .then(() => {
                            this.visitBatch = null
                            this.getList()
                        }, () => { batch.confirming = null })
                },
                // 搜索
                search: function () {
                    this.currentPage = 1;
                    this.getList();
                },
                getList: function () {
                    var that = this
                    var data = {
                        page: this.currentPage,
                        _action: 'getList',
                        appid: this.searchForm.appid,
                        name: this.searchForm.name,
                        account_type: this.searchForm.account_type,
                        sort_by: this.searchForm.sort_by,
                        authorization_status: this.searchForm.authorization_status,
                    }
                    this.httpGet("/wechat/open.AuthorizerAdmin/list", data, function (res) {
                        that.batchReleaseUrl = res.data.batch_release_url
                        that.categoryUrl = res.data.category_url
                        that.xpayUrl = res.data.xpay_url
                        that.lists = res.data.items
                        that.totalCount = res.data.total_items
                        that.currentPage = res.data.page
                        that.pageSize = res.data.limit
                        that.pageCount = res.data.total_pages
                    })
                },
                currentPageChange: function (e) {
                    this.currentPage = e;
                    this.getList();
                },
                handleSyncAuthorizerInfo: function (item) {
                    let that = this
                    const data = {
                        appid: item['authorizer_appid'],
                        _action: 'syncAuthorizerInfo',
                    }
                    this.httpPost("/wechat/open.AuthorizerAdmin/list", data, function (res) {
                        layer.msg(res.msg)
                        if (res.status) {
                            that.getList()
                        }
                    })
                },
                handleViewAuthorizerInfo: function (item) {
                    layer.open({
                        type: 2,
                        title: '账号详情',
                        content: "{:api_url('/wechat/open.AuthorizerAdmin/detail')}" + '?authorizer_appid=' + item['authorizer_appid'],
                        area: ['70%', '80%'],
                    })
                },
                handleSwitchAccountType: function () {
                    this.search()
                },
                handleMiniProgramCategory(item) {
                    const url = this.categoryUrl + '?authorizer_appid=' + encodeURIComponent(item.authorizer_appid)
                    this.openNewIframeByUrl(item.name + '_类目管理', url)
                },
                // 小程序版本管理
                handleMiniProgramVersion: function (item) {
                    let title = item['name'] + '_版本管理'
                    let url = "{:api_url('/wechat/open.MiniProgramCodeAdmin/version')}" + '?authorizer_appid=' + item['authorizer_appid']
                    this.openNewIframeByUrl(title, url)
                },
                // 小程序域名管理
                handleMiniProgramDomain: function (item) {
                    let title = item['name'] + '_域名管理'
                    let url = "{:api_url('/wechat/open.MiniProgramDomainAdmin/index')}" + '?authorizer_appid=' + item['authorizer_appid']
                    this.openNewIframeByUrl(title, url)
                },
                // 小程序数据分析
                handleMiniProgramAnalysis: function (item) {
                    let title = item['name'] + '_数据分析'
                    let url = "{:api_url('/wechat/open.MiniProgramAnalysisAdmin/index')}" + '?authorizer_appid=' + item['authorizer_appid']
                    this.openNewIframeByUrl(title, url)
                },
                // 小程序运维中心
                handleMiniProgramOperation: function (item) {
                    let title = item['name'] + '_运维中心'
                    let url = "{:api_url('/wechat/open.MiniProgramOperationAdmin/index')}"
                        + '?authorizer_appid=' + encodeURIComponent(item['authorizer_appid'])
                    this.openNewIframeByUrl(title, url)
                },
                // 全量拉取授权账号
                handleBatchSyncAuthorizerInfo: function () {
                    let that = this
                    layer.confirm('开始拉取数据？拉取耗时视乎数据量大小。', function (index) {
                        layer.close(index);
                        let offset = 0
                        that.doBatchSyncAuthorizerInfo(offset)
                    })
                },
                doBatchSyncAuthorizerInfo: function (offset = 0) {
                    let that = this
                    const data = {
                        _action: 'batchSyncAuthorizerInfo',
                        offset: offset,
                    }
                    that.httpPost("/wechat/open.AuthorizerAdmin/list", data, function (res) {
                        if (res.status) {
                            // Check has next page
                            if (offset + res.data.count < res.data.total_count) {
                                that.doBatchSyncAuthorizerInfo(offset + res.data.count)
                            } else {
                                layer.msg('拉取完成')
                                that.getList()
                            }
                        } else {
                            layer.msg(res.msg)
                        }
                    })
                },
                // 隐私指引
                handleMiniProgramPrivacySetting: function(item){
                    let title = item['name'] + '_隐私指引设置'
                    let url = "{:api_url('/wechat/open.MiniProgramAdmin/privacySetting')}" + '?authorizer_appid=' + item['authorizer_appid']
                    this.openNewIframeByUrl(title, url)
                },
                handleVirtualPayment: function (item) {
                    const url = this.xpayUrl + '?authorizer_appid=' + encodeURIComponent(item.authorizer_appid)
                    this.openNewIframeByUrl(item.name + '_虚拟支付', url)
                },
                // 半屏小程序管理
                handleMiniProgramEmbedded: function (item) {
                    let title = item['name'] + '_半屏小程序'
                    let url = "{:api_url('/wechat/open.MiniProgramEmbeddedAdmin/index')}"
                        + '?authorizer_appid=' + encodeURIComponent(item['authorizer_appid'])
                    this.openNewIframeByUrl(title, url)
                },
            }
        });
    })
</script>
