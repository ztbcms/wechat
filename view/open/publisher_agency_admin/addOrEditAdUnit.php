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

                <el-form-item label="广告时长" v-if="form.ad_slot === 'SLOT_ID_WEAPP_REWARD_VIDEO'">
                    <el-radio-group v-model="form.video_range">
                        <template v-for="item in video_range">
                            <el-radio :label="item.value">{{ item.name }}</el-radio>
                        </template>
                    </el-radio-group>
                    <p style="font-size: 14px;color: gray">视频完播后，用户即可获得奖励并关闭。</p>
                </el-form-item>

                <el-form-item label="模板ID" v-if="form.ad_slot === 'SLOT_ID_WEAPP_TEMPLATE'">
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
                    <p style="font-size: 14px;color: gray">自定义创建模板，可从服务商「变现专区-原生模板管理」中拉取选择。操作指引见：<a href="https://docs.qq.com/doc/DVlVCTmdKUFllcnpa" target="_blank">原生模板编辑能力指引</a></p>
                </el-form-item>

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
                form: {
                    authorizer_appid: '',
                    ad_slot: '',
                    name: '',
                    video_range: '6-15',
                    tmpl_id: ''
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
                video_range: [
                    {name: '6-15秒', value: '6-15'},
                    {name: '6-30秒', value: '6-30'},
                    {name: '6-60秒', value: '6-60'},
                    {name: '6-不限', value: '6-86400'},
                ]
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
                    if (val === 'SLOT_ID_WEAPP_TEMPLATE' && !this.tmplLoaded) {
                        this.loadTmplList(false);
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
                    var tmplId = (this.form.tmpl_id || '').trim();

                    if (!adSlot) {
                        layer.msg('请选择广告类型');
                        return;
                    }
                    if (!name) {
                        layer.msg('请输入广告名称');
                        return;
                    }
                    if (adSlot === 'SLOT_ID_WEAPP_REWARD_VIDEO' && !this.form.video_range) {
                        layer.msg('请选择广告时长');
                        return;
                    }
                    if (adSlot === 'SLOT_ID_WEAPP_TEMPLATE' && !tmplId) {
                        layer.msg('请选择模板ID');
                        return;
                    }

                    var data = {
                        _action: 'submit',
                        authorizer_appid: this.form.authorizer_appid,
                        ad_slot: adSlot,
                        name: name
                    };
                    if (adSlot === 'SLOT_ID_WEAPP_REWARD_VIDEO') {
                        data.video_range = this.form.video_range;
                    }
                    if (adSlot === 'SLOT_ID_WEAPP_TEMPLATE') {
                        data.tmpl_id = tmplId;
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