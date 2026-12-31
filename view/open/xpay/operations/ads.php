<script type="text/x-template" id="vp-ad">
<div class="stack">
    <section class="panel stack" v-if="tab===1">
        <div class="between">
            <h2>广告金充值账户</h2>
            <div class="row">
                <button @click="run(accountsQuery)">刷新账户</button>
                <button class="primary" @click="bind=true">绑定账户</button>
            </div>
        </div>
        <p v-if="!accounts.length">暂无充值账户，审核通过后才可充值。</p>
        <div class="scroll" v-else>
            <table>
                <thead>
                    <tr>
                        <th>账户名称</th>
                        <th>账户 UID</th>
                        <th>服务商</th>
                        <th>状态</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in accounts">
                        <td>{{a.transfer_account_name}}</td>
                        <td>{{a.transfer_account_uid}}</td>
                        <td>{{a.transfer_account_agency_name}}</td>
                        <td>{{accountStatus(a)}} {{a.error_msg}}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
    <template v-else>
        <section class="panel stack">
            <vp-dates :dates="dates">
                <label v-if="tab===0">
                    发放类型
                    <select v-model="type">
                        <option value="">全部</option>
                        <option v-for="(v,i) in types" :value="i">{{v}}</option>
                    </select>
                </label>
                <label v-else>
                    单号（选填）
                    <input v-model.trim="bill" />
                </label>
                <label v-if="tab===2">
                    充值请求号（选填）
                    <input v-model.trim="requestId" />
                </label>
                <button class="primary" @click="load(1)">查询</button>
                <button @click="reset">重置</button>
            </vp-dates>
        </section>
        <section class="panel stack" v-if="rows">
            <h2>{{ $root.current[tab+2]}}</h2>
            <p v-if="!rows.length">当前筛选条件下暂无记录。</p>
            <div v-else-if="tab===0" class="scroll">
                <table>
                    <thead>
                        <tr>
                            <th>结算周期</th>
                            <th>类型</th>
                            <th>发放金额</th>
                            <th>可用余额</th>
                            <th>过期时间</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="f in rows">
                            <td>
                                {{time(f.settle_begin)}}
                                <br />
                                {{time(f.settle_end)}}
                            </td>
                            <td>{{types[f.fund_type]}}</td>
                            <td>{{money(f.total_amount)}}</td>
                            <td>{{money(f.remain_amount)}}</td>
                            <td>{{time(f.expire_time)}}</td>
                            <td>
                                <button class="link" :disabled="!+f.remain_amount" @click="choose(f)">充值</button>
                                <button class="link" v-if="+f.fund_type===0" @click="download(f)">下载订单</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="scroll">
                <table>
                    <thead>
                        <tr>
                            <th>单号</th>
                            <th>时间</th>
                            <th>账户</th>
                            <th>金额</th>
                            <th>{{tab===2?'充值状态':'关联退款单'}}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in rows">
                            <td>
                                {{r.bill_id}}
                                <br />
                                <small>{{r.request_id}}</small>
                            </td>
                            <td>{{time(tab===2?r.oper_time:r.recover_time)}}</td>
                            <td>{{tab===2?r.transfer_account_name:r.recover_account_name}}</td>
                            <td>{{money(tab===2?r.transfer_amount:r.recover_amount)}}</td>
                            <td>
                                {{tab===2?['充值中','充值成功','充值失败'][r.status]:(r.refund_order_list||[]).join('、')}}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="actions">
                <button :disabled="page<=1" @click="load(page-1)">上一页</button>
                {{page}} / {{pages||1}}
                <button :disabled="page>=pages" @click="load(page+1)">下一页</button>
            </div>
        </section>
    </template>
    <div v-if="receipt" class="note">
        <vp-info
            :rows="[['充值请求号',receipt.id,true],['充值单号',receipt.bill||'待核实，请勿重复提交',true]]"
        ></vp-info>
        <button class="link" @click="trace">查询充值结果</button>
    </div>
    <vp-modal v-if="bind" title="绑定广告金充值账户" @close="bind=false">
        <label>
            账户 UID
            <input v-model.trim="uid" inputmode="numeric" />
        </label>
        <label>
            充值账户主体全称
            <input v-model.trim="org" />
        </label>
        <div class="actions"><button class="primary" @click="submitBind">提交审核</button></div>
    </vp-modal>
    <vp-modal v-if="fund" title="广告金充值" @close="fund=null">
        <p>可用余额 {{money(fund.remain_amount)}} · {{types[fund.fund_type]}}</p>
        <template v-if="approved.length">
            <label>
                充值账户
                <select v-model="target">
                    <option v-for="a in approved" :value="a">
                        {{a.transfer_account_name}} · {{a.transfer_account_uid}}
                    </option>
                </select>
            </label>
            <label>
                充值金额（元）
                <input v-model.trim="amount" inputmode="decimal" />
            </label>
            <label>
                授权使用广告数据
                <select v-model="authorize">
                    <option value="0">不授权</option>
                    <option value="1">授权</option>
                </select>
            </label>
            <div class="actions"><button class="primary" @click="charge">下一步</button></div>
        </template>
        <button v-else @click="fund=null;$root.navigate(6,1)">暂无可用账户，前往绑定</button>
    </vp-modal>
    <vp-modal v-if="link" title="对应订单" @close="link=''">
        <a :href="link" target="_blank" rel="noopener noreferrer">下载订单文件 ↗</a>
    </vp-modal>
</div>
</script>
<script>
vpConsole.register('ad', {
    data: () => ({
        types: ['通用赠送', '广告激励', '定向激励'],
        dates: vpConsole.dates(),
        type: '',
        rows: null,
        accounts: [],
        bill: '',
        requestId: '',
        pages: 1,
        page: 1,
        bind: false,
        uid: '',
        org: '',
        target: null,
        amount: '',
        authorize: '0',
        fund: null,
        link: '',
        receipt: null
    }),
    computed: {
        approved() {
            return this.accounts.filter((a) => +a.state === 1 && +a.bind_result === 1)
        }
    },
    methods: {
        enter() {
            this.rows = null
            if (this.tab === 1) this.run(this.accountsQuery)
            else this.load(1)
        },
        reset() {
            this.dates = vpConsole.dates()
            this.bill = this.requestId = this.type = ''
            this.load(1)
        },
        accountStatus(a) {
            return +a.bind_result === 2 ? '绑定失败' : ['待审核', '审核通过', '审核驳回'][a.state]
        },
        async accountsQuery() {
            this.accounts = (await this.call('query_transfer_account')).acct_list || []
        },
        load(page) {
            this.run(async () => {
                const { from, to } = vpConsole.range(this.dates)
                const fields = { page, page_size: 10 }
                const filters = [
                    { settle_begin: from, settle_end: to, fund_type: this.type },
                    null,
                    { oper_time_begin: from, oper_time_end: to, bill_id: this.bill, request_id: this.requestId },
                    { recover_time_begin: from, recover_time_end: to, bill_id: this.bill }
                ]
                this.rows = null
                const r = await this.call(
                    ['query_adver_funds', null, 'query_funds_bill', 'query_recover_bill'][this.tab],
                    { ...fields, ...filters[this.tab] }
                )
                this.page = page
                this.pages = r.total_page
                this.rows = r.adver_funds_list || r.bill_list || []
            })
        },
        submitBind() {
            this.run(async () => {
                vpConsole.check(/^\d+$/.test(this.uid) && this.org, '请填写账户 UID 和主体名称')
                await this.ask('绑定', this.org + ' · ' + this.uid)
                await this.call('bind_transfer_accout', {
                    transfer_account_uid: this.uid,
                    transfer_account_org_name: this.org
                })
                this.bind = false
                this.uid = this.org = ''
                this.ok('已提交审核')
                await this.accountsQuery()
            })
        },
        download(f) {
            this.run(async () => {
                this.link = this.safe((await this.call('download_adverfunds_order', { fund_id: f.fund_id })).url)
                vpConsole.check(this.link, '文件正在生成，请稍后再次获取')
            })
        },
        choose(f) {
            this.run(async () => {
                await this.accountsQuery()
                this.target = this.approved[0]
                this.fund = f
                this.amount = ''
                this.authorize = '0'
            })
        },
        trace() {
            this.bill = ''
            this.requestId = this.receipt.id
            this.dates = vpConsole.dates()
            this.$root.navigate(6, 2)
        },
        charge() {
            this.run(async () => {
                this.$root.validate('create_funds_bill')
                const n = vpConsole.amount(this.amount),
                    f = this.fund,
                    a = this.target
                vpConsole.check(n <= f.remain_amount, '金额超过可用余额')
                await this.ask(
                    '充值',
                    a.transfer_account_name +
                        ' · ' +
                        a.transfer_account_uid +
                        '，金额 ' +
                        this.money(n) +
                        '，' +
                        (this.authorize === '1' ? '授权' : '不授权') +
                        '使用广告数据。'
                )
                this.receipt = { id: vpConsole.serial('AD'), bill: '' }
                this.fund = null
                this.rows = null
                const r = await this.call('create_funds_bill', {
                    transfer_amount: n,
                    transfer_account_uid: a.transfer_account_uid,
                    transfer_account_name: a.transfer_account_name,
                    transfer_account_agency_id: a.transfer_account_agency_id,
                    request_id: this.receipt.id,
                    settle_begin: f.settle_begin,
                    settle_end: f.settle_end,
                    authorize_advertise: this.authorize,
                    fund_type: f.fund_type
                })
                this.receipt.bill = r.bill_id
                this.ok('充值已受理，请查询最终状态')
            })
        }
    }
})
</script>
