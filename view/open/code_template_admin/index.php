<div id="templates" v-cloak>
    <el-card shadow="never">
        <div slot="header"><strong>模板库管理</strong></div>
        <el-tabs v-model="tab" @tab-click="load">
            <el-tab-pane name="templates" label="模板库" :disabled="busy"></el-tab-pane>
            <el-tab-pane name="drafts" label="草稿箱" :disabled="busy"></el-tab-pane>
        </el-tabs>
        <div class="tools">
            <el-radio-group v-if="!drafts" v-model="type" size="small">
                <el-radio-button label="all">全部</el-radio-button>
                <el-radio-button :label="0">普通模板</el-radio-button>
                <el-radio-button :label="1">标准模板</el-radio-button>
            </el-radio-group>
            <span>共 {{ rows.length }} 条</span>
            <el-button size="small" icon="el-icon-refresh" :disabled="busy" @click="load">
                {{ error ? '重试' : '刷新' }}
            </el-button>
        </div>
        <el-alert v-if="error" :title="error" type="error" :closable="false"></el-alert>
        <el-table :data="rows" :key="tab" v-loading="busy" :empty-text="error ? '读取失败' : '暂无数据'">
            <el-table-column :prop="drafts ? 'draft_id' : 'template_id'" :label="drafts ? '草稿 ID' : '模板 ID'" width="90"></el-table-column>
            <el-table-column prop="user_version" label="版本" min-width="100"></el-table-column>
            <el-table-column prop="user_desc" label="版本描述" min-width="160"></el-table-column>
            <el-table-column label="来源小程序" min-width="190">
                <template slot-scope="s">
                    {{ s.row.source_miniprogram }}
                    <div class="muted">{{ s.row.source_miniprogram_appid }}</div>
                </template>
            </el-table-column>
            <el-table-column label="上传时间" width="172">
                <template slot-scope="s">{{ new Date(s.row.create_time * 1000).toLocaleString('zh-CN', {hour12: false}) }}</template>
            </el-table-column>
            <el-table-column v-if="!drafts" label="模板类型" width="106">
                <template slot-scope="s">
                    <el-tag size="small" :type="Number(s.row.template_type) ? 'primary' : 'info'">
                        {{ Number(s.row.template_type) ? '标准模板' : '普通模板' }}
                    </el-tag>
                </template>
            </el-table-column>
            <el-table-column v-if="!drafts" label="审核状态" min-width="130">
                <template slot-scope="s">
                    <template v-if="Number(s.row.template_type) === 1">
                        {{ states[s.row.audit_status] || '未知状态' }}
                        <div class="rejection" v-if="s.row.reason">{{ s.row.reason }}</div>
                    </template>
                    <span v-else>—</span>
                </template>
            </el-table-column>
            <el-table-column v-if="drafts ? urls.addToTemplate : urls.deleteTemplate" label="操作" width="124" fixed="right">
                <template slot-scope="s">
                    <el-button v-if="drafts" type="text" @click="selected = s.row; kind = 0; dialog = true">添加到模板库</el-button>
                    <el-button v-else type="text" class="rejection" @click="remove(s.row)">删除</el-button>
                </template>
            </el-table-column>
        </el-table>
    </el-card>
    <el-dialog title="添加到模板库" :visible.sync="dialog" width="440px" :close-on-click-modal="false">
        <p>草稿 ID　{{ selected.draft_id }}　　版本　{{ selected.user_version }}</p>
        <p>{{ selected.user_desc }}</p>
        <el-radio-group v-model="kind">
            <el-radio :label="0">普通模板</el-radio>
            <el-radio :label="1">标准模板</el-radio>
        </el-radio-group>
        <div slot="footer">
            <el-button @click="dialog = false" :disabled="busy">取消</el-button>
            <el-button type="primary" :loading="busy" @click="add">确认添加</el-button>
        </div>
    </el-dialog>
</div>
<style>
    #templates .tools {display:flex; align-items:center; gap:16px; margin:4px 0 16px; color:#606266; font-size:14px}
    #templates .tools .el-button {margin-left:auto}
    #templates .muted {font-size:12px; color:#687385}
    #templates .rejection {color:#c0392b}
</style>
<script>
new Vue({
    el: '#templates',
    data: {
        urls: {:json_encode($urls)},
        tab: 'templates', type: 'all', kind: 0, selected: {}, dialog: false,
        lists: {templates: [], drafts: []}, busy: false, error: '',
        states: ['未提审核', '审核中', '审核驳回', '审核通过', '提审中', '提审失败']
    },
    computed: {
        drafts() { return this.tab === 'drafts' },
        rows() {
            const rows = this.lists[this.tab]
            return this.drafts || this.type === 'all' ? rows : rows.filter(row => Number(row.template_type) === this.type)
        }
    },
    mounted() { this.load() },
    methods: {
        async load() {
            if (this.busy) return
            this.busy = true
            this.error = ''
            try {
                const res = await $.getJSON(this.urls.index, {tab: this.tab})
                if (!res.status) throw new Error(res.msg)
                this.lists[this.tab] = res.data[this.drafts ? 'draft_list' : 'template_list']
            } catch (e) {
                this.error = e.message || '列表读取失败，请重试'
            } finally {
                this.busy = false
            }
        },
        add() {
            this.save(this.urls.addToTemplate, {draft_id: this.selected.draft_id, template_type: this.kind})
        },
        remove(row) {
            this.$confirm('确认删除模板 ' + row.template_id + '（版本 ' + row.user_version + '）？删除后无法撤销。', '删除模板', {
                type: 'warning', confirmButtonText: '确认删除'
            }).then(() => this.save(this.urls.deleteTemplate, {template_id: row.template_id})).catch(() => {})
        },
        async save(url, params) {
            if (this.busy) return
            this.busy = true
            try {
                const res = await $.post(url, params, null, 'json')
                if (!res.status) throw new Error(res.msg)
                this.dialog = false
                this.$message.success(this.drafts ? '已添加到模板库' : '已删除模板')
                if (this.drafts) this.lists.templates = []
            } catch (e) {
                this.$message.error(e.message || '请求未完成，请刷新核对结果')
                return
            } finally {
                this.busy = false
            }
            this.load()
        }
    }
})
</script>
