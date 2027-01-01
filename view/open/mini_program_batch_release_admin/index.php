<style>
    #batch-release {
        color: #303133;
        font-size: 14px;
        background: white;
        display: flex;
        flex-direction: column;
        height: calc(100vh - 20px);
        min-height: 565px;
        border: 1px solid #ebeef5;
        border-radius: 5px;
    }
    #batch-release .bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    #batch-release .head,
    #batch-release footer {
        padding: 16px 20px;
        border-bottom: 1px solid #ebeef5;
    }
    #batch-release footer {
        border-top: 1px solid #ebeef5;
        border-bottom: 0;
    }
    #batch-release .right {
        margin-left: auto;
    }
    #batch-release .steps {
        width: 390px;
        max-width: 100%;
        padding: 10px 12px;
    }
    #batch-release .steps .el-step__title {
        white-space: nowrap;
        max-width: none;
        font-size: 14px;
    }
    #batch-release h2 {
        font-size: 19px;
        margin: 5px 0 0;
    }
    #batch-release small {
        color: #737d8b;
        font-size: 12px;
        display: block;
    }
    #batch-release .tools {
        padding: 10px 20px;
    }
    #batch-release .scroll {
        flex: 1;
        min-height: 120px;
        overflow: auto;
    }
    #batch-release .form {
        padding: 4px 20px 18px;
    }
    #batch-release .form > div {
        margin-bottom: 12px;
    }
    #batch-release table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        font-size: 13px;
        text-align: left;
    }
    #batch-release th,
    #batch-release td {
        padding: 11px 14px;
        border-bottom: 1px solid #ebeef5;
        white-space: nowrap;
    }
    #batch-release th {
        position: sticky;
        top: 0;
        background: #f4f7fb;
        z-index: 2;
        color: #606b7c;
    }
    #batch-release .selected {
        background: #eff7ff;
    }
    #batch-release .active {
        background: #eaf4ff;
        color: #1673ca;
    }
    #batch-release tr:hover {
        background: #f5faff;
    }
    #batch-release .wrap {
        white-space: normal;
        overflow-wrap: anywhere;
        min-width: 145px;
    }
    #batch-release .el-button + .el-button {
        margin-left: 0;
    }
    #batch-release .el-progress {
        margin: 10px 0;
    }
    #batch-release .el-dialog {
        max-width: 95%;
        overflow-wrap: anywhere;
    }
    #batch-release .el-dialog__body {
        padding: 8px 20px;
    }
    #batch-release .danger {
        color: #ca4545;
    }
    #batch-release .empty {
        text-align: center;
        color: #707b87;
        padding: 28px;
    }
</style>
<div id="batch-release" v-cloak>
    <div class="head bar">
        <div><small>微信第三方平台　/　授权账号　/　小程序</small>
            <h2>批量发布版本 <el-tag v-if="!writable" size="small" type="info">只读</el-tag></h2>
        </div>
        <el-steps simple class="steps right" :active="step" finish-status="success">
            <el-step title="选择名单"></el-step><el-step title="检查版本"></el-step><el-step title="执行发布"></el-step>
        </el-steps>
    </div>
    <el-alert v-if="error" :title="error" type="error" :closable="false"></el-alert>
    <template v-if="step===0">
        <div class="scroll form" key="source">
            <h4>小程序来源</h4>
            <el-radio-group v-model="source" size="small" @change="changeSource" :disabled="busy">
                <el-radio-button label="event">最近审核通过</el-radio-button>
                <el-radio-button label="manual">手动输入 APPID</el-radio-button>
                <el-radio-button label="all">全部小程序</el-radio-button>
            </el-radio-group>
            <template v-if="source==='event'">
                <div class="bar">
                    <el-button v-for="n in [1,3,7,30]" :key="n" size="small" :disabled="busy"
                        :type="days===n?'primary':''" @click="setDays(n)">{{ n===1?'今天':'近 '+n+' 天' }}</el-button>
                    <el-date-picker type="daterange" size="small" value-format="yyyy-MM-dd" v-model="dates"
                        :clearable="false" :disabled="busy" @change="days=0;loadCandidates()"></el-date-picker>
                </div>
                <small>按微信事件发生时间筛选，包含起止日。历史日志可能已清理，查漏时可检查全部小程序。</small>
            </template>
            <template v-if="source==='manual'">
                <el-input type="textarea" :rows="6" v-model="raw" :disabled="busy" @input="list=null"
                    placeholder="每行一个 APPID，自动去除空行和重复项"></el-input>
                <el-button size="small" :loading="busy" @click="loadCandidates">识别名单</el-button>
            </template>
            <div v-if="list">
                <p>有效 {{ list.valid_count }} 个　重复 {{ list.duplicate_count }} 个　无效 {{ list.invalid_count }} 个</p>
                <table v-if="list.total">
                    <thead><tr><th>小程序 / APPID</th><th v-if="source==='event'">最近审核通过</th>
                        <th v-if="source==='manual'">原始行号</th><th>校验结果</th></tr></thead>
                    <tbody><tr v-for="r in list.items" :key="r.authorizer_appid">
                        <td class="wrap">{{ r.name }}<small>{{ r.authorizer_appid }}</small></td>
                        <td v-if="source==='event'">{{ r.last_event_time }}</td>
                        <td v-if="source==='manual'">{{ r.line_no }}</td>
                        <td :class="{danger:!r.valid}">{{ r.reason || '授权中' }}</td>
                    </tr></tbody>
                </table>
                <div v-else class="empty">暂无候选，请调整时间或切换来源</div>
            </div>
        </div>
        <footer class="bar">
            <el-button size="small" @click="loadCandidates" :loading="busy">刷新名单</el-button>
            <el-button class="right" size="small" type="primary" @click="startCheck(list.items.filter(r=>r.valid))"
                :disabled="busy || !list || !list.valid_count">开始检查版本（{{ list ? list.valid_count : 0 }}）</el-button>
        </footer>
    </template>
    <template v-if="step===1">
        <div class="tools">
            <div class="bar">
                <b>{{ sourceTitle }}</b>
                <el-button type="text" :disabled="busy" @click="back">{{ retrying?'返回原批次':'更换名单' }}</el-button>
                <small class="right">{{ busy?'正在检查':'已检查' }}　{{ checked }} / {{ rows.length }}</small>
            </div>
            <el-progress v-if="busy" :percentage="Math.floor(checked*100/rows.length)"></el-progress>
            <div class="bar" v-else>
                <el-button v-for="(num,group) in checkGroups" :key="group" size="mini"
                    :class="{active: filter === group}"
                    @click="filter=group;clearHidden()">{{ checkLabels[group] }} {{ num }}</el-button>
                <el-select class="right" size="small" style="width:155px" v-model="version" @change="filter='all';clearHidden()">
                    <el-option label="全部审核版本" value=""></el-option>
                    <el-option v-for="v in versions" :key="v" :value="v" :label="v"></el-option>
                </el-select>
            </div>
        </div>
        <div class="scroll" key="checks" ref="checks">
            <table>
                <thead><tr>
                    <th v-if="writable"><el-checkbox :value="allSelected" :disabled="busy||!regular.length" @change="selectReady"></el-checkbox></th>
                    <th>小程序 / APPID</th>
                    <th>线上版本</th>
                    <th>审核版本</th>
                    <th>审核状态</th>
                    <th>检查结果</th>
                    <th>操作</th>
                </tr></thead>
                <tbody><tr v-for="r in visible" :key="r.authorizer_appid" :class="{selected:r.selected}">
                    <td v-if="writable"><el-checkbox v-model="r.selected" :disabled="busy||!r.can_release"></el-checkbox></td>
                    <td>{{ r.name }}<small>{{ r.authorizer_appid }}</small></td>
                    <td>{{ r.release_version || (r.check_status==='first_release'?'未上线':'—') }}</td>
                    <td><b>{{ r.audit_version || '—' }}</b></td>
                    <td>{{ auditLabels[r.audit_status] || '—' }}</td>
                    <td class="wrap"><el-tag size="small" :type="checkType(r)">{{ labelFor(r) }}</el-tag>
                        <small v-if="r.check_message!==labelFor(r)">{{ r.check_message }}</small></td>
                    <td><el-button type="text" @click="detail=r">详情</el-button></td>
                </tr></tbody>
            </table>
        </div>
        <footer class="bar">
            <template v-if="writable">
                <el-button size="small" :disabled="busy||!regular.length" @click="selectReady">{{ allSelected?'取消全选':'全选可发布' }}</el-button>
                <span>已选 <b>{{ chosen.length }}</b> 个</span><small>首次发布需单独勾选</small>
            </template>
            <span v-else>当前角色仅可检查版本</span>
            <el-button type="text" v-if="errors.length" :disabled="busy" @click="inspectRows(errors)">重查异常</el-button>
            <el-button class="right" type="primary" size="small" v-if="writable" @click="confirming=true"
                :disabled="!canStartRelease">确认批量发布（{{ chosen.length }}）</el-button>
        </footer>
    </template>
    <template v-if="step===2">
        <div class="tools">
            <div class="bar"><b>{{ releaseProgressTitle }}</b>
                <small class="right">已处理 {{ completed }} / {{ batch.length }}</small></div>
            <el-progress :percentage="Math.floor(completed*100/batch.length)"></el-progress>
            <div class="bar">
                <el-tag v-for="(n,k) in totals" :key="k" :type="resultType(k)" size="small" disable-transitions>
                    {{ states[k] }} {{ n }}
                </el-tag>
            </div>
        </div>
        <div class="scroll" key="results" ref="results">
            <table><thead><tr><th>小程序 / APPID</th><th>版本变化</th><th>提交结果</th><th>说明与操作</th></tr></thead>
                <tbody><tr v-for="r in batch" :key="r.authorizer_appid" :class="{selected:r.state==='running'}">
                    <td>{{ r.name }}<small>{{ r.authorizer_appid }}</small></td>
                    <td>{{ r.release_version||'首次' }} → {{ r.audit_version }}</td>
                    <td><el-tag size="small" :type="resultType(r.state)">{{ states[r.state] }}</el-tag></td>
                    <td class="wrap">{{ r.reason }}
                        <el-button type="text" v-if="['unknown','success','skipped'].includes(r.state)"
                            :disabled="busy||refreshing" @click="verify(r)">复查线上版本</el-button>
                        <small>{{ r.observation }}</small>
                    </td>
                </tr></tbody>
            </table>
        </div>
        <footer class="bar">
            <template v-if="busy">
                <small>请保留当前页面，已发出的请求无法撤销。</small>
                <el-button class="right" size="small" @click="togglePause" :disabled="!canStopRelease">{{ phase === 'paused' ? '继续发布' : '暂停发布' }}</el-button>
                <el-button size="small" :disabled="!canStopRelease" @click="stop">停止后续发布</el-button>
            </template>
            <template v-else>
                <el-button size="small" :disabled="refreshing" @click="step=0;loadCandidates()">重新选取名单</el-button>
                <el-button type="text" v-if="failed.length" @click="copyFailed">复制失败 APPID</el-button>
                <el-button type="primary" size="small" class="right" :disabled="refreshing" v-if="failed.length"
                    @click="startCheck(failed,true)">重新检查失败项</el-button>
            </template>
        </footer>
    </template>
    <el-dialog title="版本详情" :visible="!!detail" @close="detail=null" width="460px">
        <div v-if="detail">
            <b>{{ detail.name }}</b>　{{ detail.authorizer_appid }}
            <p>审核单　{{ detail.auditid || '—' }}</p>
            <p>提审时间　{{ detail.submit_audit_time ? new Date(detail.submit_audit_time*1000).toLocaleString() : '—' }}</p>
            <p>版本说明　{{ detail.audit_desc || '—' }}</p>
            <p>{{ detail.check_message }}</p>
            <el-button v-if="writable && !busy" type="text" @click="openVersion(detail)">打开单个版本管理</el-button>
        </div>
    </el-dialog>
    <el-dialog title="确认批量发布" :visible.sync="confirming" width="460px">
        <p class="bar" v-for="(n,k) in groups" :key="k">{{ k }}<b class="right">{{ n }} 个</b></p>
        <el-alert type="warning" :closable="false" title="将逐个复查并发布，影响线上用户。关闭页面会停止后续任务。"></el-alert>
        <div slot="footer"><el-button size="small" @click="confirming=false">取消</el-button>
            <el-button type="primary" size="small" @click="launch">确认发布 {{ chosen.length }} 个</el-button></div>
    </el-dialog>
    <el-dialog title="请手动复制失败 APPID" :visible="!!copyText" @close="copyText=''" width="460px">
        <el-input type="textarea" readonly :value="copyText" :rows="6"></el-input>
    </el-dialog>
</div>
<script>
$(function () {
    const urls = {
        candidates: "{:api_url('/wechat/open.MiniProgramBatchReleaseAdmin/index')}?_action=candidates",
        check: "{:api_url('/wechat/open.MiniProgramBatchReleaseAdmin/index')}?_action=check",
        release: "{:api_url('/wechat/open.MiniProgramBatchReleaseAdmin/release')}",
        version: "{:api_url('/wechat/open.MiniProgramCodeAdmin/version')}"
    }
    const summarize = (rows, key) =>
        rows.reduce((groups, row) => {
            const label = key(row)
            groups[label] = (groups[label] || 0) + 1
            return groups
        }, {})
    new Vue({
        el: '#batch-release',
        data: {
            step: 0,
            writable: Number('{$canRelease}') === 1,
            source: 'event',
            raw: '',
            days: 7,
            dates: [],
            list: null,
            loading: false,
            error: '',
            rows: [],
            checked: 0,
            version: '',
            filter: 'all',
            retrying: false,
            detail: null,
            confirming: false,
            phase: 'idle',
            checkLabels: {
                all: '全部',
                ready: '可发布',
                first_release: '首次发布',
                same_version: '版本一致',
                rejected: '审核被拒',
                reviewing: '审核中',
                withdrawn: '已撤回',
                delayed: '审核延后',
                no_audit: '暂无审核版本',
                other_status: '未知审核状态',
                error: '异常'
            },
            batch: [],
            refreshing: false,
            copyText: '',
            auditLabels: ['已通过', '被拒绝', '审核中', '已撤回', '审核延后'],
            states: {
                waiting: '等待发布',
                running: '发布中',
                success: '发布成功',
                skipped: '已跳过',
                check_failed: '复查失败',
                failed: '发布失败',
                unknown: '待确认',
                cancelled: '未执行'
            }
        },
        computed: {
            sourceTitle() {
                if (this.retrying) return '失败项复查'
                if (this.source === 'event') return this.dates.join(' 至 ')
                return this.source === 'all' ? '全部小程序' : '手动名单'
            },
            busy() {
                return this.loading || ['running', 'paused', 'stopping'].includes(this.phase)
            },
            inFlight() {
                return this.batch.some(row => row.state === 'running')
            },
            canStartRelease() {
                return this.writable && !this.busy && this.chosen.length > 0
            },
            canStopRelease() {
                return (
                    ['running', 'paused'].includes(this.phase) &&
                    this.batch.some(row => row.state === 'waiting')
                )
            },
            releaseProgressTitle() {
                if (this.phase === 'paused') return this.inFlight ? '当前项完成后暂停' : '已暂停'
                return {
                    running: '正在发布',
                    stopping: '当前项完成后停止',
                    stopped: '已停止后续发布',
                    completed: '发布流程结束'
                }[this.phase]
            },
            versions() {
                return Array.from(new Set(this.rows.map(r => r.audit_version).filter(Boolean)))
            },
            matching() {
                return this.rows.filter(r => !this.version || r.audit_version === this.version)
            },
            checkGroups() {
                return { all: this.matching.length, ...summarize(this.matching, this.groupFor) }
            },
            visible() {
                return this.matching.filter(r => this.filter === 'all' || this.groupFor(r) === this.filter)
            },
            regular() {
                return this.visible.filter(r => r.check_status === 'ready')
            },
            allSelected() {
                return this.regular.length > 0 && this.regular.every(r => r.selected)
            },
            chosen() {
                return this.visible.filter(r => r.selected && r.can_release)
            },
            groups() {
                return summarize(this.chosen, r => (r.release_version || '首次发布') + ' → ' + r.audit_version)
            },
            errors() {
                return this.rows.filter(r => this.groupFor(r) === 'error')
            },
            totals() {
                return summarize(this.batch, r => r.state)
            },
            completed() {
                return this.batch.filter(r => !['waiting', 'running', 'cancelled'].includes(r.state)).length
            },
            failed() {
                return this.batch.filter(r => ['failed', 'check_failed'].includes(r.state))
            }
        },
        mounted() {
            this.setDays(7)
            window.addEventListener('beforeunload', this.warnClose)
        },
        beforeDestroy() {
            window.removeEventListener('beforeunload', this.warnClose)
        },
        methods: {
            warnClose(event) {
                if (this.busy && this.step === 2) {
                    event.preventDefault()
                    event.returnValue = ''
                }
            },
            groupFor(r) {
                return this.checkLabels[r.check_status] ? r.check_status : 'error'
            },
            labelFor(r) {
                return r.check_status ? this.checkLabels[this.groupFor(r)] : r.check_message
            },
            checkType(r) {
                if (this.groupFor(r) === 'error') return 'danger'
                if (r.check_status === 'ready') return 'success'
                return r.can_release ? 'warning' : 'info'
            },
            resultType(k) {
                if (['failed', 'check_failed'].includes(k)) return 'danger'
                if (k === 'success') return 'success'
                return ['skipped', 'unknown'].includes(k) ? 'warning' : 'info'
            },
            async post(action, data) {
                let res
                try {
                    // 禁用后台全屏加载层，允许执行期间暂停。
                    res = await $.ajax({
                        url: urls[action],
                        type: 'POST',
                        dataType: 'json',
                        global: false,
                        data,
                        timeout: action === 'release' ? 120000 : 45000
                    })
                } catch (xhr) {
                    if ([401, 403].includes(xhr.status)) return this.denied()
                    throw new Error('请求超时或响应异常')
                }
                if (!res || typeof res.status !== 'boolean') throw new Error('响应异常')
                if ([401, 403].includes(Number(res.code))) return this.denied()
                if (!res.status) {
                    const err = new Error(res.msg || '请求失败')
                    err.rejected = true
                    throw err
                }
                return res.data
            },
            denied() {
                this.error = '登录已失效或权限已变更，请重新登录或联系管理员'
                if (this.step === 2 && this.busy) this.phase = 'stopping'
                const err = new Error(this.error)
                err.rejected = true
                throw err
            },
            setDays(n) {
                this.days = n
                const today = '{$today}'
                const start = new Date(today + 'T00:00:00Z')
                start.setUTCDate(start.getUTCDate() - n + 1)
                this.dates = [start.toISOString().slice(0, 10), today]
                this.loadCandidates()
            },
            changeSource() {
                this.list = null
                this.error = ''
                if (this.source !== 'manual') this.loadCandidates()
            },
            async loadCandidates() {
                if (this.busy) return
                this.loading = true
                this.list = null
                this.error = ''
                try {
                    const data = { source: this.source }
                    if (this.source === 'event') {
                        data.start_date = this.dates[0]
                        data.end_date = this.dates[1]
                    }
                    if (this.source === 'manual') data.appids = this.raw
                    this.list = await this.post('candidates', data)
                } catch (e) {
                    this.error = e.message
                } finally {
                    this.loading = false
                }
            },
            back() {
                this.step = this.retrying ? 2 : 0
                this.error = ''
            },
            startCheck(items, retrying = false) {
                if (this.busy || !items.length) return
                this.step = 1
                this.retrying = retrying
                this.rows = items.map(r => ({
                    authorizer_appid: r.authorizer_appid,
                    name: r.name,
                    selected: false,
                    check_message: '等待检查',
                    can_release: false
                }))
                this.inspectRows(this.rows)
            },
            async inspectRows(items) {
                this.loading = true
                this.error = ''
                this.filter = 'all'
                this.version = ''
                this.checked = this.rows.length - items.length
                const queue = items.slice()
                const worker = async () => {
                    while (queue.length && !this.error) {
                        const row = queue.shift()
                        const index = this.rows.indexOf(row)
                        const base = {
                            authorizer_appid: row.authorizer_appid,
                            name: row.name,
                            selected: false,
                            can_release: false
                        }
                        this.$set(this.rows, index, { ...base, check_message: '检查中' })
                        try {
                            const result = await this.post('check', { authorizer_appid: row.authorizer_appid })
                            if (
                                !result ||
                                result.authorizer_appid !== row.authorizer_appid ||
                                !result.check_status
                            ) {
                                throw new Error('版本响应异常，请重查')
                            }
                            this.$set(this.rows, index, { ...base, ...result })
                        } catch (e) {
                            this.$set(this.rows, index, {
                                ...base,
                                check_status: 'query_failed',
                                check_message: e.message
                            })
                        } finally {
                            this.checked++
                        }
                    }
                }
                await Promise.all([worker(), worker(), worker()])
                this.loading = false
                if (this.error)
                    this.rows.forEach(r => {
                        r.can_release = false
                    })
            },
            selectReady() {
                const selected = !this.allSelected
                this.regular.forEach(r => {
                    r.selected = selected
                })
            },
            clearHidden() {
                const visible = new Set(this.visible)
                this.rows.forEach(r => {
                    if (!visible.has(r)) r.selected = false
                })
                this.$refs.checks.scrollTop = 0
            },
            openVersion(row) {
                this.openNewIframeByUrl(
                    row.name + '_版本管理',
                    urls.version + '?authorizer_appid=' + encodeURIComponent(row.authorizer_appid)
                )
            },
            launch() {
                if (!this.canStartRelease) return
                this.confirming = false
                this.batch = this.chosen.map(r => ({ ...r, state: 'waiting', reason: '', observation: '' }))
                this.step = 2
                this.phase = 'running'
                this.releaseNext()
            },
            async releaseNext() {
                if (this.inFlight) return
                while (this.phase === 'running') {
                    const row = this.batch.find(r => r.state === 'waiting')
                    if (!row) break
                    row.state = 'running'
                    this.$nextTick(() => {
                        const active = this.$refs.results.querySelector('.selected')
                        if (active) active.scrollIntoView({ block: 'nearest' })
                    })
                    try {
                        const result = await this.post('release', {
                            authorizer_appid: row.authorizer_appid,
                            expected_auditid: row.auditid,
                            expected_audit_version: row.audit_version,
                            expected_release_version: row.release_version || ''
                        })
                        if (
                            !result ||
                            result.authorizer_appid !== row.authorizer_appid ||
                            !result.release_status
                        ) {
                            throw new Error('发布响应异常')
                        }
                        row.state = result.release_status
                        row.reason = result.reason
                        if (result.observed_release_version != null) {
                            const prefix = ['failed', 'unknown'].includes(row.state)
                                ? '提交前线上版本'
                                : '查询到的线上版本'
                            row.observation = prefix + ' ' + result.observed_release_version
                        }
                    } catch (e) {
                        row.state = e.rejected ? 'check_failed' : 'unknown'
                        row.reason = e.rejected ? e.message : '未收到发布结果，请复查，勿重复提交'
                    }
                }
                const waiting = this.batch.filter(r => r.state === 'waiting')
                if (this.phase === 'paused' && waiting.length) return
                waiting.forEach(r => {
                    r.state = 'cancelled'
                })
                this.phase = waiting.length ? 'stopped' : 'completed'
            },
            togglePause() {
                if (!this.canStopRelease) return
                this.phase = this.phase === 'paused' ? 'running' : 'paused'
                if (this.phase === 'running') this.releaseNext()
            },
            async stop() {
                if (!this.canStopRelease) return
                const previous = this.phase
                this.phase = 'paused'
                let confirmed = false
                try {
                    await this.$confirm('已发出的请求会继续执行，未执行项需重新检查。', '停止后续发布？')
                    confirmed = true
                } catch (e) {
                    // 取消时恢复弹窗打开前的状态。
                }
                if (!this.canStopRelease) return
                this.phase = confirmed ? 'stopping' : previous
                if (this.phase !== 'paused') this.releaseNext()
            },
            async verify(row) {
                this.refreshing = true
                try {
                    const current = await this.post('check', { authorizer_appid: row.authorizer_appid })
                    if (current.release_version === row.audit_version) {
                        row.observation = '目标版本已上线 · ' + current.release_version
                    } else if (current.release_version) {
                        row.observation = '当前线上版本 ' + current.release_version
                    } else {
                        row.observation = '未确认上线，' + current.check_message
                    }
                } catch (e) {
                    row.observation = e.message
                } finally {
                    this.refreshing = false
                }
            },
            async copyFailed() {
                const text = this.failed.map(r => r.authorizer_appid).join('\n')
                try {
                    await navigator.clipboard.writeText(text)
                    this.$message.success('失败 APPID 已复制')
                } catch (e) {
                    this.copyText = text
                }
            }
        }
    })
})
</script>
