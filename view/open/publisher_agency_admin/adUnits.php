<div id="app" v-cloak>

    <el-card>
        <div slot="header" class="clearfix">
            <span>小程序广告位</span>
        </div>
        <div>
            <el-button type="primary" size="mini" @click="handleAddAdUnit">添加广告位</el-button>
        </div>
        <el-tabs v-model="searchForm.ad_slot" @tab-click="handleSwitchAdSlot">
            <el-tab-pane label="封面广告" name="SLOT_ID_WEAPP_COVER"></el-tab-pane>
            <el-tab-pane label="Banner" name="SLOT_ID_WEAPP_BANNER"></el-tab-pane>
            <el-tab-pane label="激励视频" name="SLOT_ID_WEAPP_REWARD_VIDEO"></el-tab-pane>
            <el-tab-pane label="插屏广告" name="SLOT_ID_WEAPP_INTERSTITIAL"></el-tab-pane>
            <el-tab-pane label="视频广告" name="SLOT_ID_WEAPP_VIDEO_FEEDS"></el-tab-pane>
            <el-tab-pane label="视频贴片广告" name="SLOT_ID_WEAPP_VIDEO_BEGIN"></el-tab-pane>
            <el-tab-pane label="模板广告" name="SLOT_ID_WEAPP_TEMPLATE"></el-tab-pane>
        </el-tabs>
        <!--封面广告 S-->
        <template v-if="searchForm.ad_slot == 'SLOT_ID_WEAPP_COVER'">
            <div class="cover-status-bar">
                <div class="cover-status-left">
                    <span class="cover-status-label">当前状态：</span>
                    <template v-if="coverAdposStatus.status == 1">
                        <el-tag type="success" size="small">开启中</el-tag>
                    </template>
                    <!--PS.0表示未设置过，默认关闭-->
                    <template v-if="coverAdposStatus.status == 4 || coverAdposStatus.status == 0">
                        <el-tag type="info" size="small">关闭中</el-tag>
                    </template>
                </div>
                <div>
                    <el-button
                            v-if="coverAdposStatus.status == 1"
                            size="mini"
                            @click="handleSetCoverAdposStatus(4)">关闭封面广告</el-button>
                    <el-button
                            v-if="coverAdposStatus.status == 4 || coverAdposStatus.status == 0"
                            type="primary"
                            size="mini"
                            @click="handleSetCoverAdposStatus(1)">开启封面广告</el-button>
                </div>
            </div>

            <!-- 封面广告关闭态锁定提示 -->
            <el-alert
                    v-if="coverAdposStatus.status != 1"
                    title="封面广告当前处于关闭状态，无法设置场景值"
                    description="请先开启封面广告，开启后系统将自动拉取当前生效的场景值列表供配置。"
                    type="warning"
                    show-icon
                    :closable="false"
                    style="margin-top: 12px;">
            </el-alert>

            <!-- 封面广告开启态：场景值配置面板 -->
            <div v-else class="cover-scene-panel">
                <div class="cover-scene-header">
                    <div class="cover-scene-title-wrap">
                        <span class="cover-scene-title">展示场景值设置</span>
                        <el-tag size="mini" type="info">已选 {{ coverSelectedScenes.length }} / {{ allCoverSceneIds.length }}</el-tag>
                        <el-tag v-if="isCoverSceneDirty" size="mini" type="warning">有未保存修改</el-tag>
                    </div>
                    <div class="cover-scene-presets">
                        <el-button size="mini" @click="applyCoverScenePreset('all')">全选 ({{ allCoverSceneIds.length }})</el-button>
                        <el-button size="mini" @click="applyCoverScenePreset('exclude_scan_pay')">排除扫码与支付</el-button>
                        <el-button size="mini" @click="applyCoverScenePreset('legacy33')">官方旧默认 (33)</el-button>
                        <el-button size="mini" @click="applyCoverScenePreset('none')">清空</el-button>
                    </div>
                </div>

                <div class="cover-scene-toolbar">
                    <el-input
                            v-model="coverSceneKeyword"
                            size="small"
                            clearable
                            placeholder="搜索场景值编号或中文说明，如：1047、扫码、公众号、视频号、支付..."
                            style="flex: 1; min-width: 220px;">
                    </el-input>
                    <div class="cover-scene-toolbar-actions">
                        <el-checkbox v-model="coverSceneOnlySelected">仅看已选</el-checkbox>
                        <el-button size="mini" @click="toggleAllCoverSceneGroups">{{ anyCoverGroupExpanded ? '全部折叠' : '全部展开' }}</el-button>
                        <el-button size="mini" :loading="coverSceneLoading" @click="getCoverAdposScene">重新拉取</el-button>
                    </div>
                </div>

                <div class="cover-scene-groups" v-if="visibleCoverSceneGroups.length > 0">
                    <div class="cover-scene-group" v-for="group in visibleCoverSceneGroups" :key="group.key">
                        <div class="cover-scene-group-head">
                            <div class="cover-scene-group-left">
                                <el-checkbox
                                        :value="group.allSelected"
                                        :indeterminate="group.indeterminate"
                                        @change="handleToggleCoverGroupSelect(group.key, $event)">
                                </el-checkbox>
                                <span class="cover-scene-group-name" @click="toggleCoverSceneGroup(group.key)">{{ group.label }}</span>
                                <span class="cover-scene-group-count">{{ group.selectedCount }} / {{ group.totalCount }}</span>
                                <span class="cover-scene-group-hint" @click="toggleCoverSceneGroup(group.key)">· {{ group.hint }}</span>
                            </div>
                            <el-button type="text" size="mini" @click="toggleCoverSceneGroup(group.key)">
                                {{ group.isOpen ? '收起 ▲' : '展开 ▼' }}
                            </el-button>
                        </div>
                        <div class="cover-scene-grid" v-if="group.isOpen">
                            <div
                                    v-for="item in group.matchedItems"
                                    :key="item.id"
                                    :class="['cover-scene-item', isCoverSceneSelected(item.id) ? 'is-checked' : '']"
                                    @click="toggleCoverSceneItem(item.id)">
                                <el-checkbox
                                        :value="isCoverSceneSelected(item.id)"
                                        @click.native.stop
                                        @change="setCoverSceneItem(item.id, $event)">
                                </el-checkbox>
                                <div class="cover-scene-item-text">
                                    <span class="cover-scene-id">{{ item.id }}</span>
                                    <span class="cover-scene-desc">{{ item.desc }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="cover-scene-empty">未找到匹配的场景值</div>

                <div class="cover-scene-footer">
                    <div>
                        <el-button
                                type="primary"
                                size="small"
                                :loading="coverSceneSaving"
                                :disabled="coverSceneSaving"
                                @click="handleSaveCoverAdposScene">
                            {{ coverSceneSaving ? '保存中...' : '保存场景设置' }}
                        </el-button>
                        <el-button
                                size="small"
                                :disabled="!isCoverSceneDirty || coverSceneSaving"
                                @click="handleRevertCoverAdposScene">还原修改</el-button>
                    </div>
                    <span class="cover-scene-tip">提示：新开通流量主需 1 小时后才可调用场景值设置（ErrorCode: 2068）</span>
                </div>
            </div>
        </template>
        <!--封面广告 E-->
        <!--非封面广告 S-->
        <template v-else>
            <el-table
                    :data="lists"
                    highlight-current-row
                    style="width: 100%">
                <el-table-column
                        label="广告单元名称"
                        min-width="120">
                    <template slot-scope="props">
                        <p style="font-size: 15px;">{{ props.row.ad_unit_name }}</p>
                    </template>
                </el-table-column>
                <el-table-column
                        prop="ad_unit_id"
                        label="广告单元ID"
                        min-width="80">
                    <template slot-scope="props">
                        <p style="font-size: 15px;">{{ props.row.ad_unit_id }}</p>
                        <el-button type="text" @click="handleCopyAdUnitId(props.row)">复制</el-button>
                    </template>
                </el-table-column>
                <el-table-column
                        label="开关状态"
                        min-width="80">
                    <template slot-scope="props">
                        <p style="font-size: 15px;">
                            <el-switch
                                    v-model="props.row.ad_unit_status"
                                    active-value="1"
                                    inactive-value="2"
                                    disabled>
                            </el-switch>
                            <template v-if="props.row.ad_unit_status == 1">
                                <el-button type="text" @click="handleUpdateAdUnitStatus(props.row)">关闭</el-button>
                            </template>
                            <template v-if="props.row.ad_unit_status == 2">
                                <el-button type="text" @click="handleUpdateAdUnitStatus(props.row)">开启</el-button>
                            </template>
                        </p>
                    </template>
                </el-table-column>
                <el-table-column
                        label="广告单元代码"
                        min-width="80">
                    <template slot-scope="props">
                        <el-button type="text" @click="handleAdUnitCode(props.row)">查看</el-button>
                    </template>
                </el-table-column>

                <el-table-column
                        v-if="lists.length > 0 && lists[0]['ad_slot'] === 'SLOT_ID_WEAPP_REWARD_VIDEO'"
                        label="解锁激励时长"
                        min-width="100">
                    <template slot-scope="props">
                        <p style="font-size: 15px;">
                            <template v-if="props.row.unlock_reward_duration">{{ props.row.unlock_reward_duration }}秒</template>
                            <template v-else>-</template>
                            <el-button type="text" @click="handleToRewardAdDuration(props.$index)">设置</el-button>
                        </p>
                    </template>
                </el-table-column>

                <el-table-column
                        v-if="lists.length > 0 && lists[0]['ad_slot'] === 'SLOT_ID_WEAPP_TEMPLATE'"
                        label="模板 ID"
                        min-width="100">
                    <template slot-scope="props">
                        <p style="font-size: 15px;">{{ props.row.tmpl_id }}</p>
                    </template>
                </el-table-column>

            </el-table>

            <div style="margin-top: 20px">
                <el-pagination
                        background
                        @current-change="currentPageChange"
                        layout="prev,slot, next, jumper"
                        :current-page="currentPage">
                    <span style="text-align: center;">{{ currentPage }}</span>
                </el-pagination>
            </div>
        </template>
        <!--非封面广告 E-->
    </el-card>

    <!-- 设置激励广告时长 S  -->
    <el-dialog title="激励广告设置" :visible.sync="rewardAdDialogVisible">
        <el-form>
            <el-form-item label="解锁激励时长" label-width="120px">
                <el-select v-model="rewardAdDialogForm.unlock_reward_duration" placeholder="请选择解锁激励时长">
                    <el-option label="15秒" :value="15"></el-option>
                    <el-option label="30秒" :value="30"></el-option>
                </el-select>
            </el-form-item>
        </el-form>
        <div slot="footer" class="dialog-footer">
            <el-button @click="rewardAdDialogVisible = false">取 消</el-button>
            <el-button type="primary" @click="handleUpdateRewardAdDuration">确 定</el-button>
        </div>
    </el-dialog>
    <!-- 设置激励广告时长 E  -->
</div>
<style>
    p {
        margin: 0;
    }

    .text-regular {
        color: #606266;
    }

    .cover-status-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 12px 16px;
        background-color: #f9fafc;
        border: 1px solid #ebeef5;
        border-radius: 6px;
    }

    .cover-status-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cover-status-label {
        font-size: 14px;
        font-weight: 600;
        color: #303133;
    }

    .cover-scene-panel {
        margin-top: 16px;
    }

    .cover-scene-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }

    .cover-scene-title-wrap {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .cover-scene-title {
        font-size: 14px;
        font-weight: 600;
        color: #303133;
    }

    .cover-scene-presets {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .cover-scene-toolbar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 12px;
    }

    .cover-scene-toolbar-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .cover-scene-groups {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .cover-scene-group {
        border: 1px solid #ebeef5;
        border-radius: 6px;
        background-color: #ffffff;
        overflow: hidden;
    }

    .cover-scene-group-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 14px;
        background-color: #f9fafc;
    }

    .cover-scene-group-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        min-width: 0;
    }

    .cover-scene-group-name {
        font-size: 13px;
        font-weight: 600;
        color: #303133;
        cursor: pointer;
    }

    .cover-scene-group-count {
        font-size: 12px;
        font-family: Menlo, Monaco, Consolas, monospace;
        color: #606266;
    }

    .cover-scene-group-hint {
        font-size: 12px;
        color: #909399;
        cursor: pointer;
    }

    .cover-scene-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        padding: 12px 14px;
        border-top: 1px solid #ebeef5;
    }

    @media (max-width: 1100px) {
        .cover-scene-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 720px) {
        .cover-scene-grid {
            grid-template-columns: 1fr;
        }
    }

    .cover-scene-item {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 8px 10px;
        border: 1px solid #ebeef5;
        border-radius: 4px;
        background-color: #ffffff;
        cursor: pointer;
        transition: border-color 0.15s, background-color 0.15s;
    }

    .cover-scene-item:hover {
        border-color: #c6e2ff;
    }

    .cover-scene-item.is-checked {
        border-color: #409eff;
        background-color: #ecf5ff;
    }

    .cover-scene-item-text {
        font-size: 12px;
        line-height: 1.45;
        color: #606266;
        word-break: break-word;
    }

    .cover-scene-id {
        font-family: Menlo, Monaco, Consolas, monospace;
        font-weight: 600;
        color: #303133;
        margin-right: 4px;
    }

    .cover-scene-empty {
        padding: 24px 12px;
        text-align: center;
        color: #909399;
        font-size: 13px;
        border: 1px solid #ebeef5;
        border-radius: 6px;
        background-color: #f9fafc;
    }

    .cover-scene-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #ebeef5;
    }

    .cover-scene-tip {
        font-size: 12px;
        color: #909399;
    }
</style>
<script>
    $(function () {
        new Vue({
            el: "#app",
            data: {
                searchForm: {
                    authorizer_appid: '',
                    ad_slot: 'SLOT_ID_WEAPP_COVER'
                },
                lists: [],
                currentPage: 1,
                // 封面广告
                coverAdposStatus: {
                    status: 0,
                },
                coverSceneLoading: false,
                coverSceneSaving: false,
                coverSceneKeyword: '',
                coverSceneOnlySelected: false,
                coverSavedScenes: [],
                coverSelectedScenes: [],
                coverExtraScenes: [],
                coverSceneExpanded: {
                    discover: true,
                    chat: false,
                    scan: true,
                    official: false,
                    search: false,
                    channels: false,
                    pay: false,
                    other: false,
                },
                coverSceneLegacy33: [
                    '1001', '1026', '1089', '1103', '1104', '1145', '1169', '1005', '1006', '1027', '1042', '1053', '1054', '1106',
                    '1007', '1008', '1036', '1044', '1035', '1102', '1144', '1152', '1010', '1023', '1028', '1113', '1114', '1146',
                    '1167', '1088', '1096', '1158', '1160',
                ],
                coverSceneScanAndPay: [
                    '1011', '1012', '1013', '1025', '1031', '1032', '1047', '1048', '1049', '1124', '1125', '1126', '1150',
                    '1014', '1019', '1034', '1060', '1072', '1097', '1107',
                ],
                coverSceneGroups: [
                    {
                        key: 'discover',
                        label: '发现页与下拉入口',
                        hint: '用户主动复访高频入口，通常建议保持开启',
                        items: [
                            {id: '1001', desc: '发现页小程序「最近使用」列表'},
                            {id: '1026', desc: '发现栏「附近的小程序」列表'},
                            {id: '1089', desc: '微信聊天主界面下拉「最近使用」栏'},
                            {id: '1103', desc: '发现页小程序「我的小程序」列表'},
                            {id: '1104', desc: '微信聊天主界面下拉「我的小程序」栏'},
                            {id: '1145', desc: '发现栏 - 发现小程序'},
                            {id: '1151', desc: '发现栏 - 我的订单'},
                            {id: '1169', desc: '发现栏生活服务入口（快递/出行等）'},
                            {id: '1242', desc: '发现页门店快送模块频道页'},
                            {id: '1245', desc: '发现页门店快送搜索结果页'},
                        ],
                    },
                    {
                        key: 'chat',
                        label: '聊天会话与分享',
                        hint: '单聊、群聊、朋友圈单页与收藏分享入口',
                        items: [
                            {id: '1007', desc: '单人聊天会话中的小程序消息卡片'},
                            {id: '1008', desc: '群聊会话中的小程序消息卡片'},
                            {id: '1010', desc: '收藏夹'},
                            {id: '1022', desc: '聊天顶部置顶小程序入口（已废弃）'},
                            {id: '1036', desc: 'App 分享消息卡片'},
                            {id: '1044', desc: '带 shareTicket 的小程序消息卡片'},
                            {id: '1088', desc: '会话中查看系统消息打开小程序'},
                            {id: '1096', desc: '聊天记录打开小程序'},
                            {id: '1154', desc: '朋友圈内打开「单页模式」'},
                            {id: '1155', desc: '「单页模式」打开小程序'},
                            {id: '1158', desc: '群工具打开小程序'},
                            {id: '1160', desc: '群待办'},
                            {id: '1173', desc: '聊天素材用小程序打开'},
                            {id: '1185', desc: '群公告'},
                            {id: '1186', desc: '收藏 - 笔记'},
                            {id: '1208', desc: '聊天打开商品卡片'},
                            {id: '1231', desc: '动态消息提醒入口打开小程序'},
                        ],
                    },
                    {
                        key: 'scan',
                        label: '扫码与图片识别',
                        hint: '线下扫码点单/核销类小程序可按需关闭减少打扰',
                        items: [
                            {id: '1011', desc: '扫描二维码'},
                            {id: '1012', desc: '长按图片识别二维码'},
                            {id: '1013', desc: '扫描手机相册中选取的二维码'},
                            {id: '1025', desc: '扫描一维码'},
                            {id: '1031', desc: '长按图片识别一维码'},
                            {id: '1032', desc: '扫描手机相册中选取的一维码'},
                            {id: '1047', desc: '扫描小程序码'},
                            {id: '1048', desc: '长按图片识别小程序码'},
                            {id: '1049', desc: '扫描手机相册中选取的小程序码'},
                            {id: '1124', desc: '扫「一物一码」打开小程序'},
                            {id: '1125', desc: '长按图片识别「一物一码」'},
                            {id: '1126', desc: '扫描手机相册中选取的「一物一码」'},
                            {id: '1150', desc: '扫一扫商品条码结果页打开小程序'},
                            {id: '1153', desc: '「识物」结果页打开小程序'},
                        ],
                    },
                    {
                        key: 'official',
                        label: '公众号与服务号',
                        hint: '公众号菜单、图文、模板消息与会话入口',
                        items: [
                            {id: '1020', desc: '公众号 profile 页相关小程序列表（已废弃）'},
                            {id: '1035', desc: '公众号自定义菜单'},
                            {id: '1043', desc: '公众号模板消息'},
                            {id: '1058', desc: '公众号文章'},
                            {id: '1067', desc: '公众号文章广告'},
                            {id: '1074', desc: '公众号会话下发的小程序消息卡片'},
                            {id: '1082', desc: '公众号会话下发的文字链'},
                            {id: '1091', desc: '公众号文章商品卡片'},
                            {id: '1102', desc: '公众号 profile 页服务预览'},
                            {id: '1144', desc: '公众号文章 - 视频贴片'},
                            {id: '1152', desc: '订阅号视频打开小程序'},
                            {id: '1157', desc: '服务号会话页打开小程序'},
                            {id: '1230', desc: '订阅号 H5 广告进入小程序'},
                        ],
                    },
                    {
                        key: 'search',
                        label: '微信搜索与搜一搜',
                        hint: '微信顶部搜索、发现栏搜索与搜一搜入口',
                        items: [
                            {id: '1005', desc: '微信首页顶部搜索框的搜索结果页'},
                            {id: '1006', desc: '发现栏小程序主入口搜索框结果页'},
                            {id: '1027', desc: '首页顶部搜索结果页「使用过的小程序」'},
                            {id: '1042', desc: '添加好友搜索框的搜索结果页'},
                            {id: '1053', desc: '搜一搜的结果页'},
                            {id: '1054', desc: '顶部搜索框小程序快捷入口（已废弃）'},
                            {id: '1106', desc: '聊天下拉顶部搜索结果页打开小程序'},
                            {id: '1252', desc: '搜一搜小程序搜索页「小功能」模块'},
                        ],
                    },
                    {
                        key: 'channels',
                        label: '视频号与广告流量',
                        hint: '视频号主页、直播间、朋友圈与广告跳转入口',
                        items: [
                            {id: '1045', desc: '朋友圈广告'},
                            {id: '1046', desc: '朋友圈广告详情页'},
                            {id: '1068', desc: '附近小程序列表广告（已废弃）'},
                            {id: '1084', desc: '朋友圈广告原生页'},
                            {id: '1095', desc: '小程序广告组件'},
                            {id: '1175', desc: '视频号主页商店入口'},
                            {id: '1176', desc: '视频号直播间主播打开小程序'},
                            {id: '1177', desc: '视频号直播商品'},
                            {id: '1184', desc: '视频号链接打开小程序'},
                            {id: '1189', desc: '表情雨广告'},
                            {id: '1191', desc: '视频号活动'},
                            {id: '1193', desc: '视频号主页服务菜单打开小程序'},
                            {id: '1195', desc: '视频号主页商品 tab'},
                            {id: '1197', desc: '视频号主播从直播间返回小游戏'},
                            {id: '1198', desc: '视频号开播界面打开小游戏'},
                            {id: '1200', desc: '视频号广告打开小程序'},
                            {id: '1201', desc: '视频号广告详情页打开小程序'},
                            {id: '1206', desc: '视频号小游戏直播间打开小游戏'},
                            {id: '1215', desc: '广告预约打开小程序'},
                            {id: '1216', desc: '视频号订单中心打开小程序'},
                            {id: '1228', desc: '视频号原生广告组件打开小程序'},
                        ],
                    },
                    {
                        key: 'pay',
                        label: '支付、卡包与订阅消息',
                        hint: '支付完成页、卡券、客服及订阅消息等高意图场景',
                        items: [
                            {id: '1014', desc: '小程序订阅消息（与 1107 相同）'},
                            {id: '1019', desc: '微信钱包（支付入口）'},
                            {id: '1028', desc: '我的卡包'},
                            {id: '1029', desc: '小程序中的卡券详情页'},
                            {id: '1034', desc: '微信支付完成页'},
                            {id: '1052', desc: '卡券的适用门店列表'},
                            {id: '1057', desc: '钱包中的银行卡详情页'},
                            {id: '1060', desc: '微信支付完成页（与 1034 相同）'},
                            {id: '1071', desc: '钱包中的银行卡列表页'},
                            {id: '1072', desc: '二维码收款页面'},
                            {id: '1073', desc: '客服消息列表下发的小程序消息卡片'},
                            {id: '1081', desc: '客服消息下发的文字链'},
                            {id: '1097', desc: '微信支付签约原生页打开小程序'},
                            {id: '1100', desc: '红包封面详情页打开小程序'},
                            {id: '1107', desc: '订阅消息打开小程序'},
                            {id: '1148', desc: '卡包 - 交通卡打开小程序'},
                        ],
                    },
                    {
                        key: 'other',
                        label: '小程序跳转、企微与其他',
                        hint: '跨小程序跳转、URL Scheme/Link、企业微信及系统入口',
                        items: [
                            {id: '1000', desc: '其他'},
                            {id: '1017', desc: '前往小程序体验版的入口页'},
                            {id: '1023', desc: '安卓系统桌面图标'},
                            {id: '1024', desc: '小程序 profile 页'},
                            {id: '1030', desc: '自动化测试下打开小程序'},
                            {id: '1037', desc: '小程序打开小程序'},
                            {id: '1038', desc: '从另一个小程序返回'},
                            {id: '1039', desc: '摇电视'},
                            {id: '1056', desc: '聊天顶部音乐播放器右上角菜单'},
                            {id: '1059', desc: '体验版小程序绑定邀请页'},
                            {id: '1064', desc: '微信首页连 Wi-Fi 状态栏'},
                            {id: '1065', desc: 'URL Scheme'},
                            {id: '1069', desc: '移动应用通过 openSDK 打开小程序'},
                            {id: '1077', desc: '摇周边'},
                            {id: '1078', desc: '微信连 Wi-Fi 成功提示页'},
                            {id: '1079', desc: '微信游戏中心'},
                            {id: '1090', desc: '长按小程序右上角唤出最近使用历史'},
                            {id: '1092', desc: '城市服务入口'},
                            {id: '1099', desc: '页面内嵌插件'},
                            {id: '1113', desc: '安卓手机负一屏打开小程序（三星）'},
                            {id: '1114', desc: '安卓手机侧边栏打开小程序（三星）'},
                            {id: '1119', desc: '【企业微信】工作台内打开小程序'},
                            {id: '1120', desc: '【企业微信】个人资料页内打开小程序'},
                            {id: '1121', desc: '【企业微信】聊天加号附件框内打开'},
                            {id: '1129', desc: '微信爬虫访问'},
                            {id: '1131', desc: '浮窗（8.0 起仅包含被动浮窗）'},
                            {id: '1133', desc: '硬件设备打开小程序'},
                            {id: '1135', desc: '小程序 profile 页相关小程序列表'},
                            {id: '1146', desc: '地理位置信息打开出行类小程序'},
                            {id: '1167', desc: 'H5 通过开放标签打开小程序'},
                            {id: '1168', desc: '移动/网站应用直接运行小程序'},
                            {id: '1171', desc: '微信运动记录（仅安卓）'},
                            {id: '1179', desc: '#话题页打开小程序'},
                            {id: '1187', desc: '浮窗（8.0 起）或星标'},
                            {id: '1192', desc: '企业微信联系人 profile 页'},
                            {id: '1194', desc: 'URL Link'},
                            {id: '1196', desc: '个人状态打开小程序'},
                            {id: '1202', desc: '企微客服号会话打开小程序卡片'},
                            {id: '1207', desc: '企微客服号会话打开小程序文字链'},
                            {id: '1223', desc: '安卓桌面 Widget 打开小程序'},
                        ],
                    },
                ],
                currentSelectIndex: -1,
                // 激励广告设置框 显示状态
                rewardAdDialogVisible: false,
                rewardAdDialogForm: {
                    unlock_reward_duration: 30,
                }
            },
            computed: {
                mergedCoverSceneGroups: function () {
                    var extraItems = this.coverExtraScenes.map(function (id) {
                        return {id: id, desc: '其他场景 (' + id + ')'};
                    });
                    return this.coverSceneGroups.map(function (group) {
                        if (group.key === 'other' && extraItems.length > 0) {
                            return {
                                key: group.key,
                                label: group.label,
                                hint: group.hint,
                                items: group.items.concat(extraItems),
                            };
                        }
                        return group;
                    });
                },
                allCoverSceneIds: function () {
                    var ids = [];
                    this.mergedCoverSceneGroups.forEach(function (group) {
                        group.items.forEach(function (item) {
                            ids.push(item.id);
                        });
                    });
                    return ids;
                },
                coverSelectedMap: function () {
                    var map = {};
                    this.coverSelectedScenes.forEach(function (id) {
                        map[id] = true;
                    });
                    return map;
                },
                isCoverSceneDirty: function () {
                    if (this.coverSavedScenes.length !== this.coverSelectedScenes.length) {
                        return true;
                    }
                    var savedMap = {};
                    this.coverSavedScenes.forEach(function (id) {
                        savedMap[id] = true;
                    });
                    for (var i = 0; i < this.coverSelectedScenes.length; i++) {
                        if (!savedMap[this.coverSelectedScenes[i]]) {
                            return true;
                        }
                    }
                    return false;
                },
                anyCoverGroupExpanded: function () {
                    var expanded = this.coverSceneExpanded;
                    return this.mergedCoverSceneGroups.some(function (group) {
                        return !!expanded[group.key];
                    });
                },
                visibleCoverSceneGroups: function () {
                    var kw = (this.coverSceneKeyword || '').trim().toLowerCase();
                    var onlySelected = this.coverSceneOnlySelected;
                    var selectedMap = this.coverSelectedMap;
                    var expanded = this.coverSceneExpanded;
                    var result = [];

                    this.mergedCoverSceneGroups.forEach(function (group) {
                        var selectedCount = 0;
                        group.items.forEach(function (item) {
                            if (selectedMap[item.id]) {
                                selectedCount++;
                            }
                        });
                        var matchedItems = group.items.filter(function (item) {
                            if (onlySelected && !selectedMap[item.id]) {
                                return false;
                            }
                            if (!kw) {
                                return true;
                            }
                            return item.id.indexOf(kw) !== -1
                                || item.desc.toLowerCase().indexOf(kw) !== -1
                                || group.label.toLowerCase().indexOf(kw) !== -1;
                        });
                        if (matchedItems.length === 0) {
                            return;
                        }
                        result.push({
                            key: group.key,
                            label: group.label,
                            hint: group.hint,
                            totalCount: group.items.length,
                            selectedCount: selectedCount,
                            allSelected: selectedCount === group.items.length && group.items.length > 0,
                            indeterminate: selectedCount > 0 && selectedCount < group.items.length,
                            isOpen: kw ? true : !!expanded[group.key],
                            matchedItems: matchedItems,
                        });
                    });
                    return result;
                },
            },
            mounted: function () {
                this.searchForm.authorizer_appid = this.getUrlQuery('authorizer_appid')
                this.fetchData();
            },
            methods: {
                fetchData: function () {
                    if (this.searchForm.ad_slot === 'SLOT_ID_WEAPP_COVER') {
                        this.getCoverAdposStatus()
                    } else {
                        this.search()
                    }
                },
                search: function () {
                    this.currentPage = 1
                    this.getData()
                },
                getData: function () {
                    var that = this
                    var data = this.searchForm
                    data['_action'] = 'getData'
                    data['page'] = this.currentPage
                    this.httpGet("/wechat/open.PublisherAgencyAdmin/adUnits", data, function (res) {
                        if (!res.status) {
                            layer.alert(res.msg)
                            return
                        }
                        that.lists = []
                        for (let i = 0; i < res.data.list.length; i++) {
                            let item = res.data.list[i]
                            item['ad_unit_status'] = item['ad_unit_status'] + ''
                            that.lists.push(item)
                        }
                        that.currentPage = res.data.page
                    })
                },
                currentPageChange: function (e) {
                    this.currentPage = e;
                    this.getData();
                },
                handleSwitchAdSlot: function () {
                    this.fetchData()
                },
                formatNumber: function (num) {
                    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                },
                // 拉取封面广告位状态
                getCoverAdposStatus: function () {
                    var that = this
                    var data = {
                        authorizer_appid: this.searchForm.authorizer_appid,
                        _action: 'getCoverAdposStatus'
                    }
                    this.httpGet("/wechat/open.PublisherAgencyAdmin/adUnits", data, function (res) {
                        if (!res.status) {
                            layer.alert(res.msg)
                            return
                        }
                        that.coverAdposStatus = res.data
                        if (parseInt(that.coverAdposStatus.status, 10) === 1) {
                            that.getCoverAdposScene()
                        }
                    })
                },
                // 设置封面广告位状态
                setCoverAdposStatus: function (status) {
                    var that = this
                    var data = {
                        authorizer_appid: this.searchForm.authorizer_appid,
                        _action: 'setCoverAdposStatus',
                        status: status,
                    }
                    this.httpPost("/wechat/open.PublisherAgencyAdmin/adUnits", data, function (res) {
                        if (!res.status) {
                            layer.alert(res.msg)
                            return
                        }
                        that.coverAdposStatus.status = status
                        if (parseInt(status, 10) === 1) {
                            that.getCoverAdposScene()
                        }
                    })
                },
                // 设置封面广告位状态
                handleSetCoverAdposStatus: function (status) {
                    this.setCoverAdposStatus(status)
                },
                // 拉取封面广告位场景值
                getCoverAdposScene: function () {
                    if (this.coverSceneLoading) {
                        return
                    }
                    var that = this
                    this.coverSceneLoading = true
                    $.ajax({
                        url: "/wechat/open.PublisherAgencyAdmin/adUnits",
                        type: 'GET',
                        data: {
                            authorizer_appid: this.searchForm.authorizer_appid,
                            _action: 'getCoverAdposScene'
                        },
                        dataType: 'json',
                        success: function (res) {
                            that.coverSceneLoading = false
                            if (!res || !res.status) {
                                layer.msg((res && res.msg) ? res.msg : '获取封面广告场景值失败')
                                return
                            }
                            var scenes = (res.data && Array.isArray(res.data.scenes)) ? res.data.scenes : []
                            that.syncCoverScenesFromServer(scenes)
                        },
                        error: function () {
                            that.coverSceneLoading = false
                            layer.msg('获取封面广告场景值失败，请稍后重试')
                        }
                    })
                },
                syncCoverScenesFromServer: function (scenes) {
                    var knownMap = {}
                    this.coverSceneGroups.forEach(function (group) {
                        group.items.forEach(function (item) {
                            knownMap[item.id] = true
                        })
                    })
                    var normalized = []
                    var seen = {}
                    var extras = []
                    scenes.forEach(function (raw) {
                        var id = String(raw || '').trim()
                        if (!id || seen[id]) {
                            return
                        }
                        seen[id] = true
                        normalized.push(id)
                        if (!knownMap[id]) {
                            extras.push(id)
                        }
                    })
                    this.coverExtraScenes = extras
                    this.coverSavedScenes = normalized.slice()
                    this.coverSelectedScenes = normalized.slice()
                },
                isCoverSceneSelected: function (sceneId) {
                    return !!this.coverSelectedMap[sceneId]
                },
                setCoverSceneItem: function (sceneId, checked) {
                    var idx = this.coverSelectedScenes.indexOf(sceneId)
                    if (checked && idx === -1) {
                        this.coverSelectedScenes.push(sceneId)
                    } else if (!checked && idx !== -1) {
                        this.coverSelectedScenes.splice(idx, 1)
                    }
                },
                toggleCoverSceneItem: function (sceneId) {
                    this.setCoverSceneItem(sceneId, !this.isCoverSceneSelected(sceneId))
                },
                toggleCoverSceneGroup: function (groupKey) {
                    this.$set(this.coverSceneExpanded, groupKey, !this.coverSceneExpanded[groupKey])
                },
                toggleAllCoverSceneGroups: function () {
                    var nextOpen = !this.anyCoverGroupExpanded
                    var that = this
                    this.mergedCoverSceneGroups.forEach(function (group) {
                        that.$set(that.coverSceneExpanded, group.key, nextOpen)
                    })
                },
                handleToggleCoverGroupSelect: function (groupKey, checked) {
                    var group = this.mergedCoverSceneGroups.find(function (g) {
                        return g.key === groupKey
                    })
                    if (!group) {
                        return
                    }
                    var nextMap = {}
                    this.coverSelectedScenes.forEach(function (id) {
                        nextMap[id] = true
                    })
                    group.items.forEach(function (item) {
                        if (checked) {
                            nextMap[item.id] = true
                        } else {
                            delete nextMap[item.id]
                        }
                    })
                    this.coverSelectedScenes = this.allCoverSceneIds.filter(function (id) {
                        return !!nextMap[id]
                    })
                },
                applyCoverScenePreset: function (preset) {
                    if (preset === 'all') {
                        this.coverSelectedScenes = this.allCoverSceneIds.slice()
                    } else if (preset === 'legacy33') {
                        this.coverSelectedScenes = this.coverSceneLegacy33.slice()
                    } else if (preset === 'exclude_scan_pay') {
                        var excludeMap = {}
                        this.coverSceneScanAndPay.forEach(function (id) {
                            excludeMap[id] = true
                        })
                        this.coverSelectedScenes = this.allCoverSceneIds.filter(function (id) {
                            return !excludeMap[id]
                        })
                    } else if (preset === 'none') {
                        this.coverSelectedScenes = []
                    }
                },
                handleRevertCoverAdposScene: function () {
                    this.coverSelectedScenes = this.coverSavedScenes.slice()
                    layer.msg('已还原为上次保存的场景值')
                },
                handleSaveCoverAdposScene: function () {
                    if (this.coverSceneSaving) {
                        return
                    }
                    if (parseInt(this.coverAdposStatus.status, 10) !== 1) {
                        layer.msg('请先开启封面广告后再设置场景值')
                        return
                    }
                    var selectedMap = this.coverSelectedMap
                    var ordered = this.allCoverSceneIds.filter(function (id) {
                        return !!selectedMap[id]
                    })
                    if (ordered.length === 0) {
                        layer.msg('请至少选择 1 个场景值（若需停用请直接关闭封面广告）')
                        return
                    }
                    var that = this
                    this.coverSceneSaving = true
                    $.ajax({
                        url: "/wechat/open.PublisherAgencyAdmin/adUnits",
                        type: 'POST',
                        data: {
                            _action: 'setCoverAdposScene',
                            authorizer_appid: this.searchForm.authorizer_appid,
                            cover_scene_list: ordered.join(',')
                        },
                        dataType: 'json',
                        success: function (res) {
                            that.coverSceneSaving = false
                            if (res && res.status) {
                                var saved = (res.data && Array.isArray(res.data.scenes)) ? res.data.scenes : ordered
                                that.syncCoverScenesFromServer(saved)
                                layer.msg(res.msg || '操作成功')
                            } else {
                                layer.alert((res && res.msg) ? res.msg : '保存失败')
                            }
                        },
                        error: function () {
                            that.coverSceneSaving = false
                            layer.msg('保存失败，请稍后重试')
                        }
                    })
                },
                // 设置广告开关
                handleUpdateAdUnitStatus: function (item) {
                    let that = this
                    const data = {
                        _action: 'setAdUnit',
                        authorizer_appid: that.searchForm.authorizer_appid,
                        ad_unit_id: item.ad_unit_id,
                        ad_unit_name: item.ad_unit_name,
                        ad_unit_status: parseInt(item.ad_unit_status) === 1 ? 2 : 1,
                    }
                    if (item.ad_slot === 'SLOT_ID_WEAPP_REWARD_VIDEO') {
                        const duration = parseInt(item.unlock_reward_duration, 10)
                        data.unlock_reward_duration = [15, 30].indexOf(duration) !== -1 ? duration : 30
                    }
                    that.httpPost("/wechat/open.PublisherAgencyAdmin/adUnits", data, function (res) {
                        layer.msg(res.msg)
                        if (res.status) {
                            that.getData()
                        }
                    })
                },
                // 添加广告单元
                handleAddAdUnit: function () {
                    let that = this
                    layer.open({
                        type: 2,
                        title: '添加广告位',
                        content: "{:api_url('/wechat/open.PublisherAgencyAdmin/addOrEditAdUnit')}" + '?authorizer_appid=' + this.searchForm['authorizer_appid'],
                        area: ['70%', '80%'],
                        end: function () {
                            that.fetchData()
                        },
                    })
                },
                // 查看广告单元代码
                handleAdUnitCode: function (item) {
                    let that = this
                    const data = {
                        _action: 'getAdunitCode',
                        authorizer_appid: that.searchForm.authorizer_appid,
                        ad_unit_id: item.ad_unit_id,
                    }
                    that.httpPost("/wechat/open.PublisherAgencyAdmin/adUnits", data, function (res) {
                        if (res.status) {
                            layer.open({
                                type: 1,
                                title: '广告单元代码',
                                content: '<pre style="padding: 20px;">' + that.escapeHtml(res.data.code) + '</pre>',
                                area: ['70%', '80%'],
                            })
                        } else {
                            layer.msg(res.msg)
                        }
                    })
                },
                handleToRewardAdDuration: function (index) {
                    this.currentSelectIndex = index
                    let item = this.lists[this.currentSelectIndex]
                    let duration = parseInt(item['unlock_reward_duration'], 10)
                    this.rewardAdDialogForm.unlock_reward_duration = [15, 30].indexOf(duration) !== -1 ? duration : 30
                    this.rewardAdDialogVisible = true
                },
                handleUpdateRewardAdDuration: function () {
                    let item = this.lists[this.currentSelectIndex]
                    let duration = parseInt(this.rewardAdDialogForm.unlock_reward_duration, 10)
                    if ([15, 30].indexOf(duration) === -1) {
                        layer.msg('请选择解锁激励时长')
                        return
                    }
                    let that = this
                    const data = {
                        _action: 'setAdUnit',
                        authorizer_appid: that.searchForm.authorizer_appid,
                        ad_unit_id: item.ad_unit_id,
                        ad_unit_name: item.ad_unit_name,
                        ad_unit_status: parseInt(item.ad_unit_status),
                        unlock_reward_duration: duration,
                    }
                    that.httpPost("/wechat/open.PublisherAgencyAdmin/adUnits", data, function (res) {
                        layer.msg(res.msg)
                        if (res.status) {
                            that.rewardAdDialogVisible = false
                            that.getData()
                        }
                    })
                },
                // 复制广告单元ID
                handleCopyAdUnitId: function (row) {
                    this.copyText(row.ad_unit_id)
                },
                //  复制内容
                copyText: function(text){
                    var aux = document.createElement("input");
                    aux.setAttribute("value", text);
                    document.body.appendChild(aux);
                    aux.select();
                    document.execCommand("copy");
                    document.body.removeChild(aux);
                    layer.msg('复制成功')
                },
                // HTML转义，防止标签被解析
                escapeHtml: function(text) {
                    var div = document.createElement('div');
                    div.appendChild(document.createTextNode(text));
                    return div.innerHTML;
                }
            }
        });
    })
</script>
