<?php

namespace app\wechat\service\open;

use RuntimeException;

/** 获取或刷新微信授权凭证失败，需暂停批次。 */
class VirtualPayCredentialException extends RuntimeException
{
}
