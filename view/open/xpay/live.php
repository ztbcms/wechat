<div id="app" class="vp-live" v-cloak>
    <header>
        <div><h2>虚拟支付设置</h2><span>{{ name }} · {{ appid }}</span></div>
        <el-radio-group v-model="env" :disabled="busy" @change="reset(true)" size="small">
            <el-radio-button :label="1">沙箱环境</el-radio-button>
            <el-radio-button :label="0">正式环境</el-radio-button>
        </el-radio-group>
    </header>
    <el-alert v-if="error" :title="error" type="error" :closable="false" show-icon></el-alert>
    <div v-if="api" class="workspace">
        <aside>
            <el-input size="small" v-model.trim="search" placeholder="搜索名称或接口" prefix-icon="el-icon-search" clearable></el-input>
            <el-menu :default-active="operation" :default-openeds="opened" @select="select" :key="search">
                <el-submenu v-for="(items, group) in groups" :key="group" :index="group">
                    <template slot="title">{{ group }} <small>{{ items.length }}</small></template>
                    <el-menu-item v-for="id in items" :index="id" :key="id" :disabled="busy">
                        {{ apis[id].title }}
                    </el-menu-item>
                </el-submenu>
            </el-menu>
            <p v-if="!opened.length">未找到匹配接口</p>
        </aside>
        <main>
            <section>
                <div class="line">
                    <h3>{{ api.title }}</h3>
                    <a :href="'https://developers.weixin.qq.com/miniprogram/dev/server/API/VirtualPayment/api_' + operation + '.html'"
                       target="_blank" rel="noopener noreferrer">微信接口文档 ↗</a>
                </div>
                <p class="endpoint">POST /xpay/{{ operation }}</p>
                <el-alert v-if="blocked || warning" :type="blocked ? 'error' : 'warning'" show-icon
                          :title="blocked || warning" :closable="false"></el-alert>
                <el-form label-position="top" size="small" :disabled="busy || !!blocked" autocomplete="off" @submit.native.prevent>
                    <div class="line">
                        <strong>调用凭证</strong>
                        <el-button type="text" @click="reset(true)">清空本页输入</el-button>
                    </div>
                    <p>{{ direct ? '解约不支持第三方代调用，请使用当前小程序的自有令牌。' : '使用当前小程序的第三方授权。' }} 凭证仅在本页临时使用，切换环境即清空。</p>
                    <el-form-item v-if="api.sign !== 'token'" label="虚拟支付 AppKey" required>
                        <el-input v-model.trim="keyInput" type="password" autocomplete="new-password" :placeholder="environment + ' AppKey'"></el-input>
                    </el-form-item>
                    <el-form-item v-if="direct" label="小程序 access_token" required>
                        <el-input v-model.trim="token" type="password" autocomplete="new-password"></el-input>
                    </el-form-item>
                    <el-form-item v-if="api.sign === 'session'" label="用户 session_key" required>
                        <el-input v-model.trim="session" type="password" autocomplete="new-password" placeholder="须对应本次请求的 OpenID"></el-input>
                    </el-form-item>
                    <strong>请求参数</strong>
                    <p v-if="!Object.keys(api.fields).length">无需填写其他参数。</p>
                    <p v-if="'wx_order_id' in api.fields">商户单号与微信单号二选一。</p>
                    <p v-if="operation === 'upload_vp_file'">图片直链和 Base64 二选一。</p>
                    <p v-if="operation === 'refund_order'">提交前会重新查单。受理后请使用退款单号查询到账状态。</p>
                    <div class="fields">
                        <el-form-item v-for="(field, id) in api.fields" :key="operation + id" :label="field[0]" :required="field[2]">
                            <el-select v-if="field[1] === 'boolean'" v-model="fields[id]" clearable :placeholder="id">
                                <el-option label="是" value="true"></el-option>
                                <el-option label="否" value="false"></el-option>
                            </el-select>
                            <el-input v-else v-model="fields[id]" :placeholder="id" autocomplete="off"
                                      :type="['base64_img','payitem','response_images','response_content'].includes(id) ? 'textarea' : 'text'"></el-input>
                        </el-form-item>
                    </div>
                    <el-button :type="api.write ? 'warning' : 'primary'" :loading="busy" @click="run">
                        {{ api.write ? '确认并提交' : '实时请求' }}
                    </el-button>
                    <el-button @click="reset(false)">重置参数</el-button>
                </el-form>
            </section>
            <section aria-live="polite">
                <div class="line">
                    <h3>微信响应</h3>
                    <el-button v-if="nextAction" type="text" :disabled="busy" @click="follow">{{ apis[nextAction].title }} →</el-button>
                </div>
                <p v-if="!result">{{ busy ? '请求中…' : '手动请求后在此显示结果，不保存历史记录。' }}</p>
                <template v-else>
                    <el-alert :type="resultType" :title="statusText" :closable="false" show-icon></el-alert>
                    <pre>{{ JSON.stringify(result, null, 2) }}</pre>
                </template>
            </section>
        </main>
    </div>
</div>
<style>
.vp-live {margin:16px; color:#243349; font-size:14px}
.vp-live header,.vp-live .line {display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap}
.vp-live header,.vp-live section,.vp-live aside {background:white; border:1px solid #e3e8ee; border-radius:6px; padding:20px}
.vp-live header,.vp-live section,.vp-live .el-alert {margin-bottom:14px}
.vp-live h2,.vp-live h3 {margin:0; font-size:18px}
.vp-live h2 {margin-bottom:6px; font-size:21px}
.vp-live p,.vp-live header span,.vp-live small {color:#68788c; font-size:13px; line-height:1.6}
.vp-live .workspace {display:grid; grid-template-columns:244px minmax(0,1fr); gap:14px; align-items:start}
.vp-live aside {padding:12px; max-height:calc(100vh - 155px); overflow:auto; position:sticky; top:10px}
.vp-live .el-menu {border:0}
.vp-live .el-menu-item,.vp-live .el-submenu__title {height:40px; line-height:40px}
.vp-live .el-menu-item {font-size:13px; padding-left:22px!important}
.vp-live .is-active.el-menu-item {background:#ecf5ff}
.vp-live .el-submenu__title {font-weight:600}
.vp-live .fields {display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr)); gap:0 16px; margin:10px 0}
.vp-live .el-form-item__label {line-height:20px; padding-bottom:6px}
.vp-live .el-select {width:100%}
.vp-live .endpoint,.vp-live pre {background:#f4f7fb; padding:12px; white-space:pre-wrap; overflow-wrap:anywhere; font-family:monospace}
.vp-live pre {max-height:440px; overflow:auto}
.vp-live a {color:#216ac4}
@media(max-width:760px){.vp-live .workspace {grid-template-columns:100%} .vp-live aside {position:static; max-height:200px}}
</style>
<script>
$(function () {
    new Vue({
        el: '#app',
        data: {
            appid: new URLSearchParams(location.search).get('authorizer_appid'), name: '', env: 1,
            apis: {}, permissions: {}, authorized: false, operation: 'query_order', search: '',
            keyInput: '', session: '', token: '', fields: {}, busy: false, error: '', result: null
        },
        computed: {
            api() { return this.apis[this.operation] },
            direct() { return this.operation === 'cancel_subscribe_contract' },
            environment() { return this.env ? '沙箱环境' : '正式环境' },
            groups() {
                const groups = {}
                Object.entries(this.apis).forEach(([id, api]) => {
                    if (!(api.group + api.title + id).toLowerCase().includes(this.search.toLowerCase())) return
                    if (!groups[api.group]) groups[api.group] = []
                    groups[api.group].push(id)
                })
                return groups
            },
            opened() { return Object.keys(this.groups) },
            blocked() {
                if (!this.permissions[this.api.permission]) return '当前角色缺少此操作的独立权限'
                if (!this.direct && !this.authorized) return '请同步小程序授权信息并检查权限集 157'
                if (this.env && (this.api.environment === 'live' || (this.api.environment === 'verify' && this.api.write))) {
                    return '本操作涉及正式数据，请切换至正式环境'
                }
                return ''
            },
            warning() {
                if (this.api.environment === 'verify') return '环境仅用于签名校验，返回正式数据。'
                return this.api.write && !this.env ? '操作将提交到微信正式环境，请核对账号和参数。' : ''
            },
            resultType() {
                if (this.result.state) return 'warning'
                return Number(this.result.errcode) === 0 ? 'success' : 'error'
            },
            statusText() {
                return {changed:'可退余额已变化，请重新查单', unknown:'退款结果未知，请先查单，勿重复提交', processing:'退款已受理，请查询退款单'}[this.result.state]
                    || (this.resultType === 'success' ? '微信已受理请求' : '微信返回错误，请核对下方错误码')
            },
            nextAction() {
                if (!this.result || this.resultType === 'error') return ''
                return {start_upload_goods:'query_upload_goods', start_publish_goods:'query_publish_goods',
                    start_download_order:'query_download_order', start_download_bill_order:'query_download_order',
                    create_withdraw_order:'query_withdraw_order', refund_order:'query_order',
                    query_order:this.result.order && this.permissions.refund ? 'refund_order' : ''}[this.operation]
            }
        },
        async mounted() {
            try {
                const res = await $.getJSON(location.pathname, {data:1, authorizer_appid:this.appid})
                if (!res.status) throw new Error(res.msg)
                Object.assign(this, res.data)
                if (!this.permissions.query) this.operation = 'query_user_balance'
            } catch (e) { this.error = e.message || '加载失败，请检查账号与权限' }
        },
        methods: {
            reset(clearKey) {
                this.fields = {}
                this.result = null
                this.error = this.token = this.session = ''
                if (clearKey) this.keyInput = ''
            },
            select(id) {
                if (this.busy || id === this.operation) return
                this.operation = id
                this.reset(false)
            },
            follow() {
                const next = this.nextAction
                const fields = this.fields
                const result = this.result
                this.select(next)
                this.search = ''
                if (next === 'refund_order') this.fields = Object.assign({}, fields, {left_fee:String(result.order.left_fee)})
                if (next === 'query_order') this.fields = {openid:fields.openid, order_id:result.refund_order_id || fields.order_id || '', wx_order_id:result.refund_order_id ? '' : fields.wx_order_id || ''}
                if (next === 'query_download_order') this.fields = {task_id:result.task_id || ''}
                if (next === 'query_withdraw_order') this.fields = {withdraw_no:fields.withdraw_no}
            },
            async run() {
                if (this.busy || this.blocked) return
                if (this.api.sign !== 'token' && !this.keyInput) return this.$message.warning('请输入 AppKey')
                if (this.api.sign === 'session' && !this.session) return this.$message.warning('请输入 session_key')
                if (this.direct && !this.token) return this.$message.warning('请输入小程序 access_token')
                for (const [id, field] of Object.entries(this.api.fields)) {
                    if (field[2] && !(this.fields[id] || '').trim()) return this.$message.warning('请填写' + field[0])
                }
                this.busy = true
                try {
                    if (this.api.write) {
                        const summary = Object.entries(this.fields).filter(([id]) => id !== 'base64_img')
                            .map(([id, value]) => this.api.fields[id][0] + ' ' + value).join('，')
                        await this.$confirm(this.name + ' · ' + this.appid + ' · ' + this.environment + '。' + summary,
                            this.api.title, {type:'warning', confirmButtonText:'确认提交', cancelButtonText:'取消'})
                    }
                    this.result = null
                    this.error = ''
                    const res = await $.ajax({
                        url:location.pathname, type:'POST', dataType:'json', global:false, timeout:35000,
                        data:{authorizer_appid:this.appid, operation:this.operation, env:this.env, fields:this.fields,
                            virtual_pay_key:this.api.sign === 'token' ? '' : this.keyInput, session_key:this.session,
                            access_token:this.token, confirmed:this.api.write ? this.operation : ''}})
                    if (!res.status) throw new Error(res.msg)
                    this.result = res.data
                } catch (e) {
                    if (e !== 'cancel' && e !== 'close') this.error = e.message || '响应未知，请先查询状态，勿重复提交'
                } finally { this.busy = false }
            }
        }
    })
})
</script>
