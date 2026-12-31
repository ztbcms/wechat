<script type="text/x-template" id="vp-order">
<div class="stack">
    <template v-if="tab===0">
        <form class="panel fields" @submit.prevent="search()">
            <label>
                用户 OpenID
                <input v-model.trim="user" placeholder="下单用户标识" required />
            </label>
            <label class="wide">
                订单号
                <div class="joint">
                    <select v-model="kind" @change="id=''">
                        <option value="order_id">商户订单号</option>
                        <option value="wx_order_id">微信单号</option>
                    </select>
                    <input required v-model.trim="id" placeholder="支付单号或退款单号" />
                </div>
            </label>
            <button class="primary">
                <symbol-icon name="find"></symbol-icon>
                查询
            </button>
            <button type="button" @click="reset">重置</button>
        </form>
        <section class="panel stack" v-if="o">
            <div class="between">
                <div class="row">
                    <h2>{{o.is_refund?'退款详情':'订单详情'}}</h2>
                    <span class="tag" :class="{amber:[2,3,5].includes(o.status)}">{{status}}</span>
                </div>
                <button class="link" @click="refresh">
                    <symbol-icon name="sub"></symbol-icon>
                    刷新状态
                </button>
            </div>
            <div class="metrics" v-if="!o.is_refund">
                <div>
                    <p>实付金额</p>
                    <b>{{money(o.paid_fee)}}</b>
                </div>
                <div>
                    <p>已退款</p>
                    <b>{{money(refunded)}}</b>
                </div>
                <div>
                    <p>剩余可退</p>
                    <b>{{money(o.left_fee)}}</b>
                </div>
            </div>
            <div v-else class="amount">退款金额 {{money(o.refund_fee)}}</div>
            <div class="steps" v-if="!o.is_refund">
                <div class="step" v-for="(step,i) in steps" :class="step[1]?'done':step[2]?'current':''">
                    <i>{{step[1]?'✓':i+1}}</i>
                    <b>{{step[0]}}</b>
                    <small>{{time(step[1])}}</small>
                </div>
            </div>
            <vp-info :rows="info"></vp-info>
            <div class="line"></div>
            <div class="between">
                <p>{{o.is_refund?'请以微信最终到账状态为准。':o.blocked||'仅在用户已收到商品后确认发货。'}}</p>
                <div class="actions">
                    <button v-if="origin" @click="search(origin)">返回支付单</button>
                    <button v-if="auth.refund && !o.is_refund && !o.blocked" @click="amount='';reason=3;show=true">
                        申请退款
                    </button>
                    <button class="primary" v-if="auth.live && !o.is_refund && [2,3].includes(o.status)" @click="ship">
                        确认发货
                    </button>
                </div>
            </div>
        </section>
        <section v-else class="panel empty">{{hint}}</section>
        <div class="note between" v-if="receipt">
            <span>{{receipt.msg}} · {{receipt.id}}</span>
            <button class="link" @click="checkRefund">查询退款进度</button>
        </div>
        <vp-modal title="申请退款" v-if="show" @close="show=false">
            <vp-info :rows="[['商户订单号',o.order_id],['可退金额',money(o.left_fee)]]"></vp-info>
            <div class="fields">
                <label>
                    退款金额（元）
                    <input v-model.trim="amount" inputmode="decimal" />
                </label>
                <button class="link" @click="amount=(o.left_fee/100).toFixed(2)">全部退款</button>
            </div>
            <label>
                退款原因
                <select v-model="reason">
                    <option v-for="(v,i) in reasons" :value="i">{{v}}</option>
                </select>
            </label>
            <div v-if="o.fee_warning" class="alert">支付已超过 180 天，请核实手续费规则后继续。</div>
            <div class="actions">
                <button @click="show=false">取消</button>
                <button class="primary" @click="refund">下一步</button>
            </div>
        </vp-modal>
    </template>
    <template v-else>
        <form class="panel fields" @submit.prevent="apple">
            <label>
                苹果收据上的订单号
                <input required v-model.trim="ios" />
            </label>
            <button class="primary">查询</button>
        </form>
        <section class="panel stack">
            <p>苹果订单请勿频繁查询。退款请引导用户通过 App Store 申请。</p>
            <p v-if="items && !items.length">没有找到关联交易。</p>
            <section class="subtle stack" v-for="x in items">
                <h3>{{x.paid_currency}} {{x.paid_fee==null?'—':(x.paid_fee/100).toFixed(2)}}</h3>
                <vp-info
                    :rows="[['商户订单号',x.out_trade_no,true],['平台交易号',x.transaction_id,true],['苹果订阅单号',x.web_order_line_item_id,true],['原始交易号',x.original_transaction_id,true],['支付时间',time(x.paid_time)]]"
                ></vp-info>
                <button class="link" @click="openOrder('',x.out_trade_no)">带入商户单号查详情</button>
            </section>
        </section>
    </template>
</div>
</script>
<script>
vpConsole.register('order', {
    data: () => ({
        user: '',
        id: '',
        kind: 'order_id',
        o: null,
        identity: null,
        origin: null,
        receipt: null,
        show: false,
        amount: '',
        reason: 3,
        reasons: ['暂无描述', '产品问题', '售后问题', '用户主动退款', '价格问题', '其他原因'],
        ios: '',
        items: null,
        hint: '输入 OpenID 和订单号，查询支付、发货或退款状态。'
    }),
    computed: {
        status() {
            return (
                [
                    '初始化',
                    '待支付',
                    '已支付，待发货',
                    '发货中',
                    '已发货',
                    '退款处理中',
                    '已关闭',
                    '退款失败',
                    '退款成功',
                    '广告金已回收',
                    '分账已回退'
                ][this.o.status] || '状态待核实'
            )
        },
        refunded() {
            let o = this.o
            return o.paid_fee != null && o.left_fee != null && o.paid_fee >= o.left_fee
                ? o.paid_fee - o.left_fee
                : null
        },
        steps() {
            const o = this.o
            return o.status === 6
                ? [
                      ['创建订单', o.create_time],
                      ['已关闭', null, true]
                  ]
                : [
                      ['创建订单', o.create_time],
                      ['支付成功', o.paid_time, !o.paid_time],
                      [o.provide_time ? '已发货' : '等待发货', o.provide_time, !!o.paid_time],
                      ['结算', o.sett_time, !!o.provide_time]
                  ]
        },
        info() {
            let o = this.o
            return [
                ['商户订单号', o.order_id, true],
                ['微信单号', o.wx_order_id, true],
                ['用户 OpenID', this.identity.openid, true],
                ['订单类型', { 0: '普通虚拟支付', 1: '普通退款', 7: '苹果支付', 8: '苹果退款' }[o.order_type]],
                ['创建时间', this.time(o.create_time)],
                [o.is_refund ? '退款时间' : '支付时间', this.time(o.paid_time)],
                ['结算状态', ['待结算', '结算中', '已结算', '待结算'][o.sett_state]],
                ['订单环境', this.$root.environment],
                ['微信支付交易号', o.wxpay_order_id, true]
            ]
        }
    },
    methods: {
        enter() {
            const q = this.$root.lookup
            if (!q && this.tab === 0 && this.o && this.$root.hasKey) return this.refresh()
            if (q) {
                this.reset()
                this.$root.lookup = null
                this.user = q.openid
                this.id = q.id
                this.kind = q.kind
                if (q.openid && q.id) this.search()
            }
        },
        reset() {
            Object.assign(this, this.$options.data())
        },
        search(q) {
            this.run(() => this.load(q || { openid: this.user, [this.kind]: this.id }))
        },
        async load(q) {
            this.o = null
            this.identity = q
            this.user = q.openid
            this.kind = q.order_id ? 'order_id' : 'wx_order_id'
            this.id = q[this.kind]
            this.hint = '请核对当前环境、下单用户及订单号后重试。'
            const { order } = await this.call('query_order', q)
            this.o = order
            if (!order.is_refund || q.order_id !== this.receipt?.id) this.origin = null
        },
        refresh() {
            this.search(this.identity)
        },
        ship() {
            this.run(async () => {
                await this.ask(
                    '发货',
                    '请核实订单 ' + (this.o.order_id || this.o.wx_order_id) + ' 权益已到账。此操作仅通知微信发货完成，不会补发商品。'
                )
                await this.call('notify_provide_goods', this.o.order_id ? { order_id: this.o.order_id } : { wx_order_id: this.o.wx_order_id })
                this.ok('已提交通知，正在复查')
                await this.load(this.identity)
            })
        },
        refund() {
            this.run(async () => {
                this.$root.validate('refund_order')
                const n = vpConsole.amount(this.amount)
                vpConsole.check(n <= this.o.left_fee, '金额超过可退上限')
                await this.ask(
                    '退款',
                    '订单 ' + this.o.order_id + '，' + this.reasons[this.reason] + '，原路退回 ' + this.money(n)
                )
                const id = vpConsole.serial('RF'),
                    q = this.identity
                this.show = false
                const left = this.o.left_fee
                this.o = null
                this.receipt = { id, msg: '结果待核实，请先查询退款单', q }
                const r = await this.call('refund_order', {
                    ...q,
                    refund_order_id: id,
                    amount: this.amount,
                    refund_reason: this.reason,
                    left_fee: left
                })
                if (r.state === 'changed') {
                    this.receipt = null
                    this.o = r.order
                    throw Error('可退余额已变化，请重新核对')
                }
                this.receipt.msg = r.state === 'processing' ? '退款处理中' : '退款结果待核实，请勿重复提交'
                this.o = null
                this.hint = '请查询退款进度，以微信最终状态为准。'
            })
        },
        checkRefund() {
            this.origin = this.receipt.q
            this.search({ openid: this.origin.openid, order_id: this.receipt.id })
        },
        apple() {
            this.run(async () => {
                this.items = null
                this.items =
                    (await this.call('query_order_id_by_ios_order', { ios_order_id: this.ios })).order_info_list ||
                    []
            })
        }
    }
})
</script>
