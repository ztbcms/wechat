<style>
    .biz-event-input .el-input-group__append {
        background: #ecf5ff;
        border-color: #b3d8ff;
        color: #409eff;
    }
    .biz-event-dialog .el-dialog__body { padding: 0; }
    .biz-event-options { max-height: 60vh; overflow-y: auto; }
    .biz-event-row {
        display: grid;
        grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr) 36px;
        gap: 10px;
        padding: 10px 20px;
        border-bottom: 1px solid #ebeef5;
        overflow-wrap: anywhere;
    }
    button.biz-event-row {
        width: 100%;
        text-align: left;
        background: white;
        border: 0;
        border-bottom: 1px solid #ebeef5;
        font: inherit;
        color: #606266;
        cursor: pointer;
    }
    button.biz-event-row:hover, button.biz-event-row:focus { background: #ecf5ff; }
    .biz-event-group { padding: 8px 20px; background: #f5f7fa; font-weight: bold; }
</style>
<div id="app" v-cloak>
    <el-card>
        <div slot="header" class="clearfix">
            <span>消息与事件推送日志</span>
        </div>
        <div style="margin-bottom: 20px;">
            <el-alert
                    style="margin-bottom: 15px;"
                    title=""
                    type="info"
                    :closable="false">
                <p style="font-weight: bold">授权事件URL配置： /wechat/open/wxcallback_biz/appid/$APPID$</p>
                <p style="font-weight: bold;font-size: 12px">参考：
                    <a style="font-size: 12px;text-decoration: none;color: #606266;"
                       href="https://developers.weixin.qq.com/doc/offiaccount/Message_Management/Receiving_standard_messages.html">
                        微信公众号-接收普通消息
                    </a>
                    ，
                    <a style="font-size: 12px;text-decoration: none;color: #606266;"
                       href="https://developers.weixin.qq.com/doc/offiaccount/Message_Management/Receiving_event_pushes.html">
                        微信公众号-接收事件推送
                    </a>
                </p>
            </el-alert>
            <div class="filter-container" style="margin-top: 15px;">
                <el-form :inline="true" :model="searchForm" size="small">
                    <el-form-item label="事件时间">
                        <el-date-picker
                                v-model="searchForm.create_time"
                                type="daterange"
                                range-separator="至"
                                start-placeholder="开始日期"
                                end-placeholder="结束日期"
                                value-format="yyyy-MM-dd"
                        >
                        </el-date-picker>
                    </el-form-item>
                    <el-form-item label="Event">
                        <el-input class="biz-event-input" v-model="searchForm.event" clearable placeholder="请输入 Event" style="width: 300px">
                            <el-button slot="append" @click="eventDialogVisible = true">选择事件</el-button>
                        </el-input>
                    </el-form-item>
                    <el-form-item label="">
                        <el-button type="primary" @click="search">查询</el-button>
                    </el-form-item>
                </el-form>
            </div>
        </div>
        <el-table
                :data="lists"
                highlight-current-row
                style="width: 100%">
            <el-table-column
                    prop="create_time"
                    label="事件时间"
                    width="180">
            </el-table-column>
            <el-table-column
                    prop="authorizer_appid"
                    label="授权账号 APPID"
                    width="180">
            </el-table-column>
            <el-table-column
                    prop="msg_type"
                    label="MsgType"
                    width="180">
            </el-table-column>
            <el-table-column
                    prop="event"
                    label="Event"
                    width="180">
            </el-table-column>
            <el-table-column
                    prop="body"
                    label="推送内容"
                    min-width="200">
                <template slot-scope="scope">
                    <span>{{ scope.row.body }}</span>
                </template>
            </el-table-column>
        </el-table>
        <div style="margin-top: 20px">
            <el-pagination
                    background
                    @current-change="currentPageChange"
                    layout="prev, pager, next, total"
                    :current-page="currentPage"
                    :page-size="pageSize"
                    :total="totalCount">
            </el-pagination>
        </div>
    </el-card>
    <el-dialog title="选择事件" :visible.sync="eventDialogVisible" custom-class="biz-event-dialog"
               width="min(650px, 94vw)" top="6vh" destroy-on-close>
        <div class="biz-event-row" style="color: #909399; font-weight: bold">
            <span>Event 值</span><span>事件说明</span><span>操作</span>
        </div>
        <div class="biz-event-options">
            <div v-for="group in eventGroups" :key="group.title">
                <div class="biz-event-group">{{ group.title }}</div>
                <button type="button" class="biz-event-row" v-for="(label, value) in group.events"
                        :key="value" @click="selectEvent(value)">
                    <code>{{ value }}</code>
                    <span>{{ label }}</span>
                    <span style="color: #409eff">选择</span>
                </button>
            </div>
        </div>
        <div slot="footer">
            <span style="float: left; line-height: 32px; color: #909399">选择后仅回填，点击「查询」生效。</span>
            <el-button size="small" @click="eventDialogVisible = false">取消</el-button>
        </div>
    </el-dialog>
</div>
<script>
    $(function () {
        new Vue({
            el: "#app",
            data: {
                searchForm: {
                    create_time: [],
                    event: '',
                },
                appliedFilters: {},
                eventDialogVisible: false,
                eventGroups: [
                    {
                        title: '公众号 · 基础事件',
                        events: {
                            subscribe: '用户关注',
                            unsubscribe: '取消关注',
                            SCAN: '已关注用户扫码',
                            LOCATION: '上报地理位置'
                        }
                    },
                    {
                        title: '公众号 · 自定义菜单',
                        events: {
                            CLICK: '点击菜单拉取消息',
                            VIEW: '点击菜单打开网页',
                            view_miniprogram: '跳转小程序'
                        }
                    },
                    {
                        title: '小程序 · 审核',
                        events: {
                            weapp_audit_success: '代码审核通过',
                            weapp_audit_fail: '代码审核未通过',
                            weapp_audit_delay: '代码审核延后',
                            wxa_category_audit: '类目审核结果'
                        }
                    },
                    {
                        title: '小程序 · 虚拟支付',
                        events: {
                            xpay_goods_deliver_notify: '发货通知',
                            xpay_refund_notify: '退款结果通知'
                        }
                    }
                ],
                lists: [],
                totalCount: 0,
                pageSize: 10,
                currentPage: 1,
            },
            mounted: function () {
                const today = '{$today}';
                this.searchForm.create_time = [today, today];
                this.search();
            },
            methods: {
                selectEvent: function (value) {
                    this.searchForm.event = value;
                    this.eventDialogVisible = false;
                },

                search: function () {
                    const filters = {};
                    const range = this.searchForm.create_time;
                    if (range && range.length) {
                        filters.create_time = range.slice();
                    }
                    const event = this.searchForm.event.trim();
                    if (event) {
                        filters.event = event;
                    }
                    this.getList(1, filters);
                },

                // 翻页沿用上次成功查询的条件，避免提前应用尚未提交的输入。
                getList: function (page, filters) {
                    const that = this;
                    const data = Object.assign({page: page, _action: 'getList'}, filters);
                    this.httpGet("/wechat/open.WxcallbackAdmin/biz", data, function (res) {
                        if (!res.status) {
                            that.$message.error(res.msg);
                            return;
                        }
                        that.appliedFilters = filters;
                        that.lists = res.data.items
                        that.totalCount = res.data.total_items
                        that.currentPage = res.data.page
                        that.pageSize = res.data.limit
                    })
                },
                currentPageChange: function (e) {
                    this.getList(e, this.appliedFilters);
                },
            }
        });
    })
</script>
