{include file="open/xpay/excel" /}
{include file="open/xpay/operations/style" /}
<div id="vp" class="vp" v-cloak v-loading="busy">
    <header>
        <div class="row">
            <div class="logo"><symbol-icon name="pay"></symbol-icon></div>
            <b>虚拟支付</b><span class="sep"></span>
            <span class="muted">{{ name }} · {{ appid }}</span>
        </div>
        <div class="row">
            <span class="tag" :class="env ? 'blue' : 'amber'">{{ environment }}</span>
            <button class="link" @click="switchEnv">切换环境</button>
            <button @click="navigate(8)">账户设置</button>
        </div>
    </header>
    <div class="layout" v-if="ready">
        <nav>
            <template v-for="(group,i) in groups" v-if="visible(i)">
                <small v-if="headings[i]">{{ headings[i] }}</small>
                <button :class="{sel:i===page}" @click="navigate(i)">
                    <symbol-icon :name="group[1]"></symbol-icon>{{ group[0] }}
                </button>
            </template>
        </nav>
        <main :key="generation">
            <div class="content stack">
                <div class="between"><h1>{{ current[0] }}</h1><small>业务数据仅在本页显示</small></div>
                <div v-if="!authorized" class="alert">缺少小程序虚拟支付权限，请同步账号授权信息并检查权限集 157。</div>
                <div class="between note" v-if="!hasKey && page !== 8">
                    {{ environment }}尚未配置 AppKey。{{ permissions.configure ? '' : '请联系有基础配置权限的管理员。' }}
                    <button v-if="permissions.configure" class="link" @click="navigate(8)">去配置</button>
                </div>
                <div v-if="env && ([3,5,6,7].includes(page) || (page===8 && tab===1))" class="alert">
                    此模块涉及正式数据，部分查询即使使用沙箱凭证也会返回正式结果。正式业务操作请切换环境。
                </div>
                <div class="tabs" v-if="tabs.filter(Boolean).length>1">
                    <button v-for="(label,i) in tabs" v-if="label" :class="{sel:i===tab}" @click="navigate(page,i)">{{label}}</button>
                </div>
                <keep-alive>
                    <component :is="'vp-'+current[1]" :tab="tab" ref="screen"></component>
                </keep-alive>
            </div>
        </main>
    </div>
    <div v-else-if="error" class="alert">{{error}} <button @click="init">重试</button></div>
</div>
{include file="open/xpay/operations/common" /}
{include file="open/xpay/operations/order" /}
{include file="open/xpay/operations/goods" /}
{include file="open/xpay/operations/rights" /}
{include file="open/xpay/operations/finance" /}
{include file="open/xpay/operations/ads" /}
{include file="open/xpay/operations/complaints" /}
{include file="open/xpay/operations/settings" /}
{include file="open/xpay/operations/main" /}
