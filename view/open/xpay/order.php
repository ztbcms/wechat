<script type="text/x-template" id="virtual-order">
    <div class="vp-order">
        <el-alert v-if="notice" :title="notice" type="warning" :closable="false"></el-alert>
        <form @submit.prevent="lookup" autocomplete="off">
            <label>用户 OpenID
                <el-input v-model.trim="openid" :disabled="loading" placeholder="当前小程序的下单用户" @input="clearResult"></el-input>
            </label>
            <label>订单号
                <el-input v-model.trim="id" :disabled="loading" placeholder="支付单号或退款单号" @input="clearResult">
                    <el-select slot="prepend" v-model="kind" :disabled="loading" @change="id = ''; clearResult()">
                        <el-option label="商户订单号" value="order_id"></el-option>
                        <el-option label="微信内部单号" value="wx_order_id"></el-option>
                    </el-select>
                </el-input>
            </label>
            <div>
                <el-button type="primary" native-type="submit" :loading="loading" :disabled="!!notice">查询订单</el-button>
                <el-button :disabled="loading" @click="reset">重置</el-button>
            </div>
        </form>
        <p class="account">请选择下单时的商户订单号或微信内部单号，微信支付账单上的交易单号不可直接查询。</p>
        <el-alert v-if="error" type="error" :title="error" :closable="false"></el-alert>
        <el-empty v-if="!order && !error" description="输入 OpenID 和单号，查询支付单或退款单"></el-empty>
        <template v-if="order">
            <div class="toolbar">
                <div><strong>{{ order.is_refund ? '退款单' : '支付单' }}详情</strong>
                    <el-tag :type="tagType" size="small">{{ statusLabel }}</el-tag>
                </div>
                <el-button size="small" icon="el-icon-refresh" :disabled="!!notice || loading" @click="lookup">
                    {{ order.is_refund ? '刷新退款状态' : '刷新订单' }}
                </el-button>
            </div>
            <div class="vp-totals">
                <div v-for="item in totals" :key="item[0]">{{ item[0] }}<b>{{ item[1] }}</b></div>
            </div>
            <dl>
                <dt>{{ order.is_refund ? '退款单号' : '商户订单号' }}</dt>
                <dd>{{ order.order_id || '—' }}
                    <el-button v-if="order.is_refund && order.order_id" type="text" @click="copy(order.order_id)">复制单号</el-button>
                </dd>
                <dt>微信内部单号</dt><dd>{{ order.wx_order_id || '—' }}</dd>
                <dt>订单类型</dt><dd>{{ types[order.order_type] || '未知' }}</dd>
                <dt>{{ order.is_refund ? '退款时间' : '支付时间' }}</dt><dd>{{ order.paid_time ? time(order.paid_time) : '—' }}</dd>
                <dt>用户 OpenID</dt><dd>{{ openid }}</dd>
            </dl>
            <el-alert v-if="order.fee_warning" type="warning" :closable="false" title="支付已超过 180 天，平台不退还手续费。"></el-alert>
            <div v-if="order.is_refund">
                <el-alert type="warning" :closable="false" title="后台不保存退款记录，请复制退款单号。权益请在业务系统另行核对。"></el-alert>
                <el-button v-if="origin && [7, 8].includes(order.status)" @click="showOriginal">返回支付单</el-button>
            </div>
            <div v-else class="vp-actions">
                <span v-if="order.blocked || !canRefund" class="account">{{ order.blocked || '当前账号仅有订单查询权限' }}</span>
                <el-button v-else type="primary" :disabled="loading || !!notice" @click="openRefund">发起退款</el-button>
            </div>
        </template>
        <el-dialog v-if="canRefund" :title="confirming ? '确认退款' : '发起退款'" width="min(480px, 94vw)" top="5vh"
                   :visible.sync="visible" :close-on-click-modal="false" :show-close="!loading" :close-on-press-escape="!loading">
            <template v-if="order && visible">
                <dl>
                    <dt>小程序</dt><dd>{{ account }}</dd>
                    <dt>原支付单号</dt><dd>{{ order.order_id }}</dd>
                    <dt>实付金额</dt><dd>{{ price(order.paid_fee) }}</dd>
                    <dt>剩余可退</dt><dd>{{ price(order.left_fee) }}</dd>
                </dl>
                <el-alert v-if="order.fee_warning" title="支付超过 180 天，平台不退还手续费" type="warning" :closable="false"></el-alert>
                <el-alert v-if="warning" :title="warning" type="warning" :closable="false"></el-alert>
                <template v-if="!confirming">
                    <label>本次退款金额（元）
                        <el-input v-model.trim="amount" inputmode="decimal">
                            <el-button slot="append" @click="amount = money(order.left_fee)">全部退回</el-button>
                        </el-input>
                    </label>
                    <label>退款原因
                        <el-select v-model="reason" placeholder="请选择退款原因">
                            <el-option v-for="(label, i) in reasons" :key="i" :value="String(i)" :label="label"></el-option>
                        </el-select>
                    </label>
                </template>
                <template v-else>
                    <p>本次退款 <strong>¥{{ amount }}</strong> · {{ reasons[reason] }}</p>
                    <el-input readonly :value="refundId">
                        <el-button slot="append" @click="copy(refundId)">复制退款单号</el-button>
                    </el-input>
                    <el-alert type="warning" :closable="false" title="请保存单号，后台不保存退款记录。本次仅退还款项，道具和会员权益请在业务系统另行处理。"></el-alert>
                </template>
            </template>
            <div slot="footer">
                <el-button :disabled="loading" @click="confirming ? confirming = false : visible = false">{{ confirming ? '返回修改' : '取消' }}</el-button>
                <el-button v-if="confirming" type="primary" :loading="loading" @click="submit">确认退款 ¥{{ amount }}</el-button>
                <el-button v-else type="primary" @click="confirmRefund">下一步</el-button>
            </div>
        </el-dialog>
    </div>
</script>
<style>
    .vp-order form {display:flex;align-items:flex-end;gap:14px;flex-wrap:wrap}
    .vp-order label {display:block;flex:1 1 220px;line-height:32px}
    .vp-order form label:nth-child(2) {flex:1.3 1 295px;min-width:0}
    .vp-order .el-input-group__prepend .el-select {width:136px}
    .vp-order .el-dialog label .el-select {display:block}
    .vp-order .toolbar {border-top:1px solid #e5ebf1;padding-top:18px;margin-top:24px}
    .vp-order .el-tag {margin-left:8px}
    .vp-totals {display:flex;background:#f4f7fb;padding:16px 0;color:#607088;flex-wrap:wrap;gap:8px}
    .vp-totals div {flex:1;padding:0 12px;min-width:72px;overflow-wrap:anywhere}
    .vp-totals b {display:block;font-size:clamp(16px,2vw,24px);color:#253449;margin-top:6px}
    .vp-totals div:last-child b {color:#2478d9}
    .vp-order dl {display:grid;grid-template-columns:100px minmax(0,1fr)}
    .vp-order dt,.vp-order dd {margin:0;padding:12px 0;border-bottom:1px solid #edf0f5;overflow-wrap:anywhere}
    .vp-order dt {color:#68788c}
    .vp-order dd .el-button {padding:0 8px}
    .vp-order .vp-actions {text-align:right}
    .vp-order .el-dialog__body {max-height:65vh;overflow:auto}
    .vp-order .el-dialog .el-alert {margin-top:14px}
</style>
<script>
    $(function () {
        Vue.component('virtual-order', {
            template: '#virtual-order',
            props: ['notice', 'account', 'canRefund', 'request', 'money', 'time'],
            data() {
                return {
                    openid: '', kind: 'order_id', id: '', order: null, origin: null, loading: false,
                    error: '', warning: '', visible: false, confirming: false, amount: '', reason: '', refundId: '',
                    types: {0: '普通虚拟支付', 1: '普通退款', 7: 'Apple 支付', 8: 'Apple 退款'},
                    reasons: ['暂无描述', '产品问题，影响使用或效果不佳', '售后问题，无法满足需求', '意愿问题，用户主动退款', '价格问题', '其他原因']
                }
            },
            computed: {
                totals() {
                    const o = this.order
                    if (o.is_refund) return [['退款金额', this.price(o.refund_fee)]]
                    return [['订单金额', this.price(o.order_fee)], ['实付金额', this.price(o.paid_fee)], ['剩余可退金额', this.price(o.left_fee)]]
                },
                statusLabel() {
                    const o = this.order
                    if (o.state) return o.state === 'unknown' ? '提交结果待核实，请刷新' : '退款处理中'
                    const labels = ['初始化', '已创建', '已支付，待发货', '发货中', '已发货', '商户已扣款，待用户收款',
                        '已关闭', '退款失败', '用户已收款，退款成功', '广告金回收完成', '分账回退完成']
                    return labels[o.status] || '未知状态'
                },
                tagType() {
                    if ([6, 7].includes(this.order.status)) return 'danger'
                    return [4, 8].includes(this.order.status) ? 'success' : 'warning'
                }
            },
            watch: {
                loading() { this.$emit('busy', this.visible || this.loading) },
                visible() { this.$emit('busy', this.visible || this.loading) }
            },
            methods: {
                price(value) { return Number.isInteger(value) ? '¥' + this.money(value) : '—' },
                clearResult() {
                    this.order = this.origin = null
                    this.error = ''
                },
                reset() {
                    this.clearResult()
                    this.openid = this.id = ''
                    this.kind = 'order_id'
                },
                identity() { return {openid: this.openid, [this.kind]: this.id} },
                async lookup() {
                    if (this.loading || this.notice) return
                    if (!this.id || !this.openid) {
                        this.error = '请填写用户 OpenID 和订单号'
                        return
                    }
                    this.error = ''
                    this.loading = true
                    try {
                        this.order = await this.request('query', this.identity())
                    } catch (e) {
                        if (!this.order || !this.order.is_refund) this.order = null
                        this.error = (e.message || '网络异常') + '，请重新查询'
                    } finally {
                        this.loading = false
                    }
                },
                openRefund() {
                    if (!this.canRefund || this.order.blocked) return
                    this.amount = this.money(this.order.left_fee)
                    this.warning = this.reason = ''
                    this.confirming = false
                    this.visible = true
                },
                confirmRefund() {
                    const parts = this.amount.split('.')
                    const fen = Number(parts[0]) * 100 + Number((parts[1] || '').padEnd(2, '0'))
                    if (!/^\d{1,15}(\.\d{1,2})?$/.test(this.amount) || fen < 1 || fen > this.order.left_fee) {
                        this.warning = '请输入大于零且不超过 ' + this.price(this.order.left_fee) + ' 的金额，最多两位小数'
                        return
                    }
                    if (!this.reason) {
                        this.warning = '请选择退款原因'
                        return
                    }
                    this.warning = ''
                    this.amount = this.money(fen)
                    this.refundId = 'RF' + Array.from(crypto.getRandomValues(new Uint8Array(12)), n => n.toString(16).padStart(2, '0')).join('')
                    this.confirming = true
                },
                async submit() {
                    if (this.loading || !this.confirming || !this.canRefund) return
                    this.loading = true
                    const info = this.identity()
                    let result
                    try {
                        result = await this.request('refund', Object.assign({}, info, {
                            refund_order_id: this.refundId, left_fee: this.order.left_fee,
                            amount: this.amount, refund_reason: this.reason
                        }))
                    } catch (e) {
                        if (e instanceof Error) {
                            this.visible = false
                            this.clearResult()
                            this.error = e.message + '，请重新核对原单'
                            return
                        }
                        // 网络中断时微信可能已受理，保留预生成的单号供查单。
                        result = {state: 'unknown'}
                    } finally {
                        this.loading = false
                    }
                    if (result.state === 'changed') {
                        this.order = result.order
                        this.confirming = false
                        this.visible = !this.order.blocked
                        this.amount = ''
                        this.warning = '剩余可退金额已变化，本次未提交。请重新填写金额并确认。'
                        if (this.order.blocked) this.error = '剩余可退金额已变化，本次未提交'
                        return
                    }
                    this.visible = false
                    this.origin = info
                    this.kind = 'order_id'
                    this.id = this.refundId
                    this.order = {is_refund: true, order_id: this.id, order_type: 1, state: result.state, refund_fee: result.refund_fee}
                },
                showOriginal() {
                    const original = this.origin
                    this.clearResult()
                    this.kind = original.order_id ? 'order_id' : 'wx_order_id'
                    this.id = original[this.kind]
                    this.lookup()
                },
                async copy(id) {
                    try {
                        await navigator.clipboard.writeText(id)
                        this.$message.success('退款单号已复制')
                    } catch (e) {
                        this.$message.warning('请选中退款单号手动复制')
                    }
                }
            }
        })
    })
</script>
