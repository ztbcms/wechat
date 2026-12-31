<script type="text/x-template" id="vp-box">
<div class="stack">
    <template v-if="tab===0">
        <section class="panel stack">
            <div class="between">
                <h2>添加道具</h2>
                <div class="row">
                    <button class="link" @click="template">下载模板</button>
                    <button @click="$refs.sheet.click()">Excel 批量导入</button>
                    <input ref="sheet" class="vp-file" type="file" accept=".xlsx" @change="read" />
                </div>
            </div>
            <div class="fields">
                <label>
                    道具 ID
                    <input v-model.trim="item.goods_id" maxlength="20" />
                </label>
                <label>
                    道具名称
                    <input v-model.trim="item.name" maxlength="20" />
                </label>
                <label>
                    单价（元）
                    <input v-model.trim="item.price" inputmode="decimal" />
                </label>
            </div>
            <label>
                商品图片地址
                <input v-model.trim="item.item_url" placeholder="JPG、PNG 图片或微信道具图片链接" />
            </label>
            <label>
                道具说明
                <textarea v-model.trim="item.remark" maxlength="1024"></textarea>
            </label>
            <div class="actions">
                <button @click="add()">加入清单</button>
                <button class="primary" :disabled="!auth.upload" @click="add(true)">上传道具</button>
            </div>
        </section>
        <section class="panel stack" v-if="rows.length">
            <div class="between">
                <h2>待上传 · {{rows.length}}</h2>
                <button class="primary" :disabled="!auth.upload" @click="start('upload',rows)">上传全部</button>
            </div>
            <div class="scroll">
                <table>
                    <thead>
                        <tr>
                            <th>道具 ID</th>
                            <th>名称</th>
                            <th>单价</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(r,i) in rows">
                            <td>{{r.goods_id}}</td>
                            <td>{{r.name}}</td>
                            <td>¥{{r.price}}</td>
                            <td><button class="link" @click="rows.splice(i,1)">移除</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </template>
    <section class="panel stack" v-if="tab===1">
        <div class="between">
            <h2>发布开发版道具</h2>
            <button @click="$refs.publish.click()">从表格导入</button>
            <input ref="publish" class="vp-file" type="file" accept=".xlsx" @change="readPublish" />
        </div>
        <label>
            道具 ID（每行一个）
            <textarea v-model="ids"></textarea>
        </label>
        <div class="actions">
            <button
                class="primary"
                :disabled="!auth.publish"
                @click="start('publish',ids.split(/\s+/).filter(Boolean).map(goods_id=>({goods_id})))"
            >
                发布道具
            </button>
        </div>
        <div class="between">
            <h3>本次上传成功 · {{available.length}}</h3>
            <button v-if="available.length" @click="start('publish',available)" :disabled="!auth.publish">
                发布全部
            </button>
        </div>
        <div v-for="x in available" class="between">
            <span>{{x.name}} · {{x.goods_id}}</span>
            <button class="link" :disabled="!auth.publish" @click="start('publish',[x])">发布</button>
        </div>
    </section>
    <section class="panel stack" v-if="tab===2">
        <div class="between">
            <h2>微信当前任务</h2>
            <div class="row">
                <button @click="inspect('upload')">查询上传</button>
                <button @click="inspect('publish')">查询发布</button>
            </div>
        </div>
        <template v-if="remote">
            <h3>{{label(remote.type)}} · {{['无运行中任务','处理中','部分或全部失败','成功'][remote.status]}}</h3>
            <div class="between" v-for="x in remote.items">
                <span>{{x.name}} {{x.id}} · {{state(x,remote.type)}} {{x.errmsg}}</span>
                <button
                    v-if="remote.type==='upload' && x.upload_status===2 && auth.publish"
                    @click="start('publish',[{goods_id:x.id}])"
                >
                    发布
                </button>
            </div>
        </template>
    </section>
    <section class="panel stack" v-if="queue.length">
        <div class="between">
            <h2>本页任务 · {{completed}} / {{queue.length}}</h2>
            <div class="row">
                <button v-if="active" @click="pause">暂停后续提交</button>
                <button v-else-if="pending" class="primary" @click="resume">查询并继续</button>
                <button v-if="auth.publish && available.length" @click="$root.navigate(1,1)">去发布</button>
            </div>
        </div>
        <div class="progress"><i :style="{width:completed/queue.length*100+'%'}"></i></div>
        <p>逐件提交，等待微信处理完成后再提交下一件。离开本模块会暂停后续提交，关闭页面会清空队列。</p>
        <div class="scroll">
            <table>
                <thead>
                    <tr>
                        <th>类型</th>
                        <th>道具 ID</th>
                        <th>名称</th>
                        <th>状态</th>
                        <th>处理</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="j in queue">
                        <td>{{label(j.type)}}</td>
                        <td>{{j.item.goods_id}}</td>
                        <td>{{j.item.name}}</td>
                        <td>{{j.status}} {{j.message}}</td>
                        <td>
                            <button class="link" v-if="!active && !j.done" @click="discard(j)">移出队列</button>
                            <button
                                class="link"
                                v-if="!active && j.status==='失败'"
                                @click="start(j.type,[j.item])"
                            >
                                重试
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
</script>
<script>
vpConsole.register('box', {
    data: () => ({
        item: { goods_id: '', name: '', price: '', remark: '', item_url: '' },
        rows: [],
        queue: [],
        ids: '',
        active: false,
        remote: null,
        timer: null
    }),
    computed: {
        pending() {
            return this.queue.find((j) => !j.done)
        },
        completed() {
            return this.queue.filter((j) => j.done).length
        },
        available() {
            return this.queue
                .filter(
                    (j) =>
                        j.status === '成功' &&
                        j.type === 'upload' &&
                        !this.queue.some(
                            (y) =>
                                y.type === 'publish' && y.item.goods_id === j.item.goods_id && y.status === '成功'
                        )
                )
                .map((j) => j.item)
        }
    },
    beforeDestroy() {
        this.pause()
    },
    deactivated() {
        this.pause()
    },
    methods: {
        label(k) {
            return k === 'upload' ? '上传' : '发布'
        },
        state(x, k) {
            return ['处理中', 'ID 已存在', '成功', '失败'][x[k + '_status']] || '待核实'
        },
        template() {
            this.run(async () => goodsExcel.download(await goodsExcel.load()))
        },
        read(e) {
            const file = e.target.files[0]
            e.target.value = ''
            if (file)
                this.run(async () => {
                    this.rows = goodsExcel.parse(await goodsExcel.load(), await file.arrayBuffer(), this.rows).rows
                })
        },
        readPublish(e) {
            const file = e.target.files[0]
            e.target.value = ''
            if (file)
                this.run(async () => {
                    const x = await goodsExcel.load(),
                        b = x.read(await file.arrayBuffer(), { type: 'array', sheets: 0 })
                    const rows = x.utils.sheet_to_json(b.Sheets[b.SheetNames[0]], {
                        header: 1,
                        raw: false,
                        blankrows: false
                    })
                    vpConsole.check(
                        /^道具id$/i.test(String(rows.shift()?.[0]).replace(/\s/g, '')),
                        '首列表头请填写道具 ID'
                    )
                    this.ids = rows.map((r) => r[0]).join('\n')
                })
        },
        add(send = false) {
            const r = { ...this.item }
            if (!/^[-\w]{1,20}$/.test(r.goods_id) || !r.name || !r.price || !r.item_url || !r.remark)
                return this.$message.warning('请完整填写道具资料，ID 限字母、数字、短横线或下划线')
            if (this.rows.some((x) => x.goods_id === r.goods_id)) return this.$message.warning('清单中已有该道具')
            if (send) return this.start('upload', [r])
            this.rows.push(r)
            Object.keys(this.item).forEach((k) => (this.item[k] = ''))
        },
        start(type, items) {
            this.run(async () => {
                const { check, amount } = vpConsole
                this.$root.validate(type === 'upload' ? 'start_upload_goods' : 'start_publish_goods')
                this.$root.validate(type === 'upload' ? 'query_upload_goods' : 'query_publish_goods')
                check(!this.pending, '请先处理当前队列')
                check(
                    items.length && new Set(items.map((x) => x.goods_id)).size === items.length,
                    '请填写道具 ID 并去除重复项'
                )
                for (const x of items) {
                    check(/^[-\w]{1,20}$/.test(x.goods_id), '道具 ID 格式不正确')
                    if (type === 'upload') {
                        amount(x.price)
                        check(goodsExcel.validImage(x.item_url), '请填写 JPG、PNG 或微信道具图片地址')
                    }
                }
                await this.ask(
                    this.label(type),
                    items.length +
                        ' 个道具：' +
                        items
                            .slice(0, 5)
                            .map((x) => x.goods_id)
                            .join('、')
                )
                for (const item of items)
                    this.queue.push({ item, type, status: '待提交', done: false, message: '' })
                if (items === this.rows) this.rows = []
                this.$root.navigate(1, 2)
                this.active = true
                await this.advance()
            })
        },
        pause() {
            this.active = false
            clearTimeout(this.timer)
        },
        discard(j) {
            this.run(async () => {
                await this.ask('移出', '仅丢弃本页进度，不会取消微信已受理的任务：' + j.item.goods_id)
                j.done = true
                j.status = '已移出'
            })
        },
        resume() {
            this.run(async () => {
                this.active = true
                await this.advance()
            })
        },
        async query(type) {
            const r = await this.call(type === 'upload' ? 'query_upload_goods' : 'query_publish_goods')
            return (this.remote = { type, status: r.status, items: r[type + '_item'] || [] })
        },
        inspect(type) {
            this.run(() => this.query(type))
        },
        async advance() {
            const j = this.pending
            if (!j || !this.active) return this.pause()
            const { item: x, type } = j
            j.message = ''
            // 启动请求若超时，后续只核对微信返回的道具，不自动重复提交。
            try {
                if (j.status === '待提交') {
                    j.status = '待核实'
                    const fields = { id: x.goods_id }
                    if (type === 'upload')
                        Object.assign(fields, {
                            name: x.name,
                            price: vpConsole.amount(x.price),
                            remark: x.remark,
                            item_url: x.item_url
                        })
                    await this.call(type === 'upload' ? 'start_upload_goods' : 'start_publish_goods', fields)
                    j.status = '处理中'
                } else {
                    const result = await this.query(type)
                    const row = result.items.find((y) => y.id === x.goods_id)
                    if (result.status !== 1) {
                        vpConsole.check(row && result.status !== 0, '未匹配到当前道具，请先核对微信任务')
                        const status = this.state(row, type)
                        if (status === '成功' && type === 'upload')
                            vpConsole.check(
                                row.name === x.name &&
                                    row.price === vpConsole.amount(x.price) &&
                                    row.remark === x.remark,
                                '微信返回的道具资料不一致，请核对'
                            )
                        vpConsole.check(status !== '待核实' && status !== '处理中', '结果未明确，请核对微信任务')
                        j.done = true
                        j.status = status === '成功' ? status : '失败'
                        j.message = row.errmsg || (status === 'ID 已存在' ? status : '')
                    }
                }
            } catch (e) {
                this.pause()
                if (e.code > 0 && j.status === '待核实') {
                    j.status = '失败'
                    j.done = true
                }
                j.message = e.message
                throw e
            }
            if (!this.pending) return this.pause()
            this.timer = setTimeout(() => {
                if (this.$root.busy) this.pause()
                else this.resume()
            }, 1800)
        }
    }
})
</script>
