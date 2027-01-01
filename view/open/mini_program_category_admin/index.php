<div id="app" class="category-admin" v-cloak>
    <el-card shadow="never" v-loading="busy">
        <div slot="header" class="category-bar">
            <div><b>{{ settings ? settings.name : '小程序类目管理' }}</b>　<span class="muted">{{ appid }}</span></div>
            <div>
                <el-button size="small" v-if="settings" @click="showReference">按主体查类目</el-button>
                <el-button size="small" icon="el-icon-refresh" @click="loadSettings()">刷新</el-button>
                <el-button size="small" type="primary" icon="el-icon-plus" v-if="permissions.add"
                           :disabled="!!limitReason" @click="openEditor(null)">添加类目</el-button>
            </div>
        </div>
        <el-alert v-if="error" :title="error" type="error" :closable="false"></el-alert>
        <template v-if="settings">
            <div class="category-quota">
                <span>已设置类目　<b>{{ rows.length }} / {{ settings.category_limit }}</b></span>
                <span>本周期剩余添加次数　<b>{{ settings.quota }} / {{ settings.limit }}</b></span>
                <span v-if="limitReason" class="warning">{{ limitReason }}</span>
            </div>
            <el-table :data="rows" empty-text="尚未设置服务类目">
                <el-table-column label="一级 / 二级类目" min-width="180">
                    <template slot-scope="{row}">{{ row.first_name }} / {{ row.second_name }}</template>
                </el-table-column>
                <el-table-column label="审核状态" width="125">
                    <template slot-scope="{row}">
                        <el-tag size="small" :type="['info','warning','danger','success'][row.audit_status] || 'info'">
                            {{ ['未知','审核中','未通过','已通过'][row.audit_status] || '未知' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="未通过原因" min-width="175">
                    <template slot-scope="{row}">{{ row.audit_reason || '—' }}</template>
                </el-table-column>
                <el-table-column label="操作" width="165" v-if="permissions.modify || permissions.delete">
                    <template slot-scope="{row}">
                        <span class="muted" v-if="row.audit_status == 1">等待审核</span>
                        <el-button type="text" v-if="permissions.modify && row.audit_status == 2"
                                   @click="openEditor(row)">补交资质</el-button>
                        <el-button type="text" class="danger" v-if="permissions.delete && [2,3].includes(+row.audit_status)"
                                   @click="confirmDelete(row)">删除</el-button>
                    </template>
                </el-table-column>
            </el-table>
        </template>
    </el-card>

    <el-dialog :title="editing ? '补交资质' : '添加类目'" :visible.sync="editor" width="580px"
               :close-on-click-modal="false" :close-on-press-escape="!busy" :show-close="!busy" @closed="clearEditor">
        <div v-if="editor && settings">
            <p class="muted">{{ settings.name }}　{{ appid }}</p>
            <template v-if="editing">
                <h3>{{ editing.first_name }} / {{ editing.second_name }}</h3>
                <el-alert type="error" :closable="false" :title="editing.audit_reason || '请按审核要求补充资质'"></el-alert>
            </template>
            <el-cascader v-else v-model="path" :options="options" filterable placeholder="搜索或选择一级 / 二级类目"
                         :disabled="busy" @change="files = {}"></el-cascader>
            <template v-if="selected">
                <p v-if="selected.remark">{{ selected.remark }}</p>
                <p v-if="!selected.sensitive">此类目无需上传资质。</p>
                <template v-else>
                    <p class="warning" v-if="!permissions.upload">请联系管理员授予上传资质权限。</p>
                    <p class="warning" v-else-if="!materialsAvailable">微信未返回材料要求，请刷新或在微信后台核对。</p>
                    <p class="muted" v-else>按微信要求选择材料并上传 JPG、PNG 或 GIF 图片，建议每张不超过 2 MB。</p>
                    <div class="category-group" v-for="(group,i) in selected.groups" :key="i">
                        <b>资质材料 {{ i + 1 }}</b>
                        <div class="category-bar" v-for="(item,j) in group.inner_list" :key="j">
                            <div>{{ item.name }}
                                <a v-if="isExample(item.url)" :href="item.url" target="_blank" rel="noopener noreferrer">查看示例</a>
                            </div>
                            <div v-if="permissions.upload">
                                <el-button size="mini" v-if="files[item.name]" type="text" :disabled="busy"
                                           @click="$delete(files,item.name)">移除</el-button>
                                <el-upload action="" :show-file-list="false" :disabled="busy" accept="image/png,image/jpeg,image/gif"
                                           :http-request="request => uploadImage(request,item.name)">
                                    <el-button size="mini" :disabled="busy">{{ files[item.name] ? '已上传，替换' : '上传图片' }}</el-button>
                                </el-upload>
                            </div>
                        </div>
                    </div>
                </template>
            </template>
            <el-alert v-if="editorError" type="error" :title="editorError" :closable="false"></el-alert>
        </div>
        <div slot="footer">
            <el-button size="small" :disabled="busy" @click="editor=false">取消</el-button>
            <el-button size="small" type="primary" :loading="busy" :disabled="!canSubmit" @click="submitCategory">确认提交</el-button>
        </div>
    </el-dialog>

    <el-dialog title="按主体查类目" :visible.sync="reference" width="580px">
        <p class="muted">仅供参考。添加时请以当前小程序的可选类目为准。</p>
        <el-select v-model="subject" size="small" :disabled="busy" @change="loadReference">
            <el-option v-for="(name,i) in subjects" :key="i" :label="name" :value="i"></el-option>
        </el-select>
        <el-input size="small" v-model="keyword" placeholder="查找名称" clearable style="width: 46%"></el-input>
        <el-table :data="referenceRows" height="320" v-loading="busy" :empty-text="referenceError || '无匹配类目'">
            <el-table-column label="一级 / 二级类目" prop="label"></el-table-column>
            <el-table-column label="需要资质" width="95">
                <template slot-scope="{row}">{{ row.sensitive ? '是' : '否' }}</template>
            </el-table-column>
        </el-table>
    </el-dialog>
</div>
<style>
    .category-admin .category-bar,.category-admin .category-quota {display:flex;align-items:center;gap:12px;flex-wrap:wrap}
    .category-admin .category-bar {justify-content:space-between}
    .category-admin .category-quota {background:#f1f7ff;padding:16px;gap:32px;margin-bottom:16px}
    .category-admin .category-quota b,.category-admin a {color:#2174cc}
    .category-admin .muted {color:#687586}
    .category-admin .warning {color:#a96007}
    .category-admin .danger {color:#d84646}
    .category-admin .el-dialog {max-width:96%}
    .category-admin .el-cascader {width:100%}
    .category-admin .category-group {border:1px solid #e4e7ed;padding:14px;margin:12px 0}
    .category-admin .category-group .category-bar {margin-top:12px}
    .category-admin .category-group .category-bar>div:first-child {flex:1}
    .category-admin .category-group .category-bar>div:last-child {display:flex;gap:8px}
</style>
<script>
$(function () {
    const urls = {
        index: "{:api_url('/wechat/open.MiniProgramCategoryAdmin/index')}",
        add: "{:api_url('/wechat/open.MiniProgramCategoryAdmin/add')}",
        modify: "{:api_url('/wechat/open.MiniProgramCategoryAdmin/modify')}",
        delete: "{:api_url('/wechat/open.MiniProgramCategoryAdmin/delete')}",
        upload: "{:api_url('/wechat/open.MiniProgramCategoryAdmin/upload')}"
    }
    new Vue({
        el: '#app',
        data: {
            appid: new URLSearchParams(location.search).get('authorizer_appid'),
            busy: false, settings: null, error: '', editor: false, editorError: '',
            options: [], path: [], files: {}, editing: null, reference: false,
            subjects: ['个人','企业','政府','媒体','其他组织'], subject: 0,
            referenceList: [], referenceError: '', keyword: ''
        },
        computed: {
            rows() { return this.settings ? this.settings.categories : [] },
            permissions() { return this.settings ? this.settings.permissions : {} },
            limitReason() {
                if (!this.settings) return ''
                if (this.settings.quota <= 0) return '本周期添加次数已用尽'
                return this.rows.length >= this.settings.category_limit ? '已达到类目数量上限' : ''
            },
            selected() {
                const parent = this.options.find(item => item.value === this.path[0])
                return parent && parent.children.find(item => item.value === this.path[1])
            },
            materialsAvailable() {
                return this.selected.groups.some(group => group.inner_list && group.inner_list.length)
            },
            canSubmit() {
                return !!this.selected && (!this.selected.sensitive || Object.keys(this.files).length > 0)
            },
            referenceRows() {
                const rows = []
                this.referenceList.forEach(parent => parent.children.forEach(child => {
                    const label = parent.label + ' / ' + child.label
                    if (label.includes(this.keyword.trim())) rows.push({label, sensitive: child.sensitive})
                }))
                return rows
            }
        },
        mounted() { this.loadSettings() },
        methods: {
            isExample(url) { return /^https?:\/\//i.test(url) },
            async request(action, params) {
                const upload = action === 'upload'
                if (upload) params.append('authorizer_appid', this.appid)
                else params.authorizer_appid = this.appid
                let result
                try {
                    result = await $.ajax({
                        url: urls[action], type: action === 'index' ? 'GET' : 'POST',
                        data: params, dataType: 'json', timeout: 60000,
                        processData: !upload, contentType: upload ? false : 'application/x-www-form-urlencoded; charset=UTF-8'
                    })
                } catch (e) {
                    throw new Error('请求未确认，请先刷新核对结果')
                }
                if (!result.status) {
                    const code = result.data && result.data.errcode
                    const error = new Error((result.msg || '请求失败') + (code ? '（' + code + '）' : ''))
                    error.code = code
                    throw error
                }
                return result.data
            },
            async loadSettings(prefix = '') {
                this.busy = true
                this.error = ''
                try {
                    this.settings = await this.request('index', {_action: 'settings'})
                } catch (e) {
                    this.settings = null
                    this.error = prefix + e.message
                } finally { this.busy = false }
            },
            clearEditor() {
                this.files = {}
                this.path = []
                this.editing = null
                this.editorError = ''
            },
            async openEditor(row) {
                this.busy = true
                this.clearEditor()
                try {
                    this.options = await this.request('index', {_action: 'options'})
                    this.editing = row
                    if (row) {
                        this.path = [+row.first, +row.second]
                        if (!this.selected) throw new Error('当前可选范围中找不到此类目，请到微信后台核对')
                    } else {
                        this.options.forEach(parent => parent.children.forEach(child => {
                            this.$set(child, 'disabled', this.rows.some(r => +r.first === parent.value && +r.second === child.value))
                        }))
                    }
                    this.editor = true
                } catch (e) { this.$message.error(e.message) }
                finally { this.busy = false }
            },
            async uploadImage(request, name) {
                this.busy = true
                this.editorError = ''
                this.$delete(this.files, name)
                const form = new FormData()
                form.append('file', request.file)
                try {
                    const data = await this.request('upload', form)
                    this.$set(this.files, name, data.media_id)
                } catch (e) { this.editorError = e.message }
                finally { this.busy = false }
            },
            submitCategory() {
                if (!this.canSubmit || this.busy) return
                const materials = Object.keys(this.files).map(name => ({name, media_id: this.files[name]}))
                this.save(this.editing ? 'modify' : 'add', { first: this.path[0], second: this.path[1], materials })
            },
            async confirmDelete(row) {
                const text = this.settings.name + '（' + this.appid + '）将删除「' + row.first_name + ' / ' +
                    row.second_name + '」。重新添加受额度及资质要求限制。'
                try {
                    await this.$confirm(text, '确认删除类目？', {type: 'warning', confirmButtonText: '确认删除'})
                } catch (e) { return }
                this.save('delete', {first: row.first, second: row.second})
            },
            async save(action, params) {
                this.busy = true
                try {
                    await this.request(action, params)
                } catch (e) {
                    this.busy = false
                    if (this.editor && [40007,53311,53303].includes(e.code)) {
                        if (e.code === 40007) this.files = {}
                        this.editorError = e.message
                        return
                    }
                    this.editor = false
                    this.$message.error(e.message)
                    await this.loadSettings()
                    return
                }
                this.editor = false
                this.$message.success('已提交')
                await this.loadSettings('已提交，请仅重试刷新。')
            },
            showReference() {
                this.reference = true
                this.keyword = ''
                this.loadReference()
            },
            async loadReference() {
                this.busy = true
                this.referenceList = []
                this.referenceError = ''
                try {
                    this.referenceList = await this.request('index', {_action: 'reference', verify_type: this.subject})
                } catch (e) { this.referenceError = e.message }
                finally { this.busy = false }
            }
        }
    })
})
</script>
