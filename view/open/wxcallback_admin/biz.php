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
</div>
<script>
    $(function () {
        new Vue({
            el: "#app",
            data: {
                searchForm: {
                    create_time: [],
                },
                lists: [],
                totalCount: 0,
                pageSize: 10,
                currentPage: 1,
            },
            mounted: function () {
                const today = '{$today}';
                this.searchForm.create_time = [today, today];
                this.getList();
            },
            methods: {
                // 搜索
                search: function () {
                    this.currentPage = 1;
                    this.getList();
                },

                getList: function () {
                    var that = this
                    var data = {
                        page: this.currentPage,
                        _action: 'getList',
                    }
                    if (this.searchForm.create_time && this.searchForm.create_time.length) {
                        data.create_time = this.searchForm.create_time;
                    }
                    this.httpGet("/wechat/open.WxcallbackAdmin/biz", data, function (res) {
                        if (!res.status) {
                            that.$message.error(res.msg);
                            return;
                        }
                        that.lists = res.data.items
                        that.totalCount = res.data.total_items
                        that.currentPage = res.data.page
                        that.pageSize = res.data.limit
                    })
                },
                currentPageChange: function (e) {
                    this.currentPage = e;
                    this.getList();
                },
            }
        });
    })
</script>
