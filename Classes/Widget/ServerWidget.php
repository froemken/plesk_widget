<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Widget;

use PleskX\Api\Client;
use StefanFroemken\PleskWidget\Client\ExtensionSettingException;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use StefanFroemken\PleskWidget\DataProvider\ServerDataProvider;
use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use StefanFroemken\PleskWidget\Service\PleskSiteService;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Dashboard\Widgets\Provider\ButtonProvider;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

readonly class ServerWidget implements WidgetRendererInterface
{
    // External endpoint used to determine the public IP address of the server.
    private const EXTERNAL_IP_URL = 'https://ipecho.net/plain';

    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private BackendViewFactory $backendViewFactory,
        private PleskServerRecordService $pleskServerRecordService,
        private ServerDataProvider $dataProvider,
        private PleskClientFactory $pleskClientFactory,
        private PleskSiteService $pleskSiteService,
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

        $variables = [
            'configuration' => $context->configuration,
            'error' => '',
        ];

        $pleskServerRecordUid = (int)$context->settings->get('pleskServer');

        if ($pleskServerRecordUid === 0) {
            $variables['error'] = 'Please use the configuration icon to select a Plesk server record '
                . 'created on the TYPO3 root page (ID 0).';
        } elseif (
            ($pleskServerRecord = $this->pleskServerRecordService->getPleskServerRecord($pleskServerRecordUid))
            && !$pleskServerRecord instanceof Record
        ) {
            $variables['error'] = 'The selected Plesk server record (ID: ' . $pleskServerRecordUid . ') was not found.';
        } else {
            try {
                $variables = array_merge($variables, $this->loadWidgetData($pleskServerRecord));
            } catch (ExtensionSettingException $extensionSettingException) {
                $variables['error'] = $extensionSettingException->getMessage();
            }
        }

        $view->assignMultiple($variables);

        return new WidgetResult(
            content: $view->render('Widget/Server'),
            label: $context->configuration->getTitle(),
            refreshable: true,
        );
    }

    private function loadWidgetData(Record $pleskServerRecord): array
    {
        $pleskClient = $this->pleskClientFactory->create($pleskServerRecord);
        $externalIpAddress = $this->getExternalIpAddress();

        $data = [
            'pleskHost' => $pleskClient->getHost() . ':' . $pleskClient->getPort(),
            'customer' => $this->dataProvider->getCustomer($pleskClient),
            'externalIpAddress' => $externalIpAddress,
        ];

        if ($this->getBackendUser()->isAdmin()) {
            $data['button'] = $this->getButtonProvider($pleskClient, $pleskServerRecord, $externalIpAddress);
        }

        $domain = (string)$pleskServerRecord->get('domain');
        if ($domain !== '') {
            $hosting = $this->pleskSiteService->getSiteByName($domain, $pleskClient)?->getHosting();
            $certificateName = (string)($hosting?->getProperties()['certificate_name'] ?? '');
            if ($certificateName !== '') {
                $data['certificateName'] = $certificateName;
            }
        }

        return $data;
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }

    protected function getButtonProvider(
        Client $pleskClient,
        Record $pleskServerRecord,
        string $externalIpAddress,
    ): ButtonProvider {
        return GeneralUtility::makeInstance(
            ButtonProvider::class,
            'Login to Plesk',
            $this->dataProvider->getLoginLink($pleskClient, $pleskServerRecord, $externalIpAddress),
            '_blank',
        );
    }

    /**
     * Resolves the public IP address of the server via an external service.
     * This also works reliably inside containerized environments such as
     * DDEV or Docker.
     */
    private function getExternalIpAddress(): string
    {
        return trim((string)GeneralUtility::getUrl(self::EXTERNAL_IP_URL));
    }
}
