<script>
$(function () {
    const emptyConfig = () => ({ offer: '', token: '', user: '', session: '', ip: '' })
    const groups = [
        ['订单管理', 'order', '订单查询', '苹果订单查询'],
        ['道具管理', 'box', '上传道具', '发布道具', '任务进度'],
        ['代币管理', 'coin', '用户余额', '代币退款'],
        ['订阅管理', 'sub', '签约查询'],
        ['资金管理', 'pay', '账户余额', '提现查询'],
        ['账单下载', 'bill', '支付订单', '日结账单', '苹果月结账单', '微信支付账单', '下载进度'],
        ['广告金', 'ad', '发放记录', '充值账户', '充值记录', '回收记录'],
        ['投诉处理', 'chat', '投诉列表'],
        ['账户设置', 'shield', '基础配置', '商户管控']
    ]
    const errors = {
        '-1': '微信服务繁忙，请先核对处理结果',
        40001: '授权已过期，请重新授权',
        40014: '调用凭证无效',
        42001: '调用凭证过期',
        268490001: '请核对用户 OpenID',
        268490002: '微信未接受这些参数，请核对输入',
        268490003: '验签未通过，请核对当前环境、密钥及用户登录态',
        268490004: '微信提示该操作已处理，请勿重复提交',
        268490005: '原交易已经退款',
        268490006: '余额不足',
        268490007: '图片或文字未通过审核',
        268490008: '代币尚未发布',
        268490009: '用户登录态已失效，请更新临时凭证',
        268490011: '文件正在生成，请稍后重新获取',
        268490012: '已有任务执行中，请在任务进度中查询',
        268490014: '退款处理中，请查询退款单'
    }
    new Vue({
        el: '#vp',
        data: {
            groups,
            headings: { 0: '交易与权益', 4: '资金与对账', 7: '服务与设置' },
            page: 0,
            tab: 0,
            ready: false,
            error: '',
            busy: false,
            env: 1,
            generation: 0,
            appid: new URLSearchParams(location.search).get('authorizer_appid'),
            name: '',
            authorized: false,
            permissions: {},
            rules: {},
            configured: [],
            config: emptyConfig(),
            lookup: null
        },
        computed: {
            hasKey() {
                return this.configured.includes(this.env)
            },
            tabs() {
                const p = this.permissions
                const allowed = {
                    0: [p.query, p.live],
                    1: [p.upload, p.publish, p.index],
                    8: [true, p.live]
                }[this.page]
                return this.current.slice(2).map((label, i) => !allowed || allowed[i] ? label : null)
            },
            current() {
                return groups[this.page]
            },
            environment() {
                return this.env ? '沙箱环境' : '正式环境'
            }
        },
        mounted() {
            this.init()
        },
        methods: {
            async init() {
                this.busy = true
                try {
                    const r = await $.ajax({
                        url: location.pathname,
                        data: { data: 1, authorizer_appid: this.appid },
                        dataType: 'json',
                        global: false,
                        timeout: 15000
                    })
                    if (!r.status) throw Error(r.msg)
                    Object.assign(this, r.data)
                    this.page = groups.findIndex((_, i) => this.visible(i))
                    this.tab = this.tabs.findIndex(Boolean)
                    this.ready = true
                } catch (e) {
                    this.error = e.message || '账号加载失败，请检查登录和权限'
                } finally {
                    this.busy = false
                }
            },
            async switchEnv() {
                try {
                    await this.$confirm(
                        '切换会清除临时凭证、查询结果与本次任务进度。请先复制需要复查的单号。',
                        '切换至' + (this.env ? '正式' : '沙箱') + '环境？',
                        { type: 'warning' }
                    )
                } catch {
                    return
                }
                this.config = emptyConfig()
                this.generation++
                this.env = 1 - this.env
                this.lookup = null
                this.navigate(8)
            },
            visible(page) {
                if (page === 8) return true
                if (page === 1) return this.permissions.index
                return this.permissions.live || (page === 0 && this.permissions.query)
            },
            navigate(page, tab = 0) {
                if (!this.visible(page)) return
                this.page = page
                this.tab = this.tabs[tab] ? tab : this.tabs.findIndex(Boolean)
                this.$nextTick(() => {
                    window.scrollTo(0, 0)
                    this.$el.querySelector('nav .sel')?.scrollIntoView({ block: 'nearest', inline: 'nearest' })
                    this.$refs.screen?.enter?.()
                })
            },
            async run(fn) {
                if (this.busy) return
                this.busy = true
                try {
                    await fn()
                } catch (e) {
                    if (e !== 'cancel' && e !== 'close')
                        this.$message.error({
                            message: e.message || '未能完成操作，请核对当前状态',
                            duration: 5500
                        })
                } finally {
                    this.busy = false
                }
            },
            validate(operation, fields = {}) {
                const r = this.rules[operation],
                    c = this.config,
                    direct = operation === 'cancel_subscribe_contract',
                    session = r.sign === 'session'
                const check = vpConsole.check
                check(this.permissions[r.permission], '当前角色没有此项操作权限')
                check(direct || this.authorized, '请先同步小程序虚拟支付授权')
                check(
                    !this.env || !(r.environment === 'live' || (r.environment === 'verify' && r.write)),
                    '请切换至正式环境后操作'
                )
                check(r.sign === 'token' || this.hasKey, '请先在账户设置中配置当前环境的 AppKey')
                check(
                    !session || (c.session && c.user === fields.openid && c.ip),
                    '请先配置该用户的临时登录凭证和 IP'
                )
                check(!direct || c.token, '解约需要在账户设置中提供当前小程序自有令牌')
                return { r, c, session, direct }
            },
            async request(operation, fields) {
                const { r, c, session, direct } = this.validate(operation, fields)
                const check = vpConsole.check
                let result
                try {
                    result = await $.ajax({
                        url: location.pathname,
                        type: 'POST',
                        dataType: 'json',
                        global: false,
                        timeout: 35000,
                        data: {
                            operation,
                            fields,
                            env: this.env,
                            authorizer_appid: this.appid,
                            confirmed: r.write ? operation : '',
                            session_key: session ? c.session : '',
                            session_user: session ? c.user : '',
                            access_token: direct ? c.token : ''
                        }
                    })
                } catch {
                    throw Error(r.write ? '未能确认结果，请先查询状态，勿重复提交' : '查询失败，请检查连接后重试')
                }
                check(result.status, result.msg || '操作未完成')
                const data = result.data
                if (Number(data.errcode) !== 0 && !data.state) {
                    const e = new Error(
                        (errors[data.errcode] || '微信未受理，请核对业务条件及账号权限') +
                            '（' +
                            data.errcode +
                            '）'
                    )
                    e.code = Number(data.errcode)
                    throw e
                }
                return data
            }
        }
    })
})
</script>
