<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Widget;

use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

readonly class CertificateWidget implements WidgetRendererInterface
{
    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private BackendViewFactory $backendViewFactory,
        private PleskServerRecordService $pleskServerRecordService,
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
            content: $view->render('Widget/Certificate'),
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

        return $this->loadCertificateData($variables, $pleskServerRecord);
    }

    /**
     * @param array<string, mixed> $variables
     * @return array<string, mixed>
     */
    private function loadCertificateData(array $variables, Record $pleskServerRecord): array
    {
        $domain = trim((string)$pleskServerRecord->get('domain'));
        if ($domain === '') {
            $variables['error'] = 'You have to select a domain name in extension settings of EXT:plesk-widget.';
            return $variables;
        }

        try {
            $variables['domain'] = $domain;
            $variables['certificate'] = $this->inspectLiveCertificate($domain);
        } catch (\RuntimeException $exception) {
            $variables['error'] = $exception->getMessage();
        }

        return $variables;
    }

    /**
     * @return array<string, mixed>
     */
    private function inspectLiveCertificate(string $domain): array
    {
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
        $stream = @stream_socket_client('ssl://' . $domain . ':443', $errorCode, $errorMessage, 5, STREAM_CLIENT_CONNECT, $context);
        if ($stream === false) {
            throw new \RuntimeException('Could not connect to ' . $domain . ':443 (' . $errorMessage . ').', 1764890001);
        }

        $params = stream_context_get_params($stream);
        fclose($stream);

        return $this->parseCertificate($params['options']['ssl']['peer_certificate'] ?? null, $domain);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseCertificate(mixed $certificate, string $domain): array
    {
        if ($certificate === null) {
            throw new \RuntimeException('No SSL certificate found for ' . $domain . '.', 1764890002);
        }

        $parsed = openssl_x509_parse($certificate);
        if (!is_array($parsed) || !isset($parsed['validTo_time_t'])) {
            throw new \RuntimeException('Unable to parse SSL certificate for ' . $domain . '.', 1764890003);
        }

        $validTo = (int)$parsed['validTo_time_t'];
        $daysRemaining = (int)floor(($validTo - time()) / 86400);

        return [
            'validUntil' => (new \DateTimeImmutable('@' . $validTo))->format('Y-m-d'),
            'daysRemaining' => $daysRemaining,
            'statusBadgeClass' => $this->resolveStatusBadgeClass($daysRemaining),
            'statusLabel' => $this->resolveStatusLabel($daysRemaining),
            'issuer' => $this->extractIssuer($parsed['issuer'] ?? []),
        ];
    }

    private function resolveStatusBadgeClass(int $daysRemaining): string
    {
        return match (true) {
            $daysRemaining > 30 => 'badge-success',
            $daysRemaining >= 8 => 'badge-warning',
            default => 'badge-danger',
        };
    }

    private function resolveStatusLabel(int $daysRemaining): string
    {
        if ($daysRemaining < 0) {
            return 'Expired';
        }

        return $daysRemaining === 1 ? '1 day left' : $daysRemaining . ' days left';
    }

    /**
     * @param array<string, mixed> $issuer
     */
    private function extractIssuer(array $issuer): string
    {
        $value = $issuer['O'] ?? $issuer['CN'] ?? 'Unknown';
        if (is_array($value)) {
            return (string)($value[0] ?? 'Unknown');
        }

        return (string)$value;
    }
}
