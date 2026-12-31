<script type="text/x-template" id="vp-shield">
<div class="stack">
    <template v-if="!tab">
        <section class="panel stack">
            <div class="between">
                <h2>小程序授权</h2>
                <span class="tag">{{ $root.authorized?'已授权':'权限待补充'}}</span>
            </div>
            <vp-info
                :rows="[['小程序',$root.name],['应用标识',$root.appid,true],['当前环境',$root.environment]]"
            ></vp-info>
        </section>
        <form class="panel stack" @submit.prevent="apply" autocomplete="off">
            <div class="between">
                <h2>临时调用凭证</h2>
                <span class="tag">{{cfg.key?'已配置支付密钥':'未配置支付密钥'}}</span>
            </div>
            <p>仅在当前页面使用，刷新或切换环境后清除。请确认凭证属于当前小程序。</p>
            <div class="fields">
                <label>
                    虚拟支付 AppKey
                    <input type="password" v-model.trim="draft.key" autocomplete="new-password" />
                </label>
                <label>
                    支付应用编号（订阅扣款）
                    <input v-model.trim="draft.offer" />
                </label>
            </div>
            <details>
                <summary>代币业务 · 用户登录凭证</summary>
                <div class="stack">
                    <label>
                        用户 OpenID
                        <input v-model.trim="draft.user" />
                    </label>
                    <label>
                        该用户当前登录密钥（session_key）
                        <input type="password" v-model.trim="draft.session" autocomplete="new-password" />
                    </label>
                    <label>
                        用户 IP 地址
                        <input v-model.trim="draft.ip" />
                    </label>
                </div>
            </details>
            <details>
                <summary>商家解约 · 小程序自有令牌</summary>
                <label>
                    解约不支持第三方代调用，请核对令牌所属小程序
                    <input type="password" v-model.trim="draft.token" autocomplete="new-password" />
                </label>
            </details>
            <div class="actions">
                <button type="button" @click="clear">清除临时配置</button>
                <button class="primary">应用到本页</button>
            </div>
        </form>
    </template>
    <section v-else class="panel stack">
        <div class="between">
            <h2>商户管控</h2>
            <button class="primary" @click="load">查询管控原因</button>
        </div>
        <template v-if="merchant">
            <vp-info
                :rows="[['商户名称',merchant.nickname],['商户号',merchant.merchant_code,true],['受限功能',(merchant.limited_functions||[]).join('、')||merchant.other_limited_functions||'暂无']]"
            ></vp-info>
            <section class="subtle stack" v-for="x in merchant.recovery_specifications">
                <h3>{{x.limitation_reason}}</h3>
                <p>{{x.limitation_reason_describe}}</p>
                <vp-info
                    :rows="[['管控单号',x.limitation_case_id,true],['开始日期',x.limitation_start_date],['限制期限',x.limitation_date],['处理方式',x.recover_way],['补充说明',x.recover_way_param]]"
                ></vp-info>
                <a
                    v-if="safe(x.recover_help_url)"
                    :href="x.recover_help_url"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    查看微信恢复指引 ↗
                </a>
            </section>
            <button class="link" @click="$root.navigate(7)">前往投诉处理</button>
        </template>
    </section>
</div>
</script>
<script>
vpConsole.register('shield', {
    data: () => ({ draft: {}, merchant: null }),
    activated() {
        this.draft = { ...this.cfg }
    },
    methods: {
        apply() {
            this.$root.config = { ...this.draft }
            this.ok('已应用到当前页面')
        },
        clear() {
            Object.keys(this.draft).forEach((k) => (this.draft[k] = ''))
            this.$root.config = { ...this.draft }
            this.ok('已清空临时配置')
        },
        load() {
            this.run(async () => {
                this.merchant = null
                this.merchant = await this.call('query_punishment_reasons')
            })
        }
    }
})
</script>
