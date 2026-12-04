<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Widget;

use StefanFroemken\PleskWidget\DataProvider\CertificateDataProvider;
use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

final readonly class CertificateWidget implements WidgetRendererInterface
{
    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private BackendViewFactory $backendViewFactory,
        private PleskServerRecordService $pleskServerRecordService,
        private CertificateDataProvider $dataProvider,
    ) {}

    public function getSettingsDefinitions(): array
    {
        return [
            $this->pleskServerRecordService->createServerSettingDefinition(),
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

        $resolution = $this->pleskServerRecordService->resolveFromContext($context);
        if (!$resolution->record instanceof Record) {
            $variables['error'] = $resolution->error;
            return $variables;
        }

        return $this->loadCertificateData($variables, $resolution->record);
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
            $variables['certificate'] = $this->dataProvider->inspectLiveCertificate($domain);
        } catch (\RuntimeException $exception) {
            $variables['error'] = $exception->getMessage();
        }

        return $variables;
    }
}
