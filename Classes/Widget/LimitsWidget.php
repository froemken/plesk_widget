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
use StefanFroemken\PleskWidget\DataProvider\LimitsDataProvider;
use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

final readonly class LimitsWidget implements WidgetRendererInterface
{
    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private BackendViewFactory $backendViewFactory,
        private PleskServerRecordService $pleskServerRecordService,
        private LimitsDataProvider $dataProvider,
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
            content: $view->render('Widget/Limits'),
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
            'items' => [],
        ];

        $resolution = $this->pleskServerRecordService->resolveFromContext($context);
        if (!$resolution->record instanceof Record) {
            $variables['error'] = $resolution->error;
            return $variables;
        }

        return $this->loadLimits($variables, $resolution->record);
    }

    /**
     * @param array<string, mixed> $variables
     * @return array<string, mixed>
     */
    private function loadLimits(array $variables, Record $pleskServerRecord): array
    {
        try {
            $items = $this->dataProvider->getLimits($pleskServerRecord);
            if ($items === []) {
                $variables['error'] = 'Plesk API could not retrieve subscription limits.';
            } else {
                $variables['items'] = $items;
            }
        } catch (ExtensionSettingException|\Exception $exception) {
            $variables['error'] = $exception->getMessage();
        }

        return $variables;
    }
}
