<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Widget;

use StefanFroemken\PleskWidget\DataProvider\WebspaceDataProvider;
use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Dashboard\Widgets\EventDataInterface;
use TYPO3\CMS\Dashboard\Widgets\JavaScriptInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

final class WebspaceWidget implements WidgetRendererInterface, EventDataInterface, JavaScriptInterface
{
    /**
     * Stateless is not possible here, as we need this widget context in getEventData later.
     */
    private ?WidgetContext $widgetContext = null;

    public function __construct(
        private readonly WidgetConfigurationInterface $configuration,
        private readonly PleskServerRecordService $pleskServerRecordService,
        private readonly BackendViewFactory $backendViewFactory,
        private readonly WebspaceDataProvider $dataProvider,
    ) {}

    public function getSettingsDefinitions(): array
    {
        return [
            $this->pleskServerRecordService->createServerSettingDefinition(),
            new SettingDefinition(
                key: 'unit',
                type: 'string',
                default: '%',
                label: 'plesk_widget.widget:unit',
                description: 'plesk_widget.widget:unit.description',
                enum: [
                    '%' => 'Percentage',
                    'mb' => 'MegaByte',
                    'gb' => 'GigaByte',
                ],
            ),
        ];
    }

    public function renderWidget(WidgetContext $context): WidgetResult
    {
        $this->widgetContext = $context;
        $resolution = $this->pleskServerRecordService->resolveFromContext($context);

        $view = $this->backendViewFactory->create($context->request);
        $view->assignMultiple([
            'configuration' => $context->configuration,
            'error' => $resolution->error,
        ]);

        return new WidgetResult(
            content: $view->render('Widget/Webspace'),
            label: $this->configuration->getTitle(),
            refreshable: true,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getEventData(): array
    {
        if (!$this->widgetContext instanceof WidgetContext) {
            return [];
        }

        $resolution = $this->pleskServerRecordService->resolveFromContext($this->widgetContext);
        $unitSetting = (string)$this->widgetContext->settings->get('unit');
        $displayUnit = DisplayUnit::tryFrom($unitSetting) ?? DisplayUnit::Percentage;

        return [
            'graphConfig' => [
                'type' => 'doughnut',
                'options' => [
                    'maintainAspectRatio' => false,
                    'plugins' => [
                        'legend' => [
                            'display' => true,
                            'position' => 'bottom',
                        ],
                        'title' => [
                            'display' => true,
                            'text' => 'Usage in ' . $displayUnit->getLabel(),
                        ],
                        'tooltip' => [
                            'enabled' => true,
                        ],
                    ],
                    'cutoutPercentage' => 60,
                ],
                'data' => $this->dataProvider->getChartData($resolution->record, $this->widgetContext),
            ],
        ];
    }

    public function getJavaScriptModuleInstructions(): array
    {
        return [
            JavaScriptModuleInstruction::create('@typo3/dashboard/contrib/chartjs.js'),
            JavaScriptModuleInstruction::create('@typo3/dashboard/chart-initializer.js'),
        ];
    }
}
