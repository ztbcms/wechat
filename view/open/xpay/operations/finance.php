<script type="text/x-template" id="vp-pay">
<div class="stack">
    <section v-if="!tab" class="panel stack">
        <div class="between">
            <h2>商户资金</h2>
            <button class="link" @click="load">
                <symbol-icon name="sub"></symbol-icon>
                查询余额
            </button>
        </div>
        <div class="alert" v-if="$root.env">可提现余额始终来自正式账户，当前为沙箱环境。</div>
        <p>当前可提现余额</p>
        <div class="amount">{{balance?balance.currency_code+' '+balance.amount:'—'}}</div>
        <div class="between">
            <p>申请后可通过提现单号跟踪到账进度。</p>
            <div class="actions">
                <button @click="$root.navigate(4,1)">查询提现单</button>
                <button class="primary" :disabled="!balance || +balance.amount<=0" @click="show=true;amount=''">
                    申请提现
                </button>
            </div>
        </div>
    </section>
    <template v-else>
        <form class="panel fields" @submit.prevent="query">
            <label>
                提现单号
                <input required v-model.trim="id" />
            </label>
            <button class="primary">查询提现</button>
        </form>
        <section v-if="info" class="panel stack">
            <div class="between">
                <h2>提现详情</h2>
                <span class="tag" :class="{amber:info.status!==2}">
                    {{['待核实','提现中','提现成功','提现失败'][info.status]||'待核实'}}
                </span>
            </div>
            <div class="amount">¥{{info.withdraw_amount}}</div>
            <vp-info
                :rows="[['提现单号',info.withdraw_no,true],['微信侧单号',info.wx_withdraw_no,true],['申请时间',time(info.create_time)],['到账时间',time(info.withdraw_success_timestamp)]]"
            ></vp-info>
            <div class="alert" v-if="info.fail_reason">{{info.fail_reason}}</div>
        </section>
    </template>
    <section v-if="receipt" class="note between">
        <vp-info :rows="[[receipt.msg,receipt.id,true]]"></vp-info>
        <button class="link" @click="id=receipt.id;$root.navigate(4,1);query()">复查提现单</button>
    </section>
    <vp-modal v-if="show" title="申请提现" @close="show=false">
        <p>可提现 ¥{{balance.amount}}</p>
        <div class="fields">
            <label>
                提现金额（元）
                <input v-model.trim="amount" inputmode="decimal" />
            </label>
            <button class="link" @click="amount=balance.amount">全部提现</button>
        </div>
        <div class="actions">
            <button @click="show=false">取消</button>
            <button class="primary" @click="submit">下一步</button>
        </div>
    </vp-modal>
</div>
</script>
<script>
vpConsole.register('pay', {
    data: () => ({ amount: '', balance: null, show: false, id: '', info: null, receipt: null }),
    methods: {
        enter() {
            if (!this.tab && this.$root.hasKey) this.load()
        },
        load() {
            this.run(async () => {
                this.balance = null
                this.balance = (await this.call('query_biz_balance')).balance_available
            })
        },
        query() {
            this.run(async () => {
                this.info = null
                this.info = await this.call('query_withdraw_order', { withdraw_no: this.id })
            })
        },
        submit() {
            this.run(async () => {
                const n = vpConsole.amount(this.amount)
                vpConsole.check(n <= vpConsole.amount(this.balance.amount), '不可超过当前可提现余额')
                await this.ask('提现', this.money(n) + '，转入当前商户结算账户。')
                this.show = false
                this.balance = null
                this.info = null
                this.id = vpConsole.serial('TX')
                this.receipt = { id: this.id, msg: '结果待核实，请先查单' }
                this.$root.navigate(4, 1)
                const r = await this.call('create_withdraw_order', {
                    withdraw_no: this.id,
                    withdraw_amount: this.amount
                })
                this.receipt.msg = '提现已受理'
                this.info = await this.call('query_withdraw_order', { withdraw_no: r.withdraw_no || this.id })
            })
        }
    }
})
</script>
<script type="text/x-template" id="vp-bill">
<div class="stack">
    <section v-if="tab!==4" class="panel stack">
        <h2>{{ $root.current[tab+2]}}</h2>
        <div class="fields" v-if="tab===3">
            <label>
                账单日期
                <input type="date" v-model="day" />
            </label>
            <label>
                子商户编号（选填）
                <input v-model.trim="merchant" placeholder="默认子商户" />
            </label>
        </div>
        <vp-dates v-else :dates="tab===2?months:dates" :month="tab===2"></vp-dates>
        <template v-if="tab===0">
            <div class="fields">
                <label>
                    订单类型
                    <select v-model="type">
                        <option v-for="(v,i) in types" :value="i+1">{{v}}</option>
                    </select>
                </label>
                <label>
                    支付渠道
                    <select v-model="channel">
                        <option value="1">普通虚拟支付</option>
                        <option value="2">苹果支付</option>
                    </select>
                </label>
                <label v-if="[2,3].includes(type)">
                    发货状态
                    <select v-model="sent">
                        <option value="true">已发货</option>
                        <option value="false">未发货</option>
                    </select>
                </label>
                <label v-if="type===4">
                    退款状态
                    <select v-model="refund">
                        <option value="0">全部</option>
                        <option value="2">已退款</option>
                        <option value="4">退款中</option>
                        <option value="5">退款失败</option>
                    </select>
                </label>
            </div>
            <label>
                订单关键字（选填）
                <input v-model.trim="keyword" placeholder="交易单号、商户单号或用户标识" />
            </label>
        </template>
        <div class="actions">
            <button class="primary" @click="create">{{[1,2].includes(tab)?'获取账单':'创建下载任务'}}</button>
        </div>
        <template v-if="files && tab===fileTab">
            <p v-if="!files.length">此账期暂无可下载账单。</p>
            <div class="between" v-for="f in files">
                <span>{{f.month}}</span>
                <a v-if="safe(f.bill_url)" :href="f.bill_url" target="_blank" rel="noopener noreferrer">
                    下载账单 ↗
                </a>
                <p v-else>尚未生成，请稍后重新获取</p>
            </div>
        </template>
    </section>
    <template v-else>
        <form class="panel fields" @submit.prevent="query">
            <label>
                下载任务号
                <input v-model.trim="id" required />
            </label>
            <button class="primary">查询进度</button>
        </form>
        <section v-if="job" class="panel stack">
            <div class="between">
                <h2>下载进度</h2>
                <span class="tag">{{['初始化','生成中','可下载','生成失败'][job.status]}}</span>
            </div>
            <vp-info :rows="[['任务号',job.task_id,true],['链接有效期至',time(job.expire_at)]]"></vp-info>
            <a
                v-if="job.status===2 && safe(job.download_url)"
                :href="job.download_url"
                target="_blank"
                rel="noopener noreferrer"
            >
                下载文件 ↗
            </a>
            <p v-else>{{job.status===3?'生成失败，请核对筛选条件后重新创建。':'请稍后重新查询进度。'}}</p>
        </section>
        <section v-if="jobs.length" class="panel stack">
            <h2>本页任务</h2>
            <div class="between" v-for="j in jobs">
                <vp-info :rows="[[j.name,j.id,true]]"></vp-info>
                <button class="link" @click="id=j.id;query()">查看进度</button>
            </div>
        </section>
    </template>
</div>
</script>
<script>
vpConsole.register('bill', {
    data: () => ({
        types: ['代币交易', '道具直购', '会员订阅', '退款订单'],
        type: 2,
        channel: '1',
        sent: 'true',
        refund: '0',
        keyword: '',
        dates: vpConsole.dates(),
        months: { from: vpConsole.date(-31).slice(0, 7), to: vpConsole.date().slice(0, 7) },
        day: vpConsole.date(-1),
        merchant: '',
        files: null,
        fileTab: null,
        jobs: [],
        id: '',
        job: null
    }),
    methods: {
        query() {
            this.run(async () => {
                this.job = null
                this.job = await this.call('query_download_order', { task_id: this.id })
            })
        },
        create() {
            this.run(async () => {
                const compact = (d) => d.replace(/-/g, '')
                const { from, to } = this.dates
                if (this.tab !== 3)
                    vpConsole.range(this.tab === 2 ? this.months : this.dates, this.tab === 0 ? 31 : Infinity)
                const period = { begin_ds: compact(from), end_ds: compact(to) }
                this.files = null
                this.fileTab = this.tab
                if (this.tab === 1) {
                    const r = await this.call('download_bill', period)
                    this.files = [{ month: from + ' 至 ' + to, bill_url: r.url }]
                    return
                }
                if (this.tab === 2) {
                    this.files =
                        (
                            await this.call('download_ios_settlement_bill', {
                                start_month: compact(this.months.from),
                                end_month: compact(this.months.to)
                            })
                        ).bill_list || []
                    return
                }
                const filter = {
                    ...period,
                    order_type: this.type,
                    order_info: this.keyword,
                    pay_channel: this.channel
                }
                if ([2, 3].includes(this.type)) filter.is_provided = this.sent
                if (this.type === 4) filter.refund_status = this.refund
                const result =
                    this.tab === 0
                        ? await this.call('start_download_order', filter)
                        : await this.call('start_download_bill_order', {
                              bill_date: compact(this.day),
                              sub_offer_id: this.merchant
                          })
                vpConsole.check(result.task_id, '微信未返回下载任务号')
                this.job = null
                this.id = result.task_id
                this.jobs.unshift({ id: this.id, name: this.$root.current[this.tab + 2] })
                this.$root.navigate(5, 4)
            })
        }
    }
})
</script>
