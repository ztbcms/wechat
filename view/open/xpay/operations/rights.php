<script type="text/x-template" id="vp-coin">
<div class="stack">
    <template v-if="tab===0">
        <form class="panel fields" @submit.prevent="query">
            <label>
                用户 OpenID
                <input v-model.trim="user" required />
            </label>
            <button class="primary">查询余额</button>
            <button type="button" @click="action='赠送';qty=''">赠送代币</button>
        </form>
        <section class="panel stack" v-if="balance && owner===user">
            <div class="between">
                <h2>代币账户</h2>
                <span class="tag">{{balance.first_save_flag?'满足首充活动条件':'不满足首充活动条件'}}</span>
            </div>
            <div class="metrics">
                <div>
                    <p>当前余额</p>
                    <b>{{balance.balance}}</b>
                </div>
                <div>
                    <p>有价代币</p>
                    <b>{{balance.balance-balance.present_balance}}</b>
                </div>
                <div>
                    <p>赠送余额</p>
                    <b>{{balance.present_balance}}</b>
                </div>
            </div>
            <vp-info
                :rows="[['累计充值',balance.sum_save],['累计获赠',balance.sum_present],['累计增加',balance.sum_balance],['累计消耗',balance.sum_cost],['用户标识',owner,true]]"
            ></vp-info>
            <div class="actions"><button @click="action='扣减';qty=''">扣减代币</button></div>
        </section>
    </template>
    <section v-else class="panel stack">
        <h2>代币退款</h2>
        <div class="fields">
            <label>
                用户 OpenID
                <input v-model.trim="user" />
            </label>
            <label>
                原代币支付单号
                <input v-model.trim="original" />
            </label>
        </div>
        <p>仅退回代币扣减交易，历史单的可退数量由微信核验。</p>
        <div class="fields">
            <label>
                退还代币数量（枚）
                <input v-model.trim="back" inputmode="numeric" />
            </label>
            <button class="primary" @click="execute('退回')">申请退回</button>
        </div>
    </section>
    <section v-if="receipt" class="panel stack">
        <div class="between">
            <h2>{{receipt.action}}凭证</h2>
            <span class="tag">{{receipt.status}}</span>
        </div>
        <vp-info
            :rows="[['用户',receipt.user,true],['交易单号',receipt.id,true],['代币数量',receipt.n],['交易后余额',receipt.balance]]"
        ></vp-info>
        <button class="link" v-if="receipt.action==='扣减'&&receipt.status==='成功'" @click="toRefund">
            办理退款
        </button>
    </section>
    <vp-modal v-if="action" :title="action+'代币'" @close="action=''">
        <label>
            用户 OpenID
            <input :disabled="action==='扣减'" v-model.trim="user" />
        </label>
        <label>
            {{action}}数量（枚）
            <input v-model.trim="qty" inputmode="numeric" />
        </label>
        <template v-if="action==='扣减'">
            <p>当前可用 {{balance.balance}} 枚</p>
            <label>
                消费道具 ID
                <input v-model.trim="product" />
            </label>
            <label>
                消费备注
                <input v-model.trim="remark" />
            </label>
        </template>
        <div class="actions"><button class="primary" @click="execute(action)">下一步</button></div>
    </vp-modal>
</div>
</script>
<script>
vpConsole.register('coin', {
    data: () => ({
        user: '',
        balance: null,
        owner: '',
        action: '',
        qty: '',
        product: '',
        remark: '',
        back: '',
        original: '',
        receipt: null
    }),
    methods: {
        query() {
            this.run(async () => {
                this.balance = null
                this.owner = this.user
                this.balance = await this.call('query_user_balance', { openid: this.owner, user_ip: this.cfg.ip })
            })
        },
        toRefund() {
            this.user = this.receipt.user
            this.original = this.receipt.id
            this.back = this.receipt.n
            this.$root.navigate(2, 1)
        },
        execute(action) {
            this.run(async () => {
                const { check, serial } = vpConsole
                const n = action === '退回' ? this.back : this.qty
                check(this.user && /^[1-9]\d*$/.test(n) && Number.isSafeInteger(+n), '请填写用户及正整数代币数量')
                const debit = action === '扣减',
                    gift = action === '赠送'
                if (debit) {
                    check(+n <= this.balance.balance, '代币余额不足')
                    check(this.product, '请填写消费道具 ID')
                }
                if (action === '退回') check(this.original, '请填写原支付单号')
                const operation = gift ? 'present_currency' : debit ? 'currency_pay' : 'cancel_currency_pay'
                this.$root.validate(operation, { openid: this.user })
                await this.ask(
                    action,
                    '用户 ' +
                        this.user +
                        '，' +
                        action +
                        ' ' +
                        n +
                        ' 枚代币' +
                        (debit ? '，道具 ' + this.product : gift ? '' : '，原单 ' + this.original)
                )
                const id = serial('DB'),
                    fields = { openid: this.user, order_id: id, amount: n }
                if (!gift) fields.user_ip = this.cfg.ip
                if (debit)
                    Object.assign(fields, {
                        remark: this.remark,
                        payitem: JSON.stringify([{ productid: this.product, unit_price: +n, quantity: 1 }])
                    })
                else if (!gift) fields.pay_order_id = this.original
                this.receipt = { action, n, user: this.user, id, status: '待核实', balance: null }
                this.action = ''
                this.balance = null
                const r = await this.call(operation, fields)
                this.receipt.status = '成功'
                this.receipt.balance = r.balance
                this.back = ''
                if (this.cfg.user === this.user && this.cfg.session && this.cfg.ip) await this.queryAfter()
            })
        },
        async queryAfter() {
            this.owner = this.user
            try {
                this.balance = await this.call('query_user_balance', { openid: this.owner, user_ip: this.cfg.ip })
            } catch {
                this.$message.warning('交易成功，请重新查询余额')
            }
        }
    }
})
</script>
<script type="text/x-template" id="vp-sub">
<div class="stack">
    <form class="panel fields" @submit.prevent="lookup">
        <label>
            用户 OpenID
            <input required v-model.trim="user" />
        </label>
        <label>
            商户协议号
            <input required v-model.trim="code" />
        </label>
        <label>
            订阅道具 ID
            <input required v-model.trim="product" />
        </label>
        <button class="primary">查询签约</button>
    </form>
    <section v-if="contract" class="panel stack">
        <div class="between">
            <h2>订阅协议</h2>
            <span class="tag">{{labels[status]||'待核实'}}</span>
        </div>
        <vp-info
            :rows="[['用户',contract.openid,true],['协议号',contract.out_contract_code,true],['订阅道具',contract.product_id,true]]"
        ></vp-info>
        <div v-if="status==='TERMINATED'" class="note">本协议已终止，如需续订请使用新的协议号重新签约。</div>
        <template v-if="status==='SIGNED'">
            <div class="note">
                {{notice?'本页已发送 '+money(notice)+' 扣款预通知。':'扣款前请先发送预通知。'}}
                确认满足约定扣款时间后再发起扣款。
            </div>
            <div class="fields">
                <label>
                    本期金额（元）
                    <input v-model.trim="price" inputmode="decimal" />
                </label>
                <button @click="charge(false)">发送扣款预通知</button>
                <button class="primary" @click="charge(true)">发起订阅扣款</button>
            </div>
            <label>
                业务关联标识
                <input v-model.trim="attach" placeholder="用于发货通知，默认使用商户协议号" />
            </label>
            <div class="between">
                <button class="link warn" @click="show=true">解除合约</button>
                <button class="link" @click="lookup">刷新签约状态</button>
            </div>
        </template>
    </section>
    <div class="note between" v-if="payment">
        <span>{{payment.status}} · {{payment.id}}</span>
        <button class="link" @click="openOrder(payment.user,payment.id)">查询订单</button>
    </div>
    <vp-modal v-if="show" title="解除合约" @close="show=false">
        <label>
            解约原因
            <textarea v-model.trim="reason"></textarea>
        </label>
        <p>解约后当前协议不能恢复。</p>
        <div class="actions"><button class="danger" @click="terminate">确认解约</button></div>
    </vp-modal>
</div>
</script>
<script>
vpConsole.register('sub', {
    data: () => ({
        user: '',
        code: '',
        product: '',
        attach: '',
        price: '',
        contract: null,
        status: '',
        notice: 0,
        show: false,
        reason: '',
        payment: null,
        labels: { SIGNED: '签约中', TERMINATED: '已解约', UNBINDUSER: '未签约' }
    }),
    methods: {
        lookup() {
            this.run(async () => {
                const q = { openid: this.user, product_id: this.product, out_contract_code: this.code }
                if (!this.contract || Object.keys(q).some((k) => q[k] !== this.contract[k])) {
                    this.price = this.attach = ''
                    this.notice = 0
                }
                this.contract = null
                const r = await this.call('query_subscribe_contract', q)
                this.contract = q
                this.status = r.authorization_state
            })
        },
        terminate() {
            this.run(async () => {
                vpConsole.check(this.reason, '请输入解约原因')
                await this.ask('解约', this.contract.out_contract_code + '，' + this.reason + '。此操作无法撤销。')
                await this.call('cancel_subscribe_contract', { ...this.contract, termination_reason: this.reason })
                this.show = false
                this.status = 'TERMINATED'
                this.reason = ''
                this.ok('解约成功')
            })
        },
        charge(pay) {
            this.run(async () => {
                const n = vpConsole.amount(this.price),
                    c = this.contract
                this.$root.validate(pay ? 'submit_subscribe_pay_order' : 'send_subscribe_pre_payment')
                if (pay && this.notice) vpConsole.check(this.notice === n, '金额已变动，请重新发送扣款预通知')
                if (pay) vpConsole.check(this.cfg.offer, '请在临时配置中填写支付应用编号')
                else vpConsole.check(n >= 100, '预通知金额不能低于 1 元')
                await this.ask(
                    pay ? '扣款' : '发送预通知',
                    '用户 ' +
                        c.openid +
                        '，协议 ' +
                        c.out_contract_code +
                        '，道具 ' +
                        c.product_id +
                        '，金额 ' +
                        this.money(n) +
                        (pay ? '。请确认已经按该金额预通知且已到扣款时间。' : '')
                )
                if (!pay) {
                    await this.call('send_subscribe_pre_payment', { ...c, deduct_price: n })
                    this.notice = n
                    this.ok('扣款预通知已发送')
                    return
                }
                const id = vpConsole.serial('HY')
                this.payment = { id, user: c.openid, status: '结果待核实，请先查单' }
                await this.call('submit_subscribe_pay_order', {
                    openid: c.openid,
                    product_id: c.product_id,
                    offer_id: this.cfg.offer,
                    order_id: id,
                    deduct_price: n,
                    attach: this.attach || c.out_contract_code
                })
                this.payment.status = '已提交扣款'
                this.notice = 0
                this.price = ''
            })
        }
    }
})
</script>
