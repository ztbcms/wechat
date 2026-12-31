<div id="domains" v-cloak>
    <el-card shadow="never">
        <div slot="header"><strong>域名管理</strong></div>
        <el-tabs v-model="tab" @tab-click="switchTab">
            <el-tab-pane name="server" label="服务器域名" :disabled="busy"></el-tab-pane>
            <el-tab-pane name="jump" label="业务域名" :disabled="busy"></el-tab-pane>
        </el-tabs>
        <div class="tools">
            <span>{{ server ? '最多 1000 个服务器域名，每月最多提交 50 次修改申请。' : '最多 300 个业务域名，请先将校验文件部署到各网站根目录。' }}</span>
            <el-button size="small" :disabled="busy" icon="el-icon-refresh" @click="load">{{ error ? '重试' : '刷新' }}</el-button>
            <el-button v-if="!server && urls.getJumpDomainConfirmFile" size="small" :disabled="busy" @click="getFile">获取校验文件</el-button>
            <el-button v-if="writeUrl" size="small" type="primary" :disabled="busy || !current || !!error" @click="openEditor">修改域名</el-button>
        </div>
        <el-alert v-if="error" :title="error" type="error" :closable="false"></el-alert>
        <el-alert v-if="invalid" :title="'未通过验证的域名：' + invalid" type="warning" :closable="false"></el-alert>
        <div v-if="!server && file" class="file">
            <strong>部署校验文件</strong>
            <p>文件名　{{ file.file_name }}　<el-button type="text" @click="copy(file.file_name)">复制文件名</el-button></p>
            <p>内容　{{ file.file_content }}　<el-button type="text" @click="copy(file.file_content)">复制内容</el-button></p>
            <el-button size="small" type="primary" plain @click="download">下载校验文件</el-button>
            <p>上传至目标网站根目录，确认可访问 https://你的域名/{{ file.file_name }} 后再提交业务域名。</p>
        </div>
        <el-row :gutter="16" v-loading="busy">
            <el-col v-for="version in versions" :key="version.key" :xs="24" :sm="12">
                <section>
                    <h4>{{ version.label }} <el-tag v-if="version.items" size="small" type="info">{{ version.items.length }} 个</el-tag></h4>
                    <div class="list" v-if="version.items && version.items.length">
                        <div v-for="name in version.items" :key="name">{{ name }}</div>
                    </div>
                    <p v-else-if="current">{{ version.items ? '暂无域名' : '微信未返回发布版数据' }}</p>
                </section>
            </el-col>
        </el-row>
    </el-card>
    <el-dialog :title="server ? '修改服务器域名' : '修改业务域名'" :visible.sync="editor" width="560px" top="6vh" :close-on-click-modal="false">
        <el-radio-group v-model="action" size="small" @change="changeAction">
            <el-radio-button label="add">添加</el-radio-button>
            <el-radio-button label="delete">删除</el-radio-button>
            <el-radio-button label="set">覆盖</el-radio-button>
        </el-radio-group>
        <p>{{ action === 'set' ? '填写要保留的完整列表，已预填测试版域名。' : '每行填写一个域名，不含协议、端口或路径。' }}</p>
        <el-input type="textarea" :rows="6" v-model="domains" placeholder="api.example.com"></el-input>
        <p><el-checkbox v-model="publish">同步修改全网发布版</el-checkbox></p>
        <div v-for="v in affected" :key="v.key" class="preview">
            <strong>{{ v.label }}</strong>
            <span v-if="!v.items">微信未返回该版本数据，无法预览差异</span>
            <template v-else>
                <div v-if="v.add.length">新增　{{ v.add.join('、') }}</div>
                <div v-if="v.remove.length" class="removed">移除　{{ v.remove.join('、') }}</div>
                <span v-if="!v.add.length && !v.remove.length">无变化</span>
            </template>
        </div>
        <el-alert v-if="problem" :title="problem" type="error" :closable="false"></el-alert>
        <div slot="footer">
            <el-button :disabled="busy" @click="editor = false">取消</el-button>
            <el-button type="primary" :loading="busy" :disabled="!entries.length" @click="submit">确认修改</el-button>
        </div>
    </el-dialog>
</div>
<style>
    #domains .tools {display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin:4px 0 20px; font-size:14px; color:#606266}
    #domains .tools > span:first-child {margin-right:auto}
    #domains section, #domains .file {border:1px solid #e4e7ed; border-radius:6px; margin:12px 0; overflow-wrap:anywhere}
    #domains .file {padding:16px; background:#f6faff; font-size:14px}
    #domains h4 {margin:0; padding:14px 18px; background:#f5f7fa}
    #domains section p {text-align:center; color:#687385; padding:30px}
    #domains .list {max-height:55vh; overflow:auto}
    #domains .list div {padding:12px 18px; border-top:1px solid #ebeef5; font-size:14px}
    #domains .preview {padding:8px; line-height:1.7; max-height:120px; overflow:auto; overflow-wrap:anywhere}
    #domains .removed {color:#b93829}
</style>
<script>
new Vue({
    el: '#domains',
    data: {
        urls: {:json_encode($urls)},
        tab: 'server', current: null, busy: false, error: '', invalid: '', file: null,
        editor: false, publish: false, action: 'add', domains: '', problem: ''
    },
    computed: {
        server() { return this.tab === 'server' },
        field() { return this.server ? 'wxa_server_domain' : 'wxa_jump_h5_domain' },
        writeUrl() { return this.server ? this.urls.modifyServerDomain : this.urls.modifyJumpDomain },
        versions() {
            return ['testing', 'published'].map((key, index) => {
                const value = this.current && this.current[key + '_' + this.field]
                const items = typeof value === 'string' ? value.toLowerCase().split(';').filter(Boolean) : null
                return {key, items, label: index ? '全网发布版' : '测试版'}
            })
        },
        entries() {
            return Array.from(new Set(this.domains.toLowerCase().split('\n').map(s => s.trim()).filter(Boolean)))
        },
        affected() {
            return this.versions.slice(0, this.publish ? 2 : 1).map(v => {
                const old = v.items || []
                const add = this.action === 'delete' ? [] : this.entries.filter(d => !old.includes(d))
                let remove = []
                if (this.action === 'delete') remove = old.filter(d => this.entries.includes(d))
                if (this.action === 'set') remove = old.filter(d => !this.entries.includes(d))
                return {key: v.key, label: v.label, items: v.items, add, remove}
            })
        }
    },
    mounted() { this.load() },
    methods: {
        switchTab() {
            this.current = null
            this.invalid = ''
            this.load()
        },
        async load() {
            if (this.busy) return
            this.busy = true
            this.error = ''
            try {
                const res = await $.getJSON(this.urls.index, {tab: this.tab})
                if (!res.status) throw new Error(res.msg)
                this.current = res.data
            } catch (e) {
                this.error = e.message || '读取失败，请重试'
            } finally {
                this.busy = false
            }
        },
        openEditor() {
            this.publish = false
            this.action = 'add'
            this.changeAction()
            this.editor = true
        },
        changeAction() {
            this.problem = ''
            this.domains = this.action === 'set' ? this.versions[0].items.join('\n') : ''
        },
        async submit() {
            if (this.busy || !this.entries.length) return
            this.problem = ''
            if (this.publish) {
                try {
                    await this.$confirm('将同时修改测试版和全网发布版，请确认已核对两个版本的变更。', '确认同步全网发布版', {
                        type: 'warning', confirmButtonText: '确认同步'
                    })
                } catch (e) { return }
            }
            this.busy = true
            this.invalid = ''
            try {
                const res = await $.post(this.writeUrl, {
                    action: this.action, domains: this.entries.join('\n'), is_modify_published_together: Number(this.publish)
                }, null, 'json')
                this.invalid = (res.data || {})['invalid_' + this.field] || ''
                if (!res.status) {
                    this.problem = [res.msg, this.invalid].filter(Boolean).join(' · ')
                    return
                }
                if (!this.invalid) this.$message.success('修改已提交')
            } catch (e) {
                this.$message.warning('请求结果未知，正在重新查询，请核对后再操作')
            } finally {
                this.busy = false
            }
            this.editor = false
            this.load()
        },
        async getFile() {
            if (this.busy) return
            this.busy = true
            this.file = null
            try {
                const res = await $.post(this.urls.getJumpDomainConfirmFile, {}, null, 'json')
                if (!res.status) throw new Error(res.msg)
                this.file = res.data
            } catch (e) {
                this.$message.error(e.message || '获取校验文件失败')
            } finally {
                this.busy = false
            }
        },
        async copy(value) {
            try {
                await navigator.clipboard.writeText(value)
                this.$message.success('已复制')
            } catch (e) {
                this.$message.warning('浏览器无法访问剪贴板，请手动复制')
            }
        },
        download() {
            const link = document.createElement('a')
            link.href = URL.createObjectURL(new Blob([this.file.file_content], {type: 'text/plain'}))
            link.download = this.file.file_name
            link.click()
            setTimeout(() => URL.revokeObjectURL(link.href), 1000)
        }
    }
})
</script>
