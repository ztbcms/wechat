<?php
/**
 * Author: Jayin Taung <tonjayin@gmail.com>
 */

namespace app\wechat\service\open;

use app\wechat\service\OpenService;
use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use UnexpectedValueException;
use function EasyWeChat\Kernel\data_get;

/**
 * 第三方平台代理
 * PS. OpenPlatform/Application 没有实现的接口，都放到这里
 */
class OpenAgency
{

    /**
     * @var \EasyWeChat\OpenPlatform\Application
     */
    private $openApp;

    /**
     * 获取已初始化的平台实例。
     * @param OpenService $openService
     */
    public function __construct(OpenService $openService)
    {
        $this->openApp = $openService->getOpenApp();
    }


    /**
     * [新版]获取 H5 授权 URL
     *
     * @param string|array|null $optional
     */
    public function getMobilePreAuthorizationUrl(string $callbackUrl, $optional = []): string
    {
        $optional['pre_auth_code'] = data_get($this->openApp->createPreAuthorizationCode(), 'pre_auth_code');
        $queries = \array_merge($optional, [
            'component_appid' => $this->openApp['config']['app_id'],
            'redirect_uri' => $callbackUrl,
        ]);
        return 'https://open.weixin.qq.com/wxaopen/safe/bindcomponent?' . http_build_query($queries) . '#wechat_redirect';
    }

    /**
     * 获取 PC 授权 URL
     *
     * @param string|array|null $optional
     */
    public function getPreAuthorizationUrl(string $callbackUrl, $optional = []): string
    {
        return $this->openApp->getPreAuthorizationUrl($callbackUrl, $optional);
    }

    /**
     * 启动或恢复微信服务器推送 component_verify_ticket
     *
     * 本接口无需 component_access_token，必须走不带 token 的 HTTP 客户端
     * 传输层异常向调用方抛出，由 Web 或 CLI 边界捕获
     *
     * @see wechat_api_docs/启动票据推送服务.md
     * @return array 微信接口原始返回数组，或解码失败时的内部错误结构
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function startPushTicket(): array
    {
        $response = $this->openApp['http_client']->post('cgi-bin/component/api_start_push_ticket', [
            'json' => [
                'component_appid' => $this->openApp['config']['app_id'],
                'component_secret' => $this->openApp['config']['secret'],
            ],
        ]);

        $result = json_decode((string) $response->getBody(), true);
        if (!is_array($result) || !isset($result['errcode'])) {
            return [
                'errcode' => -1,
                'errmsg' => 'invalid wechat response',
            ];
        }

        return $result;
    }

    /**
     * 获取所有代码草稿。
     * @return array
     * @throws GuzzleException
     */
    public function getTemplateDraftList(): array
    {
        return $this->platformRequest('GET', 'wxa/gettemplatedraftlist', [], 'draft_list');
    }

    /**
     * 获取普通及标准模板。
     * @return array
     * @throws GuzzleException
     */
    public function getTemplateList(): array
    {
        return $this->platformRequest('GET', 'wxa/gettemplatelist', [], 'template_list');
    }

    /**
     * 将草稿添加到模板库。
     * @param int $draftId
     * @param int $type 0 普通，1 标准
     * @return array
     * @throws GuzzleException
     */
    public function addToTemplate(int $draftId, int $type): array
    {
        if ($draftId < 0 || !in_array($type, [0, 1], true)) {
            throw new InvalidArgumentException('草稿 ID 或模板类型无效');
        }
        return $this->platformRequest('POST', 'wxa/addtotemplate', [
            'draft_id' => $draftId,
            'template_type' => $type,
        ]);
    }

    /**
     * 删除代码模板。
     * @param int $templateId
     * @return array
     * @throws GuzzleException
     */
    public function deleteTemplate(int $templateId): array
    {
        if ($templateId < 0) {
            throw new InvalidArgumentException('模板 ID 无效');
        }
        return $this->platformRequest('POST', 'wxa/deletetemplate', ['template_id' => $templateId]);
    }

    /**
     * 读取或变更平台服务器域名。
     * @param string $action
     * @param string $domains 每行一个域名
     * @param bool $publish
     * @return array
     * @throws GuzzleException
     */
    public function modifyServerDomain(string $action, string $domains = '', bool $publish = false): array
    {
        return $this->domainRequest('modify_wxa_server_domain', 'wxa_server_domain', 1000, $action, $domains, $publish);
    }

    /**
     * 读取或变更平台业务域名。
     * @param string $action
     * @param string $domains 每行一个域名
     * @param bool $publish
     * @return array
     * @throws GuzzleException
     */
    public function modifyJumpDomain(string $action, string $domains = '', bool $publish = false): array
    {
        return $this->domainRequest('modify_wxa_jump_domain', 'wxa_jump_h5_domain', 300, $action, $domains, $publish);
    }

    /**
     * 获取业务域名校验文件，保持原始内容。
     * @return array
     * @throws GuzzleException
     * @throws UnexpectedValueException
     */
    public function getJumpDomainConfirmFile(): array
    {
        $data = $this->platformRequest('POST', 'cgi-bin/component/get_domain_confirmfile');
        if (!$data['errcode']) {
            foreach (['file_name', 'file_content'] as $field) {
                if (!is_string($data[$field] ?? null) || $data[$field] === '') {
                    throw new UnexpectedValueException('校验文件响应不完整');
                }
            }
        }
        return $data;
    }

    /**
     * 域名读取只发送 get，修改时使用微信要求的分号分隔格式。
     * @param string $path
     * @param string $key
     * @param int $limit
     * @param string $action
     * @param string $domains
     * @param bool $publish
     * @return array
     * @throws InvalidArgumentException
     * @throws GuzzleException
     */
    private function domainRequest(
        string $path,
        string $key,
        int $limit,
        string $action,
        string $domains,
        bool $publish
    ): array {
        $params = ['action' => $action];
        if ($action !== 'get') {
            if (!in_array($action, ['add', 'delete', 'set'], true)) {
                throw new InvalidArgumentException('域名操作无效');
            }
            $unique = [];
            foreach (explode("\n", strtolower($domains)) as $line) {
                $domain = trim($line);
                if ($domain === '') {
                    continue;
                }
                if (!filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
                    || strpos($domain, '.') === false || substr($domain, -1) === '.'
                    || filter_var($domain, FILTER_VALIDATE_IP)) {
                    throw new InvalidArgumentException('请每行填写一个域名，不含协议、端口或路径：' . $domain);
                }
                $unique[$domain] = true;
            }
            if (!$unique || count($unique) > $limit) {
                throw new InvalidArgumentException("请提交 1 至 {$limit} 个域名");
            }
            $params[$key] = implode(';', array_keys($unique));
            $params['is_modify_published_together'] = $publish;
        }
        $data = $this->platformRequest('POST', 'cgi-bin/component/' . $path, $params);
        if (!$data['errcode'] && $action === 'get' && !is_string($data['testing_' . $key] ?? null)) {
            throw new UnexpectedValueException('微信未返回测试版域名');
        }
        return $data;
    }

    /**
     * 使用平台令牌。管理接口要求查询键 access_token，与 SDK 默认键不同。
     * @param string $method
     * @param string $path
     * @param array $params
     * @param string $listKey 列表接口可省略成功码
     * @return array
     * @throws GuzzleException
     * @throws UnexpectedValueException
     */
    private function platformRequest(string $method, string $path, array $params = [], string $listKey = ''): array
    {
        $token = $this->openApp['access_token']->getToken()['component_access_token'] ?? '';
        if (!$token) {
            throw new UnexpectedValueException('缺少平台令牌');
        }
        $options = ['query' => ['access_token' => $token]];
        if ($params) {
            $options['json'] = $params;
        }
        $response = $this->openApp['http_client']->request($method, $path, $options);
        $data = json_decode((string) $response->getBody(), true);
        if (!is_array($data) || (array_key_exists('errcode', $data) && !is_numeric($data['errcode']))
            || ($listKey === '' && !isset($data['errcode']))) {
            throw new UnexpectedValueException('微信接口返回格式异常');
        }
        if ($listKey !== '' && empty($data['errcode']) && !is_array($data[$listKey] ?? null)) {
            throw new UnexpectedValueException('微信未返回有效列表');
        }
        return $data;
    }
}
