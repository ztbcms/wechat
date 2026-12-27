<?php

return [
    /** 虚拟支付 AppKey 的独立加密密钥，Base64 编码的 32 字节随机值。 */
    'master_key' => env('wechat.virtual_pay_master_key', ''),
];
