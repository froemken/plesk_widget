<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Widget;

use StefanFroemken\PleskWidget\Client\ExtensionSettingException;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use StefanFroemken\PleskWidget\Plesk\Site;
use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use StefanFroemken\PleskWidget\Service\PleskSiteService;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

final readonly class PhpWidget implements WidgetRendererInterface
{
    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private BackendViewFactory $backendViewFactory,
        private PleskServerRecordService $pleskServerRecordService,
        private PleskClientFactory $pleskClientFactory,
        private PleskSiteService $pleskSiteService,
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
            content: $view->render('Widget/Php'),
            label: $this->configuration->getTitle(),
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

        return $this->loadPhpSettings($variables, $resolution->record);
    }

    /**
     * @param array<string, mixed> $variables
     * @return array<string, mixed>
     */
    private function loadPhpSettings(array $variables, Record $pleskServerRecord): array
    {
        $domain = (string)$pleskServerRecord->get('domain');
        if ($domain === '') {
            $variables['error'] = 'You have to select a domain name in extension settings of EXT:plesk-widget.';
            return $variables;
        }

        try {
            $pleskClient = $this->pleskClientFactory->create($pleskServerRecord);
            $site = $this->pleskSiteService->getSiteByName($domain, $pleskClient);
            if (!$site instanceof Site) {
                $variables['error'] = 'Plesk API can not retrieve domain information for ' . $domain;
                return $variables;
            }

            $variables['domain'] = $domain;
            $variables['hosting'] = $this->pleskSiteService->getHosting($site, $pleskClient);
        } catch (ExtensionSettingException $extensionSettingException) {
            $variables['error'] = $extensionSettingException->getMessage();
        }

        return $variables;
    }
}
