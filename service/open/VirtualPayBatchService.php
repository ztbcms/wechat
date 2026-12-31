<?php

namespace app\wechat\service\open;

use think\facade\Db;
use InvalidArgumentException;
use RuntimeException;

/**
 * 旧版授权小程序的道具批次，按账号和环境隔离。
 * @deprecated 仅供保留批次表的旧集成使用。运营工作台已改用微信实时任务。
 */
class VirtualPayBatchService
{
    /** 任务批次表 */
    private const BATCH = 'wechat_open_virtual_pay_batch';

    /** 道具明细表 */
    private const ITEM = 'wechat_open_virtual_pay_item';

    /** 签名、凭证、IP 白名单及接口权限错误会影响整个批次。 */
    private const ACCOUNT_ERRORS = [268490003, 40001, 40014, 40164, 42001, 48001, 48002];

    /** @var array 当前账号及环境 */
    private $scope;

    /**
     * @param string $appid
     * @param int $env
     * @throws InvalidArgumentException
     */
    public function __construct(string $appid, int $env)
    {
        if ($appid === '' || !in_array($env, [0, 1], true)) {
            throw new InvalidArgumentException('请选择小程序和环境');
        }
        $this->scope = ['authorizer_appid' => $appid, 'env' => $env];
    }

    /**
     * 按行校验完整上传表单，金额按十进制字符串转换，避免浮点舍入。
     * @param array $rows
     * @return array
     * @throws InvalidArgumentException
     */
    public static function validateItems(array $rows): array
    {
        $items = [];
        if (!$rows) {
            throw new InvalidArgumentException('请添加道具');
        }
        foreach (array_values($rows) as $i => $row) {
            $prefix = '第 ' . ($i + 1) . ' 行：';
            $item = [];
            foreach (['goods_id', 'name', 'price', 'remark', 'item_url'] as $field) {
                if (!is_string($row[$field] ?? null) || trim($row[$field]) === '') {
                    throw new InvalidArgumentException($prefix . '请填写全部道具信息');
                }
                $item[$field] = trim($row[$field]);
            }
            $id = $item['goods_id'];
            if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/D', $id) || isset($items[$id])) {
                throw new InvalidArgumentException($prefix . '道具 ID 重复或不符合格式（1–20 位字母、数字、下划线或短横线）');
            }
            if (mb_strlen($item['name'], 'UTF-8') > 20 || mb_strlen($item['remark'], 'UTF-8') > 1024) {
                throw new InvalidArgumentException($prefix . '名称最多 20 字，备注最多 1024 字');
            }
            if (!preg_match('/^([0-9]{1,16})(?:\.([0-9]{1,2}))?$/D', $item['price'], $matches)) {
                throw new InvalidArgumentException($prefix . '价格请填写正数，最多两位小数');
            }
            $item['price_fen'] = (int) ($matches[1] . str_pad($matches[2] ?? '', 2, '0'));
            unset($item['price']);
            if ($item['price_fen'] <= 0) {
                throw new InvalidArgumentException($prefix . '价格必须大于零');
            }
            $url = $item['item_url'];
            // 微信模板中的道具图片链接没有文件扩展名。
            $wechatImage = preg_match('~^https://wxaintpcos\.wxqcloud\.qq\.com\.cn/public/[\w-]+/WxaVirtualPay/[\w-]+(?:\?[^#]*)?$~D', $url);
            if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $url)
                || (!$wechatImage && !preg_match('/\.(jpe?g|png)$/i', parse_url($url, PHP_URL_PATH)))) {
                throw new InvalidArgumentException($prefix . '请填写可访问的 JPG、PNG 或微信道具图片地址');
            }
            $items[$id] = $item;
        }
        return array_values($items);
    }

    /**
     * 只读取当前账号和环境下的批次。
     * @param int $id
     * @return array
     * @throws InvalidArgumentException
     */
    private function batch(int $id): array
    {
        $batch = Db::name(self::BATCH)->where($this->scope)->where('id', $id)->find();
        if (!$batch) {
            throw new InvalidArgumentException('当前小程序和环境下找不到该批次');
        }
        return $batch;
    }

    /**
     * 列出历史批次和各状态数量。
     * @param int $page
     * @return array
     */
    public function history(int $page): array
    {
        $total = Db::name(self::BATCH)->where($this->scope)->count();
        $rows = Db::name(self::BATCH)->where($this->scope)->order('id', 'desc')->page($page, 10)->select()->toArray();
        $counts = [];
        if ($rows) {
            $groups = Db::name(self::ITEM)->whereIn('batch_id', array_column($rows, 'id'))
                ->field('batch_id,status,COUNT(*) AS qty')->group('batch_id,status')->select();
            foreach ($groups as $group) {
                $counts[$group['batch_id']][$group['status']] = (int) $group['qty'];
            }
        }
        foreach ($rows as &$row) {
            $row['counts'] = $counts[$row['id']] ?? [];
        }
        return ['total' => $total, 'batches' => $rows];
    }

    /**
     * 读取详情，并为上传项附加最后一次发布结果。
     * @param int $id
     * @return array
     */
    public function detail(int $id): array
    {
        $batch = $this->batch($id);
        $items = Db::name(self::ITEM)->where('batch_id', $id)->order('seq')->select()->toArray();
        if ($batch['operation'] === 'upload' && $items) {
            $published = Db::name(self::ITEM)->whereIn('source_item_id', array_column($items, 'id'))
                ->field('source_item_id,status,batch_id,errmsg')->order('id')->select()->toArray();
            $latest = array_column($published, null, 'source_item_id');
            foreach ($items as &$item) {
                $publish = $latest[$item['id']] ?? null;
                $item['publish'] = $publish;
                $item['selectable'] = $item['status'] === 'success' && (!$publish || $publish['status'] === 'failed');
            }
        }
        $batch['items'] = $items;
        return $batch;
    }

    /**
     * 保存上传批次。
     * @param array $rows
     * @param int $uid
     * @return int
     */
    public function createUploadBatch(array $rows, int $uid): int
    {
        return $this->create($uid, self::validateItems($rows), 0);
    }

    /**
     * 仅接受来源明细的主键，实际发布数据从服务端读取。
     * @param int $source
     * @param array $ids
     * @param int $uid
     * @return int
     * @throws InvalidArgumentException
     */
    public function createPublishBatch(int $source, array $ids, int $uid): int
    {
        if ($source <= 0 || !$ids) {
            throw new InvalidArgumentException('请选择已上传的道具');
        }
        foreach ($ids as $id) {
            if (!is_int($id) || $id <= 0) {
                throw new InvalidArgumentException('无效的上传明细');
            }
        }
        return $this->create($uid, $ids, $source);
    }

    /**
     * 按原上传顺序构造发布快照，拒绝重复、越界或状态不符的选择。
     * @param int $source
     * @param array $ids
     * @return array
     * @throws InvalidArgumentException
     */
    private function publishItems(int $source, array $ids): array
    {
        $batch = $this->detail($source);
        $selected = array_flip($ids);
        $items = [];
        foreach ($batch['items'] as $row) {
            if (isset($selected[$row['id']]) && !empty($row['selectable'])) {
                $items[] = [
                    'source_item_id' => $row['id'],
                    'goods_id' => $row['goods_id'],
                    'name' => $row['name'],
                    'price_fen' => $row['price_fen'],
                    'remark' => $row['remark'],
                    'item_url' => $row['item_url'],
                ];
            }
        }
        if (count($items) !== count($ids)) {
            throw new InvalidArgumentException('选中项不属于当前上传批次或已不可发布，请刷新详情');
        }
        return $items;
    }

    /**
     * 微信没有可回查的任务 ID，同一小程序的同一环境顺序处理批次。
     * @param int $uid
     * @param array $rows
     * @param int $source
     * @return int
     * @throws InvalidArgumentException
     */
    private function create(int $uid, array $rows, int $source): int
    {
        return Db::transaction(function () use ($uid, $rows, $source) {
            if (!Db::name(VirtualPayConfigService::TABLE)->where($this->scope)->lock(true)->find()) {
                throw new InvalidArgumentException('请先配置当前环境的 AppKey');
            }
            // 外层事务读取 AppKey 时可能已建立快照，等待配置行锁后需读取最新批次。
            $active = Db::name(self::BATCH)->where($this->scope)
                ->whereIn('status', ['active', 'paused'])->lock(true)->value('id');
            if ($active) {
                throw new InvalidArgumentException("请先回到批次 #{$active} 继续处理");
            }
            $items = $source ? $this->publishItems($source, $rows) : $rows;
            $times = ['create_time' => time(), 'update_time' => time()];
            $id = Db::name(self::BATCH)->insertGetId($this->scope + $times + [
                'operation' => $source ? 'publish' : 'upload',
                'source_batch_id' => $source,
                'operator_id' => $uid,
            ]);
            foreach ($items as $i => &$item) {
                $item += $times + ['batch_id' => $id, 'seq' => $i + 1, 'errmsg' => ''];
            }
            Db::name(self::ITEM)->insertAll($items);
            return (int) $id;
        });
    }

    /**
     * 每次轮询最多调用一次微信。同批次多窗口共用数据库互斥锁，
     * 提交前单独落盘 running，连接中断后仍可查询，避免盲目重发。
     * @param int $id
     * @param string $operation
     * @param VirtualPayClient $client
     * @param bool $resume 是否由用户主动恢复暂停的批次
     * @return array
     * @throws InvalidArgumentException
     */
    public function advance(int $id, string $operation, VirtualPayClient $client, bool $resume = false): array
    {
        $lock = 'wxgoods:' . $this->scope['authorizer_appid'] . ':' . $this->scope['env'];
        if (!Db::query('SELECT GET_LOCK(?, 0) AS acquired', [$lock], true)[0]['acquired']) {
            return ['message' => '其他窗口正在处理，请稍候'];
        }
        try {
            $batch = $this->batch($id);
            if ($batch['operation'] !== $operation) {
                throw new InvalidArgumentException('任务类型不匹配');
            }
            if ($batch['status'] === 'paused' && !$resume) {
                return ['message' => '批次已暂停，请检查配置或授权后手动恢复'];
            }
            $item = Db::name(self::ITEM)->where('batch_id', $id)
                ->whereIn('status', ['pending', 'running'])->order('seq')->find();
            if ($batch['status'] === 'paused') {
                // 恢复后清除原错误提示，保留等待其他任务结束的标志。
                if ($item) {
                    $waiting = (int) $item['errcode'] === 268490012;
                    $this->record($item['id'], $item['status'], '', $waiting ? 268490012 : 0);
                }
                $this->setBatchStatus($id, 'active');
            }
            $message = '';
            if ($item) {
                $message = $this->step($item, $operation, $client);
            }
            if (!Db::name(self::ITEM)->where('batch_id', $id)->whereIn('status', ['pending', 'running'])->count()) {
                $this->setBatchStatus($id, 'done');
            }
            return ['message' => $message];
        } finally {
            Db::query('SELECT RELEASE_LOCK(?)', [$lock], true);
        }
    }

    /**
     * 在当前账号和环境的互斥锁内更新批次状态。
     * @param int $id
     * @param string $status
     * @return void
     */
    private function setBatchStatus(int $id, string $status): void
    {
        Db::name(self::BATCH)->where('id', $id)->update(['status' => $status, 'update_time' => time()]);
    }

    /**
     * 受理成功只表示任务已启动。遇到占用或限频时保留当前进度。
     * @param array $item
     * @param string $operation
     * @param VirtualPayClient $client
     * @return string
     * @throws InvalidArgumentException
     */
    private function step(array $item, string $operation, VirtualPayClient $client): string
    {
        $id = (int) $item['id'];
        $upload = $operation === 'upload';
        // 微信明确拒绝启动时先等待占用任务结束，不能将其结果归给本条。
        $waiting = $item['status'] === 'pending' && (int) $item['errcode'] === 268490012;
        $starting = $item['status'] === 'pending' && !$waiting;
        if ($starting) {
            $this->record($id, 'running');
        }
        try {
            if ($starting) {
                $result = $upload ? $client->startUpload($item) : $client->startPublish($item['goods_id']);
            } else {
                $result = $upload ? $client->queryUpload() : $client->queryPublish();
            }
        } catch (VirtualPayCredentialException $e) {
            return $this->pause($item, $e->getMessage(), 0);
        } catch (RuntimeException $e) {
            // 启动请求超时也可能已受理。保留 running，下一轮只查询。
            return '未收到有效微信响应，稍后查询';
        }
        $code = (int) $result['errcode'];
        if (in_array($code, [268490012, 268490015, 268490011], true)) {
            if ($starting) {
                $this->record($id, 'pending', '', $code);
            }
            return $code === 268490015 ? '微信请求频率受限，稍后重试' : '微信任务处理中，稍后重试';
        }
        if (in_array($code, self::ACCOUNT_ERRORS, true)) {
            $reason = $code === 268490003 ? '签名错误，请检查当前环境的 AppKey' : '请检查微信接口权限、授权凭证和 IP 白名单';
            return $this->pause($item, "微信错误（{$code}）：{$reason}", $code);
        }
        if ($code !== 0) {
            $reason = $result['errmsg'] ?? '微信接口调用失败';
            if (!$starting) {
                throw new InvalidArgumentException("查询失败（{$code}）：{$reason}");
            }
            $this->record($id, 'failed', $reason, $code);
        } elseif ($waiting) {
            if (in_array($result['status'] ?? null, [0, 2, 3], true)) {
                $this->record($id, 'pending');
            }
            return '等待微信任务空闲';
        } elseif (!$starting) {
            $this->applyQueryResult($item, $operation, $result);
        }
        return '';
    }

    /**
     * 暂停批次并保留请求前的状态，恢复时在途和等待占用的道具仍先查询。
     * @param array $item
     * @param string $message
     * @param int $code
     * @return string
     * @throws \Throwable
     */
    private function pause(array $item, string $message, int $code): string
    {
        Db::transaction(function () use ($item, $message, $code) {
            $waiting = (int) $item['errcode'] === 268490012;
            $this->record($item['id'], $item['status'], $message, $waiting ? 268490012 : $code);
            $this->setBatchStatus($item['batch_id'], 'paused');
        });
        return $message;
    }

    /**
     * 微信任务状态和道具状态使用不同枚举，只认领本条道具的结果。
     * @param array $item
     * @param string $operation
     * @param array $result
     * @return void
     * @throws InvalidArgumentException
     */
    private function applyQueryResult(array $item, string $operation, array $result): void
    {
        $status = $result['status'] ?? null;
        if (!in_array($status, [0, 1, 2, 3], true)) {
            throw new InvalidArgumentException('无法确认微信任务状态，请稍后查询');
        }
        if ($status === 0) {
            $this->record($item['id'], 'unknown', '微信当前无运行中的任务，请到微信后台核对处理结果');
            return;
        }
        if ($status === 1) {
            return;
        }
        foreach ($result[$operation . '_item'] ?? [] as $row) {
            if (($row['id'] ?? null) !== $item['goods_id']) {
                continue;
            }
            $state = $row[$operation . '_status'] ?? null;
            if ($state === 2) {
                // 微信可能返回同 ID 的历史任务，图片转存后的地址不参与比对。
                if ($operation === 'upload' && (
                    ($row['name'] ?? null) !== $item['name']
                    || ($row['price'] ?? null) !== (int) $item['price_fen']
                    || ($row['remark'] ?? null) !== $item['remark']
                )) {
                    $this->record($item['id'], 'unknown', '微信返回的名称、价格或备注缺失或不一致，请到微信后台核对');
                    return;
                }
                $this->record($item['id'], 'success');
                return;
            }
            if ($state === 1 || $state === 3) {
                $reason = $state === 1 ? '道具 ID 已存在' : '微信处理失败';
                $this->record($item['id'], 'failed', ($row['errmsg'] ?? '') ?: $reason);
                return;
            }
        }
        $this->record($item['id'], 'unknown', '微信任务已结束，未找到可确认的道具结果，请到微信后台核对');
    }

    /**
     * 保存明细处理结果。
     * @param int $id
     * @param string $status
     * @param string $message
     * @param int $code
     * @return void
     */
    private function record(int $id, string $status, string $message = '', int $code = 0): void
    {
        Db::name(self::ITEM)->where('id', $id)->update([
            'status' => $status,
            'errcode' => $code,
            'errmsg' => $message,
            'update_time' => time(),
        ]);
    }
}
