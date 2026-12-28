<div>
    <div id="app" v-cloak>
        <el-card>
            <div slot="header" class="clearfix">
                <span>广告位设置</span>
            </div>
            <el-form :model="form" label-width="120px" size="small" style="max-width: 560px;">
                <el-form-item label="APPID">
                    <span>{{ form.authorizer_appid }}</span>
                </el-form-item>

                <el-form-item label="广告类型">
                    <el-select v-model="form.ad_slot" placeholder="请选择" @change="handleAdSlotChange">
                        <el-option
                                v-for="item in ad_slot_types"
                                :key="item.value"
                                :label="item.name"
                                :value="item.value">
                        </el-option>
                    </el-select>
                </el-form-item>
                <el-form-item label="广告名称">
                    <el-input v-model="form.name" placeholder="">
                    </el-input>
                </el-form-item>

                <el-form-item label="解锁激励时长" v-if="form.ad_slot === 'SLOT_ID_WEAPP_REWARD_VIDEO'">
                    <el-radio-group v-model="form.unlock_reward_duration">
                        <template v-for="item in unlock_reward_durations">
                            <el-radio :label="item.value">{{ item.name }}</el-radio>
                        </template>
                    </el-radio-group>
                    <p class="form-tip">视频播放达到指定解锁时长后，用户即可获得奖励并关闭。</p>
                </el-form-item>

                <template v-if="form.ad_slot === 'SLOT_ID_WEAPP_TEMPLATE'">
                    <el-form-item label="模板方式">
                        <el-radio-group v-model="form.tmpl_mode" @change="handleTmplModeChange">
                            <el-radio label="tmpl_id">自定义模板 (tmpl_id)</el-radio>
                            <el-radio label="tmpl_type">固定模板样式 (tmpl_type)</el-radio>
                        </el-radio-group>
                    </el-form-item>

                    <el-form-item label="模板ID" v-if="form.tmpl_mode === 'tmpl_id'">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <el-select
                                    v-model="form.tmpl_id"
                                    filterable
                                    clearable
                                    allow-create
                                    default-first-option
                                    :loading="tmplLoading"
                                    placeholder="请选择自定义模板（支持搜索或手动输入）"
                                    style="flex: 1;">
                                <el-option
                                        v-for="item in tmplList"
                                        :key="item.tmpl_id"
                                        :label="formatTmplLabel(item)"
                                        :value="item.tmpl_id">
                                    <span>{{ item.ad_unit_name || '未命名模板' }}</span>
                                    <span style="float: right; color: #8492a6; font-size: 12px; margin-left: 12px;">{{ item.tmpl_id }}</span>
                                </el-option>
                            </el-select>
                            <el-button
                                    size="small"
                                    :loading="tmplLoading"
                                    @click="loadTmplList(true)">刷新</el-button>
                        </div>
                        <p class="form-tip">自定义创建模板，可从服务商「变现专区-原生模板管理」中拉取选择。操作指引见：<a href="https://docs.qq.com/doc/DVlVCTmdKUFllcnpa" target="_blank">原生模板编辑能力指引</a></p>
                    </el-form-item>

                    <el-form-item label="模板样式" v-if="form.tmpl_mode === 'tmpl_type'">
                        <div style="margin-bottom: 10px;">
                            <el-radio-group v-model="tmplTypeCategory" size="mini" @change="handleTmplCategoryChange">
                                <el-radio-button label="all">全部 (13)</el-radio-button>
                                <el-radio-button label="vertical">竖版 (4)</el-radio-button>
                                <el-radio-button label="banner">横幅 (7)</el-radio-button>
                                <el-radio-button label="grid">格子 (2)</el-radio-button>
                            </el-radio-group>
                        </div>

                        <el-select
                                v-model="form.tmpl_type"
                                filterable
                                placeholder="请选择固定模板样式"
                                style="width: 100%;">
                            <template v-if="tmplTypeCategory === 'all'">
                                <el-option-group
                                        v-for="group in fixedTmplGroups"
                                        :key="group.key"
                                        :label="group.label">
                                    <el-option
                                            v-for="item in group.options"
                                            :key="item.value"
                                            :label="item.name + ' (' + item.value + ')'"
                                            :value="item.value">
                                        <span>{{ item.name }}</span>
                                        <span style="float: right; color: #8492a6; font-size: 12px;">{{ item.value }}</span>
                                    </el-option>
                                </el-option-group>
                            </template>
                            <template v-else>
                                <el-option
                                        v-for="item in filteredFixedTmplOptions"
                                        :key="item.value"
                                        :label="item.name + ' (' + item.value + ')'"
                                        :value="item.value">
                                    <span>{{ item.name }}</span>
                                    <span style="float: right; color: #8492a6; font-size: 12px;">{{ item.value }}</span>
                                </el-option>
                            </template>
                        </el-select>

                        <div class="tmpl-preview-box" v-if="currentFixedTmpl">
                            <div class="tmpl-preview-header">
                                <span class="tmpl-preview-title">{{ currentFixedTmpl.catLabel }} · {{ currentFixedTmpl.name }}</span>
                                <span class="tmpl-preview-badge">tmpl_type = {{ currentFixedTmpl.value }}</span>
                            </div>

                            <div class="tmpl-preview-stage">
                                <!-- 竖版上图下文 -->
                                <div v-if="currentFixedTmpl.layout === 'v-img-top'" class="wf-card wf-vertical">
                                    <div class="wf-img wf-img-tall">竖版主图</div>
                                    <div class="wf-row">
                                        <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                        <span class="wf-cta">查看</span>
                                    </div>
                                </div>
                                <!-- 竖版上文下图 -->
                                <div v-else-if="currentFixedTmpl.layout === 'v-text-top'" class="wf-card wf-vertical">
                                    <div class="wf-row">
                                        <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                        <span class="wf-cta">查看</span>
                                    </div>
                                    <div class="wf-img wf-img-tall">竖版主图</div>
                                </div>
                                <!-- 竖版上图下文叠加A -->
                                <div v-else-if="currentFixedTmpl.layout === 'v-overlay-a'" class="wf-card wf-vertical wf-overlay">
                                    <div class="wf-overlay-bg">竖版背景图</div>
                                    <div class="wf-overlay-bar">
                                        <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                    </div>
                                </div>
                                <!-- 竖版上图下文叠加B -->
                                <div v-else-if="currentFixedTmpl.layout === 'v-overlay-b'" class="wf-card wf-vertical wf-overlay wf-overlay-pad">
                                    <div class="wf-overlay-bg">竖版背景图</div>
                                    <div class="wf-overlay-float">
                                        <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                        <span class="wf-cta">查看</span>
                                    </div>
                                </div>
                                <!-- 横幅上图下文 -->
                                <div v-else-if="currentFixedTmpl.layout === 'b-img-top'" class="wf-card wf-banner">
                                    <div class="wf-img wf-img-wide">横幅主图</div>
                                    <div class="wf-row">
                                        <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                        <span class="wf-cta">查看</span>
                                    </div>
                                </div>
                                <!-- 横幅下图上文 -->
                                <div v-else-if="currentFixedTmpl.layout === 'b-text-top'" class="wf-card wf-banner">
                                    <div class="wf-row">
                                        <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                        <span class="wf-cta">查看</span>
                                    </div>
                                    <div class="wf-img wf-img-wide">横幅主图</div>
                                </div>
                                <!-- 横板上图下文叠加A -->
                                <div v-else-if="currentFixedTmpl.layout === 'b-overlay-a'" class="wf-card wf-banner wf-overlay wf-overlay-banner">
                                    <div class="wf-overlay-bg">横版背景图</div>
                                    <div class="wf-overlay-bar">
                                        <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                    </div>
                                </div>
                                <!-- 横板上图下文叠加B -->
                                <div v-else-if="currentFixedTmpl.layout === 'b-overlay-b'" class="wf-card wf-banner wf-overlay wf-overlay-banner wf-overlay-pad">
                                    <div class="wf-overlay-bg">横版背景图</div>
                                    <div class="wf-overlay-float">
                                        <span class="wf-avatar"></span>
                                        <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                        <span class="wf-cta">查看</span>
                                    </div>
                                </div>
                                <!-- 横幅左图右文 -->
                                <div v-else-if="currentFixedTmpl.layout === 'b-left-img'" class="wf-card wf-banner wf-row">
                                    <div class="wf-img wf-img-thumb">左图</div>
                                    <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                    <span class="wf-cta">查看</span>
                                </div>
                                <!-- 横幅右图左文 -->
                                <div v-else-if="currentFixedTmpl.layout === 'b-right-img'" class="wf-card wf-banner wf-row">
                                    <div class="wf-lines"><span class="wf-line-lg"></span><span class="wf-line-sm"></span></div>
                                    <div class="wf-img wf-img-thumb">右图</div>
                                </div>
                                <!-- 横幅单图 -->
                                <div v-else-if="currentFixedTmpl.layout === 'b-single-img'" class="wf-card wf-banner">
                                    <div class="wf-img wf-img-single">纯横幅单图广告</div>
                                </div>
                                <!-- 单格子无动画 -->
                                <div v-else-if="currentFixedTmpl.layout === 'g-single'" class="wf-card wf-grid-single">
                                    <div class="wf-grid-icon">图标</div>
                                    <span class="wf-line-sm" style="width: 36px;"></span>
                                </div>
                                <!-- 多格子无轮播 -->
                                <div v-else class="wf-card wf-banner wf-grid-multi">
                                    <div class="wf-grid-cell" v-for="n in 4" :key="n">
                                        <div class="wf-grid-icon-sm">格{{ n }}</div>
                                        <span class="wf-line-sm" style="width: 28px;"></span>
                                    </div>
                                </div>
                            </div>

                            <p class="tmpl-preview-desc">{{ currentFixedTmpl.desc }}</p>
                        </div>
                    </el-form-item>
                </template>

                <!--操作区域-->
                <el-form-item label="" style="margin-top: 10px;padding-top: 10px;">
                    <el-button
                            type="primary"
                            size="mini"
                            :loading="submitting"
                            :disabled="submitting"
                            @click="handleSubmit">
                        {{ submitting ? '提交中...' : '确认' }}
                    </el-button>
                </el-form-item>
            </el-form>
        </el-card>
    </div>
</div>

<style>
    p {
        margin: 0;
    }

    .form-tip {
        font-size: 13px;
        color: #909399;
        line-height: 1.5;
        margin-top: 6px;
    }

    .tmpl-preview-box {
        margin-top: 10px;
        padding: 12px;
        border: 1px solid #ebeef5;
        border-radius: 6px;
        background-color: #f9fafc;
    }

    .tmpl-preview-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .tmpl-preview-title {
        font-size: 13px;
        font-weight: 600;
        color: #303133;
    }

    .tmpl-preview-badge {
        font-size: 12px;
        font-family: Menlo, Monaco, Consolas, monospace;
        color: #409eff;
        background-color: #ecf5ff;
        border: 1px solid #d9ecff;
        border-radius: 4px;
        padding: 1px 8px;
        line-height: 18px;
    }

    .tmpl-preview-stage {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 8px 0;
    }

    .tmpl-preview-desc {
        margin-top: 8px;
        font-size: 12px;
        color: #909399;
        line-height: 1.5;
    }

    .wf-card {
        background: #ffffff;
        border: 1px solid #dcdfe6;
        border-radius: 6px;
        padding: 8px;
        box-sizing: border-box;
    }

    .wf-vertical {
        width: 170px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .wf-banner {
        width: 280px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .wf-img {
        background: #eef2f7;
        border: 1px dashed #c0c4cc;
        border-radius: 4px;
        color: #909399;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .wf-img-tall {
        height: 84px;
        width: 100%;
    }

    .wf-img-wide {
        height: 58px;
        width: 100%;
    }

    .wf-img-single {
        height: 74px;
        width: 100%;
    }

    .wf-img-thumb {
        width: 78px;
        height: 52px;
        flex-shrink: 0;
    }

    .wf-row {
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 8px;
    }

    .wf-lines {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .wf-line-lg {
        display: block;
        height: 8px;
        width: 82%;
        border-radius: 3px;
        background: #cfd6e1;
    }

    .wf-line-sm {
        display: block;
        height: 6px;
        width: 55%;
        border-radius: 3px;
        background: #e4e7ed;
    }

    .wf-cta {
        flex-shrink: 0;
        font-size: 11px;
        line-height: 18px;
        padding: 0 7px;
        border-radius: 3px;
        background: #409eff;
        color: #ffffff;
    }

    .wf-overlay {
        position: relative;
        height: 116px;
        padding: 0;
        background: #eef2f7;
        overflow: hidden;
        justify-content: flex-end;
    }

    .wf-overlay-banner {
        height: 92px;
    }

    .wf-overlay-pad {
        padding: 8px;
    }

    .wf-overlay-bg {
        position: absolute;
        top: 0;
        right: 0;
        bottom: 26px;
        left: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        color: #909399;
    }

    .wf-overlay-bar {
        position: relative;
        background: rgba(255, 255, 255, 0.92);
        border-top: 1px solid #ebeef5;
        padding: 7px 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .wf-overlay-float {
        position: relative;
        background: #ffffff;
        border: 1px solid #dcdfe6;
        border-radius: 4px;
        padding: 6px 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .wf-avatar {
        width: 18px;
        height: 18px;
        border-radius: 4px;
        background: #d9ecff;
        border: 1px solid #b3d8ff;
        flex-shrink: 0;
    }

    .wf-grid-single {
        width: 88px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        padding: 10px 8px;
    }

    .wf-grid-icon {
        width: 44px;
        height: 44px;
        border-radius: 8px;
        background: #eef2f7;
        border: 1px dashed #c0c4cc;
        color: #909399;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .wf-grid-multi {
        flex-direction: row;
        justify-content: space-between;
        padding: 10px;
    }

    .wf-grid-cell {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
    }

    .wf-grid-icon-sm {
        width: 40px;
        height: 40px;
        border-radius: 6px;
        background: #eef2f7;
        border: 1px dashed #c0c4cc;
        color: #909399;
        font-size: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>

<script>
    $(document).ready(function () {
        new Vue({
            el: "#app",
            data: {
                submitting: false,
                tmplLoading: false,
                tmplLoaded: false,
                tmplList: [],
                tmplTypeCategory: 'all',
                fixedTmplOptions: [
                    {value: 6, name: '竖版上图下文', cat: 'vertical', catLabel: '竖版', layout: 'v-img-top', desc: '上方展示大图素材，下方展示标题文案与按钮，适合信息流与详情页。'},
                    {value: 7, name: '竖版上文下图', cat: 'vertical', catLabel: '竖版', layout: 'v-text-top', desc: '上方展示标题文案，下方展示竖版大图素材，阅读引导自然。'},
                    {value: 12, name: '竖版上图下文叠加A', cat: 'vertical', catLabel: '竖版', layout: 'v-overlay-a', desc: '竖版大图卡片，底部叠加半透明标题栏（样式 A）。'},
                    {value: 13, name: '竖版上图下文叠加B', cat: 'vertical', catLabel: '竖版', layout: 'v-overlay-b', desc: '竖版大图卡片，底部叠加悬浮信息卡片与操作按钮（样式 B）。'},
                    {value: 2, name: '横幅上图下文', cat: 'banner', catLabel: '横幅', layout: 'b-img-top', desc: '宽屏横幅比例，上方横图、下方文案与按钮，适合替代原 Banner 广告。'},
                    {value: 3, name: '横幅下图上文', cat: 'banner', catLabel: '横幅', layout: 'b-text-top', desc: '宽屏横幅比例，上方标题文案、下方横图素材。'},
                    {value: 4, name: '横板上图下文叠加A', cat: 'banner', catLabel: '横幅', layout: 'b-overlay-a', desc: '横版大图卡片，底部叠加简洁标题栏（样式 A）。'},
                    {value: 11, name: '横板上图下文叠加B', cat: 'banner', catLabel: '横幅', layout: 'b-overlay-b', desc: '横版大图卡片，底部叠加品牌图标与按钮条（样式 B）。'},
                    {value: 9, name: '横幅左图右文', cat: 'banner', catLabel: '横幅', layout: 'b-left-img', desc: '紧凑列表卡片：左侧缩略图，右侧标题与按钮，适合列表页嵌入。'},
                    {value: 10, name: '横幅右图左文', cat: 'banner', catLabel: '横幅', layout: 'b-right-img', desc: '紧凑列表卡片：左侧标题说明，右侧缩略图。'},
                    {value: 20, name: '横幅单图', cat: 'banner', catLabel: '横幅', layout: 'b-single-img', desc: '纯横幅单图展示，无额外文字区，视觉干扰最小。'},
                    {value: 100001, name: '单格子无动画', cat: 'grid', catLabel: '格子', layout: 'g-single', desc: '单个方形图标格子位，适合工具栏、悬浮入口或宫格导航旁。'},
                    {value: 100003, name: '多格子无轮播', cat: 'grid', catLabel: '格子', layout: 'g-multi', desc: '一排多个方形图标格子位，适合首页金刚区或推荐栏。'}
                ],
                form: {
                    authorizer_appid: '',
                    ad_slot: '',
                    name: '',
                    unlock_reward_duration: 30,
                    tmpl_mode: 'tmpl_id',
                    tmpl_id: '',
                    tmpl_type: 6
                },
                itemList: [],
                ad_slot_types: [
                    {name: 'Banner(已下线)', value: 'SLOT_ID_WEAPP_BANNER'},
                    {name: '激励视频', value: 'SLOT_ID_WEAPP_REWARD_VIDEO'},
                    {name: '插屏广告', value: 'SLOT_ID_WEAPP_INTERSTITIAL'},
                    {name: '视频广告(已下线)', value: 'SLOT_ID_WEAPP_VIDEO_FEEDS'},
                    {name: '视频贴片广告', value: 'SLOT_ID_WEAPP_VIDEO_BEGIN'},
                    {name: '模板广告', value: 'SLOT_ID_WEAPP_TEMPLATE'},
                ],
                unlock_reward_durations: [
                    {name: '15秒', value: 15},
                    {name: '30秒', value: 30},
                ]
            },
            computed: {
                fixedTmplGroups: function () {
                    var groups = [
                        {key: 'vertical', label: '竖版样式', options: []},
                        {key: 'banner', label: '横幅样式', options: []},
                        {key: 'grid', label: '格子样式', options: []}
                    ];
                    var groupMap = {
                        vertical: groups[0],
                        banner: groups[1],
                        grid: groups[2]
                    };
                    for (var i = 0; i < this.fixedTmplOptions.length; i++) {
                        var opt = this.fixedTmplOptions[i];
                        if (groupMap[opt.cat]) {
                            groupMap[opt.cat].options.push(opt);
                        }
                    }
                    return groups;
                },
                filteredFixedTmplOptions: function () {
                    var cat = this.tmplTypeCategory;
                    if (cat === 'all') {
                        return this.fixedTmplOptions;
                    }
                    return this.fixedTmplOptions.filter(function (item) {
                        return item.cat === cat;
                    });
                },
                currentFixedTmpl: function () {
                    var val = parseInt(this.form.tmpl_type, 10);
                    for (var i = 0; i < this.fixedTmplOptions.length; i++) {
                        if (this.fixedTmplOptions[i].value === val) {
                            return this.fixedTmplOptions[i];
                        }
                    }
                    return this.fixedTmplOptions[0] || null;
                }
            },
            mounted: function () {
                this.form.authorizer_appid = this.getUrlQuery('authorizer_appid');
            },
            methods: {
                formatTmplLabel: function (item) {
                    if (item.ad_unit_name) {
                        return item.ad_unit_name + ' (' + item.tmpl_id + ')';
                    }
                    return item.tmpl_id;
                },
                handleAdSlotChange: function (val) {
                    if (val === 'SLOT_ID_WEAPP_TEMPLATE' && this.form.tmpl_mode === 'tmpl_id' && !this.tmplLoaded) {
                        this.loadTmplList(false);
                    }
                },
                handleTmplModeChange: function (mode) {
                    if (mode === 'tmpl_id' && !this.tmplLoaded) {
                        this.loadTmplList(false);
                    }
                },
                handleTmplCategoryChange: function () {
                    var list = this.filteredFixedTmplOptions;
                    var currentVal = parseInt(this.form.tmpl_type, 10);
                    var exists = list.some(function (item) {
                        return item.value === currentVal;
                    });
                    if (!exists && list.length > 0) {
                        this.form.tmpl_type = list[0].value;
                    }
                },
                loadTmplList: function (force) {
                    if (this.tmplLoading) {
                        return;
                    }
                    if (!force && this.tmplLoaded) {
                        return;
                    }
                    if (!this.form.authorizer_appid) {
                        layer.msg('缺少 authorizer_appid');
                        return;
                    }
                    var that = this;
                    this.tmplLoading = true;
                    $.ajax({
                        url: "/wechat/open.PublisherAgencyAdmin/addOrEditAdUnit",
                        type: 'GET',
                        data: {
                            _action: 'getTmplList',
                            authorizer_appid: this.form.authorizer_appid
                        },
                        dataType: 'json',
                        success: function (res) {
                            that.tmplLoading = false;
                            if (res && res.status) {
                                that.tmplList = (res.data && Array.isArray(res.data.list)) ? res.data.list : [];
                                that.tmplLoaded = true;
                                if (that.tmplList.length === 0) {
                                    layer.msg('未查询到服务商自定义模板');
                                }
                            } else {
                                layer.msg((res && res.msg) ? res.msg : '获取模板列表失败');
                            }
                        },
                        error: function () {
                            that.tmplLoading = false;
                            layer.msg('获取模板列表失败，请稍后重试');
                        }
                    });
                },
                handleSubmit: function () {
                    if (this.submitting) {
                        return;
                    }
                    var adSlot = (this.form.ad_slot || '').trim();
                    var name = (this.form.name || '').trim();
                    var unlockRewardDuration = parseInt(this.form.unlock_reward_duration, 10) || 0;
                    var tmplMode = this.form.tmpl_mode || 'tmpl_id';
                    var tmplId = (this.form.tmpl_id || '').trim();
                    var tmplType = parseInt(this.form.tmpl_type, 10) || 0;

                    if (!adSlot) {
                        layer.msg('请选择广告类型');
                        return;
                    }
                    if (!name) {
                        layer.msg('请输入广告名称');
                        return;
                    }
                    if (adSlot === 'SLOT_ID_WEAPP_REWARD_VIDEO' && [15, 30].indexOf(unlockRewardDuration) === -1) {
                        layer.msg('请选择解锁激励时长');
                        return;
                    }
                    if (adSlot === 'SLOT_ID_WEAPP_TEMPLATE') {
                        if (tmplMode === 'tmpl_id' && !tmplId) {
                            layer.msg('请选择模板ID');
                            return;
                        }
                        if (tmplMode === 'tmpl_type' && !tmplType) {
                            layer.msg('请选择固定模板样式');
                            return;
                        }
                    }

                    var data = {
                        _action: 'submit',
                        authorizer_appid: this.form.authorizer_appid,
                        ad_slot: adSlot,
                        name: name
                    };
                    if (adSlot === 'SLOT_ID_WEAPP_REWARD_VIDEO') {
                        data.unlock_reward_duration = unlockRewardDuration;
                    }
                    if (adSlot === 'SLOT_ID_WEAPP_TEMPLATE') {
                        data.tmpl_mode = tmplMode;
                        if (tmplMode === 'tmpl_type') {
                            data.tmpl_type = tmplType;
                        } else {
                            data.tmpl_id = tmplId;
                        }
                    }

                    var that = this;
                    this.submitting = true;
                    $.ajax({
                        url: "/wechat/open.PublisherAgencyAdmin/addOrEditAdUnit",
                        type: 'POST',
                        data: data,
                        dataType: 'json',
                        success: function (res) {
                            if (res && res.status) {
                                layer.msg(res.msg || '操作成功', {time: 800}, function () {
                                    if (window.parent && window.parent !== window && window.parent.layer) {
                                        var index = window.parent.layer.getFrameIndex(window.name);
                                        if (index !== undefined) {
                                            window.parent.layer.close(index);
                                        } else {
                                            window.parent.layer.closeAll('iframe');
                                        }
                                    } else {
                                        that.submitting = false;
                                    }
                                });
                            } else {
                                that.submitting = false;
                                layer.msg((res && res.msg) ? res.msg : '操作失败');
                            }
                        },
                        error: function () {
                            that.submitting = false;
                            layer.msg('请求失败，请稍后重试');
                        }
                    });
                },

            }
        })
    });
</script>