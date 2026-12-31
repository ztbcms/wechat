<script type="text/x-template" id="vp-modal">
<div class="shade" @keydown.esc.stop="$emit('close')">
    <section class="dialog stack" :class="{drawer}" role="dialog" aria-modal="true" :aria-label="title">
        <div class="between">
            <h2>{{title}}</h2>
            <button class="link" aria-label="关闭" @click="$emit('close')">
                <symbol-icon name="x"></symbol-icon>
            </button>
        </div>
        <slot></slot>
    </section>
</div>
</script>
<script type="text/x-template" id="vp-info">
<div class="details">
    <div class="pair" v-for="row in rows">
        <span>{{row[0]}}</span>
        <span>
            {{row[1] === undefined || row[1] === null || row[1] === '' ? '—' : row[1]}}
            <button v-if="row[2] && row[1]" class="link" title="复制" @click="copy(row[1])">
                <symbol-icon name="copy"></symbol-icon>
            </button>
        </span>
    </div>
</div>
</script>
<script type="text/x-template" id="vp-dates">
<div class="fields">
    <label>
        开始{{month?'月份':'日期'}}
        <input :type="month?'month':'date'" v-model="dates.from" />
    </label>
    <label>
        结束{{month?'月份':'日期'}}
        <input :type="month?'month':'date'" v-model="dates.to" />
    </label>
    <slot></slot>
</div>
</script>
<script>
const vpConsole = (() => {
    const icons = {
        pay: 'M3 5h18v14H3zM3 10h18M7 15h4',
        box: 'M12 2 2 7v10l10 5 10-5V7zM2 7l10 5 10-5M12 12v10M7 4.5l10 5',
        order: 'M5 3h14v19l-4-2-3 2-3-2-4 2zM9 8h6M9 13h5',
        coin: 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M9 7l3 4 3-4M9 12h6M9 15h6M12 11v7',
        sub: 'M4 10a8 8 0 0 1 14-4l2 3M20 4v5h-5M20 14a8 8 0 0 1-14 4l-2-3M4 20v-5h5',
        bill: 'M5 3h10l4 4v14H5zM14 3v5h5M9 12h6M9 16h6',
        ad: 'M3 9h5l12-5v16L8 15H3zM8 9v6M5 15l2 6h4l-2-6',
        chat: 'M4 4h16v13H9l-5 4zM8 9h8M8 13h5',
        shield: 'M12 2 3 6v5q1 7 9 11 8-4 9-11V6zM8 12l3 3 5-6',
        find: 'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0M15 15l6 6',
        copy: 'M9 9h12v12H9zM5 15H3V3h12v2',
        x: 'M5 5l14 14M19 5 5 19',
        yes: 'M5 12l5 5L20 6',
        down: 'M12 3v13m-5-5 5 5 5-5M4 17v4h16v-4',
        book: 'M12 6Q8 3 2 5v15q6-2 10 1 4-3 10-1V5q-6-2-10 1v15'
    }
    Vue.component('symbol-icon', {
        props: ['name'],
        render(h) {
            return h(
                'svg',
                {
                    attrs: {
                        viewBox: '0 0 24 24',
                        fill: 'none',
                        stroke: 'currentColor',
                        'stroke-width': 1.75,
                        'stroke-linecap': 'round',
                        'stroke-linejoin': 'round'
                    }
                },
                [h('path', { attrs: { d: icons[this.name] } })]
            )
        }
    })
    Vue.component('vp-modal', { template: '#vp-modal', props: { title: String, drawer: Boolean } })
    Vue.component('vp-info', {
        template: '#vp-info',
        props: ['rows'],
        methods: {
            async copy(v) {
                try {
                    await navigator.clipboard.writeText(String(v))
                    this.$message.success('已复制')
                } catch {
                    window.prompt('请手动复制', String(v))
                }
            }
        }
    })
    Vue.component('vp-dates', { template: '#vp-dates', props: { dates: Object, month: Boolean } })
    function date(days = 0) {
        return new Date(Date.now() + 28800000 + days * 86400000).toISOString().slice(0, 10)
    }
    function dates() {
        return { from: date(-6), to: date() }
    }
    function check(ok, msg) {
        if (!ok) throw new Error(msg)
    }
    function amount(v) {
        check(/^\d+(\.\d{1,2})?$/.test(v), '请输入正数金额，最多两位小数')
        const [yuan, frac = ''] = String(v).split('.'),
            n = Number(yuan + frac.padEnd(2, '0'))
        check(Number.isSafeInteger(n) && n > 0, '金额超出范围或小于一分钱')
        return n
    }
    function serial(prefix) {
        return (
            prefix +
            Date.now() +
            Array.from(crypto.getRandomValues(new Uint8Array(6)), (x) => x.toString(16).padStart(2, '0')).join('')
        )
    }
    function range(d, max = Infinity) {
        check(d.from && d.to && d.from <= d.to, '请核对开始和结束日期')
        check((Date.parse(d.to) - Date.parse(d.from)) / 86400000 <= max, '日期间隔不可超过 ' + max + ' 天')
        return {
            from: Date.parse(d.from + 'T00:00:00+08:00') / 1000,
            to: Date.parse(d.to + 'T23:59:59+08:00') / 1000
        }
    }
    const shared = {
        props: ['tab'],
        computed: {
            cfg() {
                return this.$root.config
            },
            auth() {
                return this.$root.permissions
            }
        },
        methods: {
            money(n) {
                return n == null
                    ? '—'
                    : '¥' +
                          (Number(n) / 100).toLocaleString('zh-CN', {
                              minimumFractionDigits: 2,
                              maximumFractionDigits: 2
                          })
            },
            time(t) {
                if (!t || t === '0') return '—'
                const v = new Date(/^\d+$/.test(t) ? Number(t) * 1000 : t)
                return isNaN(v) ? '—' : v.toLocaleString('zh-CN', { timeZone: 'Asia/Shanghai', hour12: false })
            },
            safe(url) {
                return /^https:\/\//i.test(url) ? url : ''
            },
            async ask(title, summary) {
                await this.$confirm(this.$root.name + ' · ' + this.$root.environment + '。' + summary, title, {
                    type: 'warning',
                    confirmButtonText: '确认' + title,
                    cancelButtonText: '取消',
                    closeOnClickModal: false
                })
            },
            run(fn) {
                return this.$root.run(fn)
            },
            call(op, data = {}) {
                return this.$root.request(op, data)
            },
            ok(msg) {
                this.$message.success(msg)
            },
            openOrder(openid, id, kind = 'order_id') {
                this.$root.lookup = { openid, id, kind }
                this.$root.navigate(0)
            }
        }
    }
    function register(name, options) {
        Vue.component('vp-' + name, { template: '#vp-' + name, mixins: [shared], ...options })
    }
    return { register, check, amount, range, serial, dates, date }
})()
</script>
