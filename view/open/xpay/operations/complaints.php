<script type="text/x-template" id="vp-chat">
<div class="stack">
    <section class="panel stack">
        <vp-dates :dates="dates">
            <label>
                本页状态
                <select v-model="status">
                    <option value="">全部</option>
                    <option v-for="(v,k) in labels" :value="k">{{v}}</option>
                </select>
            </label>
            <button class="primary" @click="load(0)">查询</button>
            <button @click="reset">重置</button>
        </vp-dates>
    </section>
    <section class="panel stack" v-if="rows">
        <div class="between">
            <h2>用户投诉</h2>
            <p>日期范围内共 {{total}} 条</p>
        </div>
        <div class="scroll">
            <table>
                <thead>
                    <tr>
                        <th>投诉单号</th>
                        <th>问题描述</th>
                        <th>提交时间</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in filtered">
                        <td>
                            {{r.complaint_id}}
                            <br />
                            <small v-if="r.incoming_user_response" class="warn">用户有新回复</small>
                        </td>
                        <td>
                            <div class="wrap">
                                <span class="tag amber" v-if="r.problem_type==='REFUND'">申请退款</span>
                                {{r.problem_description||r.complaint_detail}}
                            </div>
                        </td>
                        <td>{{time(r.complaint_time)}}</td>
                        <td>{{labels[r.complaint_state]}}</td>
                        <td>
                            <button class="link" @click="open(r)">
                                {{r.complaint_state==='PROCESSED'?'查看详情':'处理投诉'}}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-if="!filtered.length">本页暂无符合条件的投诉。</p>
        <div class="actions">
            <button :disabled="!offset" @click="load(offset-10)">上一页</button>
            第 {{offset/10+1}} 页
            <button :disabled="offset+10>=total" @click="load(offset+10)">下一页</button>
        </div>
    </section>
    <vp-modal title="投诉详情" drawer v-if="ticket" @close="ticket=null">
        <div class="between">
            <h3>{{ticket.problem_description||'用户反馈'}}</h3>
            <span class="tag">{{labels[ticket.complaint_state]}}</span>
        </div>
        <vp-info
            :rows="[['投诉单号',ticket.complaint_id,true],['用户 OpenID',ticket.payer_openid,true],['提交时间',time(ticket.complaint_time)],['申请退款',money(ticket.apply_refund_amount)],['投诉次数',ticket.user_complaint_times]]"
        ></vp-info>
        <div class="alert" v-if="(ticket.user_tag_list||[]).includes('HIGH_RISK')">高风险投诉，请优先处理。</div>
        <div class="wrap">{{ticket.complaint_detail}}</div>
        <div class="row">
            <button v-for="(url,i) in images(ticket)" @click="preview(url)">查看凭证 {{i+1}}</button>
        </div>
        <div v-for="o in ticket.complaint_order_info" class="subtle">
            <vp-info
                :rows="[['商户订单号',o.wxa_out_trade_no,true],['微信单号',o.wx_order_id,true],['订单金额',money(o.amount)]]"
            ></vp-info>
            <button class="link" v-if="auth.query && (o.wxa_out_trade_no||o.wx_order_id)" @click="related(o)">
                查看订单
            </button>
        </div>
        <div class="between">
            <h3>协商记录</h3>
            <button class="link" @click="run(refresh)">刷新详情</button>
        </div>
        <div class="ticket stack">
            <p v-if="!history.length">暂无协商记录</p>
            <div v-for="m in history" class="stack">
                <small>{{events[m.operate_type]||m.operator}} · {{time(m.operate_time)}}</small>
                <div class="bubble" :class="{mine:m.operate_type==='MERCHANT_RESPONSE'}" v-if="m.operate_details">
                    {{m.operate_details}}
                </div>
                <div class="row">
                    <button v-for="(url,i) in images(m)" @click="preview(url)">查看图片 {{i+1}}</button>
                </div>
            </div>
            <button v-if="history.length<historyCount" @click="run(()=>more(history.length))">加载更多</button>
        </div>
        <div v-if="ticket.complaint_state==='PROCESSED' || $root.env" class="note">
            已完成的投诉或沙箱环境下仅可查看记录。
        </div>
        <template v-else>
            <label>
                回复用户
                <textarea v-model.trim="reply" placeholder="说明核实情况和处理方案"></textarea>
            </label>
            <label>
                添加图片凭证（每张不超过 1 MB）
                <input type="file" accept="image/png,image/jpeg" multiple @change="pick" />
            </label>
            <div class="row" v-for="(f,i) in attachments">
                <img class="thumb" :src="f.src" alt="附件预览" />
                {{f.name}}
                <button class="link" @click="attachments.splice(i,1)">移除</button>
            </div>
            <div class="between">
                <button @click="complete">完成处理</button>
                <button class="primary" @click="send">发送回复</button>
            </div>
        </template>
    </vp-modal>
    <vp-modal v-if="photo" title="投诉图片" @close="photo=''">
        <img class="photo" referrerpolicy="no-referrer" :src="photo" alt="投诉凭证" />
        <a :href="photo" target="_blank" rel="noopener noreferrer">查看原图 ↗</a>
    </vp-modal>
</div>
</script>
<script>
vpConsole.register('chat', {
    data: () => ({
        dates: vpConsole.dates(),
        offset: 0,
        total: 0,
        rows: null,
        status: '',
        labels: { PENDING: '待处理', PROCESSING: '处理中', PROCESSED: '已完成' },
        ticket: null,
        history: [],
        historyCount: 0,
        photo: '',
        attachments: [],
        reply: '',
        events: {
            USER_CREATE_COMPLAINT: '用户提交投诉',
            USER_CONTINUE_COMPLAINT: '用户继续投诉',
            USER_RESPONSE: '用户留言',
            PLATFORM_RESPONSE: '平台留言',
            MERCHANT_RESPONSE: '商户回复',
            MERCHANT_CONFIRM_COMPLETE: '商户申请结单',
            USER_CONFIRM_COMPLETE: '用户确认完成'
        }
    }),
    computed: {
        filtered() {
            return (this.rows || []).filter((r) => !this.status || r.complaint_state === this.status)
        }
    },
    methods: {
        enter() {
            if (this.$root.hasKey) this.load(0)
        },
        reset() {
            this.dates = vpConsole.dates()
            this.status = ''
            this.load(0)
        },
        load(offset) {
            this.run(() => this.fetchList(offset))
        },
        async fetchList(offset) {
            vpConsole.range(this.dates)
            this.rows = null
            const r = await this.call('get_complaint_list', {
                begin_date: this.dates.from,
                end_date: this.dates.to,
                offset,
                limit: 10
            })
            this.offset = offset
            this.rows = r.complaints || []
            this.total = r.total
        },
        open(row) {
            this.run(async () => {
                this.attachments = []
                this.reply = ''
                this.history = []
                await this.refresh(row.complaint_id)
            })
        },
        async refresh(id = this.ticket.complaint_id) {
            const r = await this.call('get_complaint_detail', { complaint_id: id })
            vpConsole.check(r.complaint?.complaint_id === id, '未获取到对应的投诉详情')
            this.ticket = r.complaint
            const item = this.rows.find((t) => t.complaint_id === id)
            if (item) Object.assign(item, this.ticket)
            await this.more(0)
        },
        async more(offset) {
            const r = await this.call('get_negotiation_history', {
                complaint_id: this.ticket.complaint_id,
                offset,
                limit: 10
            })
            this.history = (offset ? this.history : []).concat(r.history || [])
            this.historyCount = r.total
        },
        images(x) {
            return (x.complaint_media_list || []).flatMap((m) => m.media_url || [])
        },
        preview(url) {
            this.run(async () => {
                const r = await this.call('get_upload_file_sign', {
                    complaint_id: this.ticket.complaint_id,
                    convert_cos: true,
                    wxpay_url: url
                })
                this.photo = this.safe(r.cos_url)
                vpConsole.check(this.photo, '未能获取临时图片，请稍后重试')
            })
        },
        related(o) {
            const user = this.ticket.payer_openid
            this.ticket = null
            this.openOrder(
                user || '',
                o.wxa_out_trade_no || o.wx_order_id,
                o.wxa_out_trade_no ? 'order_id' : 'wx_order_id'
            )
        },
        pick(e) {
            const files = Array.from(e.target.files)
            e.target.value = ''
            this.run(async () => {
                for (const f of files) {
                    vpConsole.check(
                        ['image/jpeg', 'image/png'].includes(f.type) && f.size <= 1048576,
                        '请选择不超过 1 MB 的 JPG 或 PNG 图片'
                    )
                    const src = await new Promise((resolve, reject) => {
                        const reader = new FileReader()
                        reader.onload = () => resolve(reader.result)
                        reader.onerror = () => reject(Error('读取图片失败'))
                        reader.readAsDataURL(f)
                    })
                    this.attachments.push({ name: f.name, src, id: '' })
                }
            })
        },
        send() {
            this.run(async () => {
                vpConsole.check(this.reply, '请填写回复内容')
                await this.ask(
                    '发送回复',
                    '投诉单 ' + this.ticket.complaint_id + '，附图 ' + this.attachments.length + ' 张。'
                )
                for (const f of this.attachments) {
                    if (!f.id)
                        f.id = (
                            await this.call('upload_vp_file', {
                                base64_img: f.src.split(',')[1],
                                file_name: f.name
                            })
                        ).file_id
                    vpConsole.check(f.id, '图片上传失败，请重试')
                }
                await this.call('response_complaint', {
                    complaint_id: this.ticket.complaint_id,
                    response_content: this.reply,
                    response_images: JSON.stringify(this.attachments.map((x) => x.id))
                })
                this.reply = ''
                this.attachments = []
                this.ok('已回复用户')
                await this.refresh()
            })
        },
        complete() {
            this.run(async () => {
                vpConsole.check(!this.reply && !this.attachments.length, '请先发送或清空待回复内容')
                await this.ask(
                    '完成处理',
                    '请确认投诉 ' + this.ticket.complaint_id + ' 已解决，完成后将停止回复。'
                )
                await this.call('complete_complaint', { complaint_id: this.ticket.complaint_id })
                this.ticket = null
                this.ok('已提交处理结果')
                await this.fetchList(this.offset)
            })
        }
    }
})
</script>
