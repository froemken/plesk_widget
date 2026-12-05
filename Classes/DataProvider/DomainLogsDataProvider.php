<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\DataProvider;

use Psr\Http\Message\ResponseInterface;
use StefanFroemken\PleskWidget\Client\ExtensionSettingException;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Http\RequestFactory;

readonly class DomainLogsDataProvider
{
    private const REST_API_WARNING = 'Domain Logs require Plesk Obsidian 18.0.79+ with "Ability to use REST API" enabled.';

    public function __construct(
        private PleskClientFactory $pleskClientFactory,
        private RequestFactory $requestFactory,
    ) {}

    /**
     * @return list<array<string, string>>
     * @throws ExtensionSettingException
     * @throws \RuntimeException
     */
    public function getErrorLogEntries(Record $pleskServerRecord, string $domain): array
    {
        $apiKey = $this->pleskClientFactory->getApiKey($pleskServerRecord);
        $verifySsl = (bool)$pleskServerRecord->get('verify_ssl');
        $baseUrl = 'https://' . $pleskServerRecord->get('host') . ':' . (int)$pleskServerRecord->get('port');
        $domainInfo = $this->fetchDomainInfo($baseUrl, $domain, $apiKey, $verifySsl);

        return $this->fetchErrorLogEntries($baseUrl, $domainInfo, $domain, $apiKey, $verifySsl);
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
    private function fetchErrorLogEntries(
        string $baseUrl,
        array $domainInfo,
        string $domain,
        string $apiKey,
        bool $verifySsl,
    ): array {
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
            throw new \RuntimeException(
                $stderr !== '' ? $stderr : 'Could not read error_log via Plesk exec.',
                1764890105,
            );
        }

        $lines = array_values(array_filter(
            explode("\n", (string)($data['stdout'] ?? '')),
            static fn(string $line): bool => trim($line) !== '',
        ));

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
    private function requestJson(
        string $url,
        string $method,
        string $apiKey,
        bool $verifySsl,
        ?array $payload = null,
    ): array {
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
