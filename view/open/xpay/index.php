<div id="app" class="xpay" v-cloak>
    <header>
        <div><h2>虚拟支付</h2><span class="account">{{ name }} · {{ appid }}</span></div>
        <el-radio-group v-model="env" size="small" :disabled="busy || uploadVisible || orderBusy" @change="switchEnv">
            <el-radio-button :label="1">沙箱环境</el-radio-button>
            <el-radio-button :label="0">正式环境</el-radio-button>
        </el-radio-group>
    </header>
    <el-alert v-if="error" :title="error" type="error" :closable="false" show-icon></el-alert>
    <el-tabs v-if="loaded" v-model="tab" @tab-click="changeTab">
        <el-tab-pane v-if="permissions.goods" label="道具管理" name="goods">
            <el-alert v-if="notice" type="warning" :title="notice" :closable="false" show-icon></el-alert>
            <template v-if="!detail">
                <div class="toolbar">
                    <div><strong>任务记录</strong><span class="secondary">{{ environment }} · 共 {{ total }} 个批次</span></div>
                    <div>
                        <el-button size="small" icon="el-icon-refresh" :disabled="busy" @click="load()">刷新</el-button>
                        <el-button v-if="permissions.upload" size="small" type="primary" icon="el-icon-plus"
                                   :disabled="!!notice || busy || !!active" @click="openUpload">上传道具</el-button>
                    </div>
                </div>
                <el-table key="history" :data="batches" empty-text="当前环境暂无任务记录" size="medium">
                    <el-table-column label="任务批次" min-width="112">
                        <template slot-scope="s">
                            <el-link type="primary" @click="load(s.row.id)">{{ operation(s.row) }} #{{ s.row.id }}</el-link>
                        </template>
                    </el-table-column>
                    <el-table-column label="创建时间" min-width="165">
                        <template slot-scope="s">{{ time(s.row.create_time) }}</template>
                    </el-table-column>
                    <el-table-column label="处理进度" min-width="142">
                        <template slot-scope="s">
                            <div class="progress"><el-progress :percentage="percent(s.row)" :show-text="false"
                                :color="progressColor(s.row)"></el-progress>
                                {{ finished(s.row) }} / {{ count(s.row) }}</div>
                        </template>
                    </el-table-column>
                    <el-table-column label="处理结果" min-width="220">
                        <template slot-scope="s">
                            <span v-if="s.row.status === 'paused'" class="unknown">已暂停</span>
                            <span class="success">成功 {{ s.row.counts.success || 0 }}</span>
                            <span class="failed">失败 {{ s.row.counts.failed || 0 }}</span>
                            <span class="unknown">待核对 {{ s.row.counts.unknown || 0 }}</span>
                        </template>
                    </el-table-column>
                    <el-table-column label="操作" width="94" align="right">
                        <template slot-scope="s">
                            <el-button type="text" :disabled="busy" @click="load(s.row.id)">
                                {{ canAdvance(s.row) ? '继续处理' : '查看详情' }}
                            </el-button>
                        </template>
                    </el-table-column>
                </el-table>
                <el-pagination v-if="total > 10" :page-size="10" :current-page="page" :total="total"
                               layout="prev, pager, next" @current-change="changePage"></el-pagination>
            </template>
            <template v-else>
                <div class="toolbar">
                    <div>
                        <el-button icon="el-icon-arrow-left" type="text" @click="load()">任务记录</el-button>
                        <strong>{{ operation(detail) }} #{{ detail.id }}</strong>
                        <span class="secondary">{{ environment }} · {{ detail.items.length }} 个道具</span>
                    </div>
                    <div>
                        <el-button v-if="detail.source_batch_id > 0" size="small" @click="load(detail.source_batch_id)">查看来源批次</el-button>
                        <el-button size="small" icon="el-icon-refresh" :disabled="busy" @click="load(detail.id)">刷新</el-button>
                        <el-button v-if="detail.status === 'paused' && permissions[detail.operation]" type="primary"
                                   size="small" :disabled="!!notice || busy || polling" @click="resumeBatch">恢复处理</el-button>
                        <el-button v-if="canSelect" type="primary" size="small" :disabled="!selected.length || busy"
                                   @click="confirmPublish">发布选中道具（{{ selected.length }}）</el-button>
                    </div>
                </div>
                <div v-if="detail.status === 'active'" class="poll-status">
                    <i :class="polling ? 'el-icon-loading' : 'el-icon-info'"></i>
                    {{ pollMessage || (polling ? '正在逐个处理，离开详情后暂停后续提交。' : '任务未结束，可刷新查看最新记录。') }}
                </div>
                <el-alert v-if="detail.status === 'paused'" type="warning" :closable="false" show-icon
                          :title="'批次已暂停。请按下方说明修正配置或授权，再由具备' + operation(detail) + '权限的人员点击「恢复处理」。'"></el-alert>
                <el-table :key="detail.id + (canSelect ? '-select' : '-view')" :data="detail.items" size="medium" @selection-change="selected = $event">
                    <el-table-column v-if="canSelect" type="selection" :selectable="selectable" width="48"></el-table-column>
                    <el-table-column label="道具名称 / ID" min-width="175">
                        <template slot-scope="s">
                            <strong>{{ s.row.name }}</strong><div class="item-id">{{ s.row.goods_id }}</div>
                        </template>
                    </el-table-column>
                    <el-table-column label="价格（元）" width="105" align="right">
                        <template slot-scope="s">{{ money(s.row.price_fen) }}</template>
                    </el-table-column>
                    <el-table-column label="备注" prop="remark" min-width="115" show-overflow-tooltip></el-table-column>
                    <el-table-column label="图片" width="80">
                        <template slot-scope="s"><a :href="s.row.item_url" target="_blank" rel="noopener noreferrer">查看</a></template>
                    </el-table-column>
                    <el-table-column :label="operation(detail) + '状态'" min-width="110">
                        <template slot-scope="s"><span :class="s.row.status">{{ labels[s.row.status] }}</span></template>
                    </el-table-column>
                    <el-table-column v-if="detail.operation === 'upload'" label="发布状态" min-width="120">
                        <template slot-scope="s">
                            <el-button v-if="s.row.publish" type="text" @click="load(s.row.publish.batch_id)">
                                {{ labels[s.row.publish.status] }} #{{ s.row.publish.batch_id }}
                            </el-button>
                            <span v-else>{{ s.row.status === 'success' ? '待发布' : '—' }}</span>
                        </template>
                    </el-table-column>
                    <el-table-column label="处理说明" min-width="170">
                        <template slot-scope="s">{{ s.row.errmsg || (s.row.publish && s.row.publish.errmsg) || '—' }}</template>
                    </el-table-column>
                </el-table>
            </template>
        </el-tab-pane>
        <el-tab-pane v-if="permissions.query" label="订单查询" name="orders">
            <virtual-order :key="env" :notice="notice" :account="name + ' · ' + appid + ' · ' + environment"
                           :can-refund="permissions.refund" :request="request" :money="money" :time="time"
                           @busy="orderBusy = $event"></virtual-order>
        </el-tab-pane>
        <el-tab-pane v-if="permissions.configure" label="基础配置" name="config">
            <div class="config">
                <h3>{{ environment }} AppKey</h3>
                <p>从微信公众平台「虚拟支付 → 基本配置」获取当前环境的 AppKey。保存后仅显示配置状态。</p>
                <el-input type="password" autocomplete="new-password" v-model.trim="keyInput"
                          :placeholder="configured.includes(env) ? '已配置，输入新密钥可替换' : '请输入当前环境的 AppKey'"></el-input>
                <el-button type="primary" :loading="busy" :disabled="!keyInput" @click="saveKey">
                    {{ configured.includes(env) ? '替换密钥' : '保存密钥' }}
                </el-button>
            </div>
        </el-tab-pane>
    </el-tabs>
    <el-dialog :title="environment + ' · 上传道具'" width="92%" top="8vh" :visible.sync="uploadVisible"
               :close-on-click-modal="false" :show-close="!busy" :close-on-press-escape="!busy">
        <div class="instructions">
            <input ref="excelFile" type="file" accept=".xlsx" hidden @change="importExcel">
            <el-button size="small" type="primary" plain icon="el-icon-upload2" :disabled="busy" :loading="excelAction === 'import'"
                       @click="$refs.excelFile.click()">从 Excel 导入</el-button>
            <el-button size="small" type="text" icon="el-icon-download" :disabled="busy" :loading="excelAction === 'download'"
                       @click="handleExcel()">下载导入模板</el-button>
            <span class="secondary">本地读取 .xlsx 首个工作表，追加到下方列表。空备注默认使用道具名称。</span>
        </div>
        <el-alert v-if="excelError" :title="excelError" type="error" show-icon @close="excelError = ''"></el-alert>
        <el-table size="small" :data="rows" max-height="420">
            <el-table-column type="index" width="46"></el-table-column>
            <el-table-column v-for="field in fields" :key="field.key" :label="field.label" :min-width="field.width">
                <template slot-scope="s">
                    <el-input size="small" v-model="s.row[field.key]" :placeholder="field.hint" :maxlength="field.limit"></el-input>
                </template>
            </el-table-column>
            <el-table-column width="56" fixed="right">
                <template slot-scope="s">
                    <el-button icon="el-icon-delete" type="text" title="删除该行" :disabled="rows.length === 1"
                               @click="rows.splice(s.$index, 1)"></el-button>
                </template>
            </el-table-column>
        </el-table>
        <el-button type="text" icon="el-icon-plus" @click="addRow">添加一行</el-button>
        <span class="secondary">每行全部必填。核对后点击「提交上传」，上传完成后再勾选发布。</span>
        <span slot="footer">
            <el-button :disabled="busy" @click="uploadVisible = false">取消</el-button>
            <el-button type="primary" :loading="busy && !excelAction" :disabled="busy" @click="submitUpload">提交上传（{{ rows.length }}）</el-button>
        </span>
    </el-dialog>
</div>
<style>
    .xpay {margin: 16px; padding: 22px 26px 28px; background: white; border: 1px solid #e4e8ed; border-radius: 6px; color: #253449; font-size: 14px}
    .xpay header,.xpay .toolbar,.xpay .progress {display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px}
    .xpay header {margin-bottom: 18px}
    .xpay h2 {margin: 0 0 7px; font-size: 21px}
    .xpay .account,.xpay .secondary,.xpay .item-id {font-size:13px; color:#68788c}
    .xpay .item-id {font-family:monospace}
    .xpay .toolbar {margin: 10px 0 16px}
    .xpay .toolbar strong {font-size:16px}
    .xpay .toolbar .el-icon-arrow-left,.xpay .toolbar .el-button--text {margin-right:8px}
    .xpay .secondary {margin-left:12px}
    .xpay .progress .el-progress {flex:1}
    .xpay .el-table th {background:#f5f7fa; color:#536477}
    .xpay .success {color:#087f60}
    .xpay .failed {color:#c83939}
    .xpay .unknown {color:#a6600b}
    .xpay .cell span + span {margin-left:12px}
    .xpay .poll-status {margin-bottom:14px; padding:10px 14px; background:#ecf5ff; color:#2467a8}
    .xpay .el-alert,.xpay .instructions {margin:0 0 14px}
    .xpay .el-pagination {margin-top:18px; text-align:right}
    .xpay .config {max-width:550px; line-height:1.8}
    .xpay .config .el-button {margin-top:18px}
    .xpay .el-dialog__body {padding:10px 20px}
    .xpay a {color:#216ac4; text-decoration:none}
    @media (max-width: 740px) {.xpay {margin:4px; padding:14px}}
</style>
{include file="open/xpay/excel" /}
{include file="open/xpay/order" /}
<script>
    $(function () {
        new Vue({
            el: '#app',
            data: {
                appid: '', name: '', env: 1, tab: '{$xpayEntry}' === 'query' ? 'orders' : 'goods', orderBusy: false, authorized: false, configured: [], keyInput: '',
                permissions: {}, loaded: false, busy: false, error: '', page: 1, total: 0, batches: [],
                detail: null, selected: [], uploadVisible: false, rows: [], excelError: '', excelAction: '',
                polling: false, timer: null, pollMessage: '', generation: 0,
                labels: {pending: '待提交', running: '处理中', success: '成功', failed: '失败', unknown: '待核对'},
                fields: [
                    {key: 'goods_id', label: '道具 ID', width: 155, hint: '字母、数字、_、-', limit: 20},
                    {key: 'name', label: '名称', width: 130, hint: '最多 20 字', limit: 20},
                    {key: 'price', label: '价格（元）', width: 108, hint: '0.01', limit: 19},
                    {key: 'remark', label: '备注', width: 145, hint: '道具用途', limit: 1024},
                    {key: 'item_url', label: '图片 URL', width: 205, hint: 'https://…/image.png'}
                ]
            },
            computed: {
                environment() { return this.env === 1 ? '沙箱环境' : '正式环境' },
                notice() {
                    if (!this.authorized) return '缺少虚拟支付权限集 157，请同步账号详情或重新授权。'
                    if (!this.configured.includes(this.env)) return this.environment + '尚未配置 AppKey，请联系有基础配置权限的管理员。'
                    return ''
                },
                active() { return this.batches.find(row => ['active', 'paused'].includes(row.status)) },
                canSelect() {
                    return this.permissions.publish && !this.notice && this.detail && this.detail.operation === 'upload'
                        && this.detail.status === 'done' && !this.active
                }
            },
            mounted() {
                this.appid = this.getUrlQuery('authorizer_appid')
                this.load()
            },
            beforeDestroy() { this.stopPolling() },
            methods: {
                operation(batch) { return batch.operation === 'upload' ? '上传' : '发布' },
                time(ts) { return new Date(Number(ts) * 1000).toLocaleString('zh-CN', {hour12: false}) },
                money(fen) {
                    const value = String(fen).padStart(3, '0')
                    return value.slice(0, -2) + '.' + value.slice(-2)
                },
                count(row) { return Object.values(row.counts).reduce((n, v) => n + v, 0) },
                finished(row) { return this.count(row) - (row.counts.pending || 0) - (row.counts.running || 0) },
                progressColor(row) {
                    if (row.status === 'active') return '#409eff'
                    if (row.status === 'paused' || row.counts.unknown || row.counts.failed) return '#d88b25'
                    return '#18a578'
                },
                percent(row) { return Math.round(this.finished(row) * 100 / (this.count(row) || 1)) },
                selectable(item) { return item.selectable === true },
                canAdvance(batch) {
                    return batch.status === 'active' && !this.notice && this.permissions[batch.operation]
                },
                async request(action, data, read = false) {
                    const res = await $.ajax({
                        url: '/wechat/open.xpay/' + action, type: read ? 'GET' : 'POST',
                        data: Object.assign({authorizer_appid: this.appid, env: this.env}, data),
                        dataType: 'json', global: false, timeout: action === 'refund' ? 35000 : 20000
                    })
                    if (!res.status) throw new Error(res.msg || '操作失败')
                    return res.data
                },
                switchEnv() {
                    this.keyInput = ''
                    this.page = 1
                    this.detail = null
                    this.batches = []
                    this.load()
                },
                changeTab() {
                    this.keyInput = ''
                    if (this.tab === 'goods') this.load(this.detail && this.detail.id)
                    else this.stopPolling()
                },
                changePage(page) {
                    this.page = page
                    this.load()
                },
                stopPolling() {
                    clearTimeout(this.timer)
                    this.generation++
                    this.polling = false
                    this.pollMessage = ''
                },
                async load(id) {
                    this.stopPolling()
                    const generation = this.generation
                    this.error = ''
                    this.selected = []
                    this.busy = true
                    try {
                        const data = await this.request('{$xpayEntry}', {data: 1, page: this.page, batch_id: id || 0}, true)
                        if (generation !== this.generation) return
                        Object.assign(this, data)
                        this.loaded = true
                        if (this.detail && this.canAdvance(this.detail) && this.tab === 'goods') {
                            this.polling = true
                            this.pollBatch(generation)
                        }
                    } catch (e) {
                        this.error = e.message || '无法读取任务，请刷新重试'
                    } finally {
                        this.busy = false
                    }
                },
                resumeBatch() {
                    if (this.polling || this.busy || this.notice || !this.permissions[this.detail.operation]) return
                    this.error = ''
                    this.polling = true
                    this.pollBatch(this.generation, 'resume')
                },
                async pollBatch(generation, mode = 'advance') {
                    if (generation !== this.generation || !this.polling) return
                    try {
                        const data = await this.request(this.detail.operation, {mode, batch_id: this.detail.id})
                        if (generation !== this.generation) return
                        this.detail = data.detail
                        this.pollMessage = data.message
                        if (this.detail.status === 'paused') {
                            this.stopPolling()
                            return
                        }
                        if (this.detail.status === 'done') {
                            this.load(this.detail.id)
                            return
                        }
                        this.timer = setTimeout(() => this.pollBatch(generation), data.message ? 6000 : 2000)
                    } catch (e) {
                        if (generation !== this.generation) return
                        this.stopPolling()
                        this.error = (e.message || '网络请求中断') + '。请刷新核对任务状态。'
                    }
                },
                async saveKey() {
                    if (this.busy || !this.keyInput) return
                    this.busy = true
                    try {
                        await this.request('configure', {virtual_pay_key: this.keyInput})
                        this.keyInput = ''
                        this.$message.success(this.environment + '密钥已保存')
                        await this.load(this.detail && this.detail.id)
                    } catch (e) {
                        this.$message.error(e.message || '保存失败，请重新检查配置状态')
                    } finally {
                        this.busy = false
                    }
                },
                openUpload() {
                    this.excelError = ''
                    this.rows = []
                    this.addRow()
                    this.uploadVisible = true
                },
                addRow() {
                    this.rows.push({goods_id: '', name: '', price: '', remark: '', item_url: ''})
                },
                importExcel(event) {
                    const file = event.target.files[0]
                    event.target.value = ''
                    if (file) this.handleExcel(file)
                },
                async handleExcel(file) {
                    if (this.busy) return
                    this.excelError = ''
                    this.excelAction = file ? 'import' : 'download'
                    this.busy = true
                    try {
                        if (file && !/\.xlsx$/i.test(file.name)) throw new Error('请选择 .xlsx 文件')
                        const XLSX = await goodsExcel.load()
                        if (!file) return goodsExcel.download(XLSX)
                        const result = goodsExcel.parse(XLSX, await file.arrayBuffer(), this.rows)
                        this.rows = result.rows
                        this.$message.success('已导入 ' + result.count + ' 个道具，请核对后提交上传')
                    } catch (e) {
                        this.excelError = e.message || 'Excel 处理失败，请重试'
                    } finally {
                        this.excelAction = ''
                        this.busy = false
                    }
                },
                submitUpload() {
                    this.createBatch('upload', this.rows, 0)
                },
                async confirmPublish() {
                    const names = this.selected.map(item => item.name + '（' + item.goods_id + '）').join('、')
                    try {
                        await this.$confirm(this.name + ' · ' + this.environment + '，确认发布以下道具？' + names,
                            '确认发布 ' + this.selected.length + ' 个道具', {type: 'warning', confirmButtonText: '确认发布'})
                    } catch (e) { return }
                    this.createBatch('publish', this.selected.map(item => Number(item.id)), this.detail.id)
                },
                async createBatch(action, items, source) {
                    if (this.busy) return
                    this.busy = true
                    try {
                        const result = await this.request(action, {
                            mode: 'create', items: JSON.stringify(items), source_batch_id: source
                        })
                        this.uploadVisible = false
                        this.rows = []
                        this.page = 1
                        await this.load(result.batch_id)
                    } catch (e) {
                        this.$message.error(e.message || '请求未完成，请先刷新任务记录确认提交结果')
                    } finally {
                        this.busy = false
                    }
                }
            }
        })
    })
</script>
