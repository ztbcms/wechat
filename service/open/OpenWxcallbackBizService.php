<?php
/**
 * Author: Jayin Taung <tonjayin@gmail.com>
 */

namespace app\wechat\service\open;

use think\event\HttpEnd;
use think\facade\Event;
use Throwable;
use app\common\service\BaseService;
use EasyWeChat\Kernel\Messages\Message;

class OpenWxcallbackBizService extends BaseService
{
    /**
     * 记录推送，虚拟支付退款通知不留存正文。
     * @param string $authorizer_appid
     * @param array $message
     * @return bool
     */
    static function addWxcallbackBizRecord($authorizer_appid, $message)
    {
        $record = new \app\wechat\model\open\OpenWxcallbackBiz();
        $record->data([
            'authorizer_appid' => $authorizer_appid,
            'msg_type' => $message['MsgType'],
            'event' => $message['Event'] ?? '',
            'body' => ($message['Event'] ?? '') === 'xpay_refund_notify' ? '{}' : json_encode($message),
            'create_time' => $message['CreateTime'],
            'receive_time' => time(),
        ]);
        return $record->save();
    }

    /**
     * 处理接收到普通消息
     * 注意：这里不要有耗时操作
     * @see https://developers.weixin.qq.com/doc/offiaccount/Message_Management/Receiving_standard_messages.html
     * @param $authorizer_appid string 所属的公众号 appid
     * @param $message array 消息内容
     * @return Message|null
     */
    static function handleMsgReceived($authorizer_appid, $message)
    {

    }

    /**
     * 处理收到的事件推送
     * 注意：这里不要有耗时操作
     * @see  https://developers.weixin.qq.com/doc/offiaccount/Message_Management/Receiving_event_pushes.html
     * @param $authorizer_appid string 所属的公众号 appid
     * @param $message array 消息内容
     * @return Message|null
     */
    static function handleEventReceived($authorizer_appid, $message)
    {
        if (($message['Event'] ?? '') === 'wxa_category_audit'
            && in_array((int) ($message['ret'] ?? 0), [2, 3], true)) {
            // 先应答微信，响应发送后再同步详情快照。
            Event::listen(HttpEnd::class, static function () use ($authorizer_appid) {
                try {
                    $result = OpenAuthorizerService::syncAuthorizerInfo($authorizer_appid);
                    if ($result['status']) {
                        return;
                    }
                } catch (Throwable $e) {
                    // 微信异常可能含有凭证，只记录账号。
                }
                trace('类目审核后同步账号失败 ' . $authorizer_appid, 'error');
            });
        }
        return null;
    }


}