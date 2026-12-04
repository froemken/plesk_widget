<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Widget;

use Psr\Http\Message\ResponseInterface;
use StefanFroemken\PleskWidget\Client\ExtensionSettingException;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

readonly class DomainLogsWidget implements WidgetRendererInterface
{
    private const REST_API_WARNING = 'Domain Logs require Plesk Obsidian 18.0.79+ with "Ability to use REST API" enabled.';

    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private BackendViewFactory $backendViewFactory,
        private PleskServerRecordService $pleskServerRecordService,
        private PleskClientFactory $pleskClientFactory,
        private RequestFactory $requestFactory,
    ) {}

    public function getSettingsDefinitions(): array
    {
        return [
            new SettingDefinition(
                key: 'pleskServer',
                type: 'int',
                default: 0,
                label: 'plesk_widget.widget:pleskServer',
                description: 'plesk_widget.widget:pleskServer.description',
                enum: $this->pleskServerRecordService->getPleskServerRecordsEnum(),
            ),
        ];
    }

    public function renderWidget(WidgetContext $context): WidgetResult
    {
        $view = $this->backendViewFactory->create($context->request);
        $view->assignMultiple($this->resolveWidgetVariables($context));

        return new WidgetResult(
            content: $view->render('Widget/DomainLogs'),
            label: $context->configuration->getTitle(),
            refreshable: true,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveWidgetVariables(WidgetContext $context): array
    {
        $variables = [
            'configuration' => $context->configuration,
            'error' => '',
            'entries' => [],
        ];

        $pleskServerRecordUid = (int)$context->settings->get('pleskServer');
        if ($pleskServerRecordUid === 0) {
            $variables['error'] = 'Please use the configuration icon to select a Plesk server record '
                . 'created on the TYPO3 root page (ID 0).';
            return $variables;
        }

        $pleskServerRecord = $this->pleskServerRecordService->getPleskServerRecord($pleskServerRecordUid);
        if (!$pleskServerRecord instanceof Record) {
            $variables['error'] = 'The selected Plesk server record (ID: ' . $pleskServerRecordUid . ') was not found.';
            return $variables;
        }

        return $this->loadLogs($variables, $pleskServerRecord);
    }

    /**
     * @param array<string, mixed> $variables
     * @return array<string, mixed>
     */
    private function loadLogs(array $variables, Record $pleskServerRecord): array
    {
        $domain = trim((string)$pleskServerRecord->get('domain'));
        if ($domain === '') {
            $variables['error'] = 'You have to select a domain name in extension settings of EXT:plesk-widget.';
            return $variables;
        }

        if (preg_match('/^[a-z0-9.-]+$/i', $domain) !== 1 || str_contains($domain, '..')) {
            $variables['error'] = 'Invalid domain name configured on the Plesk server record.';
            return $variables;
        }

        try {
            $apiKey = $this->pleskClientFactory->getApiKey($pleskServerRecord);
            $verifySsl = (bool)$pleskServerRecord->get('verify_ssl');
            $baseUrl = 'https://' . $pleskServerRecord->get('host') . ':' . (int)$pleskServerRecord->get('port');
            $domainInfo = $this->fetchDomainInfo($baseUrl, $domain, $apiKey, $verifySsl);
            $variables['domain'] = $domain;
            $variables['entries'] = $this->fetchErrorLogEntries($baseUrl, $domainInfo, $domain, $apiKey, $verifySsl);
        } catch (ExtensionSettingException|\RuntimeException $exception) {
            $variables['error'] = $exception->getMessage();
        }

        return $variables;
    }

    /**
     * @return array{id: int, wwwRoot: string}
     */
    private function fetchDomainInfo(string $baseUrl, string $domain, string $apiKey, bool $verifySsl): array
    {
        $url = $baseUrl . '/api/v2/domains?' . http_build_query(['name' => $domain]);
        $data = $this->requestJson($url, 'GET', $apiKey, $verifySsl);
        $domainId = (int)($data[0]['id'] ?? 0);
        $wwwRoot = (string)($data[0]['www_root'] ?? '');

        if ($domainId === 0) {
            throw new \RuntimeException('Domain "' . $domain . '" was not found via Plesk REST API.', 1764890101);
        }

        return [
            'id' => $domainId,
            'wwwRoot' => $wwwRoot,
        ];
    }

    /**
     * @param array{id: int, wwwRoot: string} $domainInfo
     * @return list<array<string, string>>
     */
    private function fetchErrorLogEntries(string $baseUrl, array $domainInfo, string $domain, string $apiKey, bool $verifySsl): array
    {
        $logPath = $this->buildErrorLogPath($domainInfo['wwwRoot'], $domain);
        $data = $this->requestJson(
            $baseUrl . '/api/v2/domains/' . $domainInfo['id'] . '/exec',
            'POST',
            $apiKey,
            $verifySsl,
            ['command' => ['tail', '-n', '5', $logPath]],
        );

        if ((int)($data['code'] ?? 1) !== 0) {
            $stderr = trim((string)($data['stderr'] ?? ''));
            throw new \RuntimeException($stderr !== '' ? $stderr : 'Could not read error_log via Plesk exec.', 1764890105);
        }

        $lines = array_values(array_filter(explode("\n", (string)($data['stdout'] ?? '')), static fn(string $line): bool => trim($line) !== ''));

        return array_map(
            static fn(string $line): array => ['path' => 'error_log', 'line' => $line],
            $lines,
        );
    }

    private function buildErrorLogPath(string $wwwRoot, string $domain): string
    {
        if (preg_match('#^(/var/www/vhosts/[^/]+)/#', $wwwRoot, $matches) === 1) {
            return $matches[1] . '/logs/' . $domain . '/error_log';
        }

        return '../logs/' . $domain . '/error_log';
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<int|string, mixed>
     */
    private function requestJson(string $url, string $method, string $apiKey, bool $verifySsl, ?array $payload = null): array
    {
        $options = [
            'headers' => [
                'X-API-Key' => $apiKey,
                'Accept' => 'application/json',
            ],
            'verify' => $verifySsl,
            'timeout' => 15,
            'http_errors' => false,
        ];
        if ($payload !== null) {
            $options['headers']['Content-Type'] = 'application/json';
            $options['body'] = json_encode($payload, JSON_THROW_ON_ERROR);
        }

        try {
            $response = $this->requestFactory->request($url, $method, $options);
        } catch (\Throwable $exception) {
            throw new \RuntimeException('Plesk REST API request failed: ' . $exception->getMessage(), 1764890102, $exception);
        }

        return $this->decodeResponse($response);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function decodeResponse(ResponseInterface $response): array
    {
        $statusCode = $response->getStatusCode();
        if ($statusCode === 403 || $statusCode === 404) {
            throw new \RuntimeException(self::REST_API_WARNING, 1764890103);
        }
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new \RuntimeException('Plesk REST API returned HTTP ' . $statusCode . '.', 1764890104);
        }

        $decoded = json_decode((string)$response->getBody(), true);
        return is_array($decoded) ? $decoded : [];
    }
}
