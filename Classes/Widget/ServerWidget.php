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
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Dashboard\Widgets\Provider\ButtonProvider;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

final readonly class ServerWidget implements WidgetRendererInterface
{
    // External endpoint used to determine the public IP address of the server.
    private const EXTERNAL_IP_URL = 'https://ipecho.net/plain';

    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private BackendViewFactory $backendViewFactory,
        private PleskServerRecordService $pleskServerRecordService,
        private ServerDataProvider $dataProvider,
        private PleskClientFactory $pleskClientFactory,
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
            content: $view->render('Widget/Server'),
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

        try {
            return array_merge($variables, $this->loadWidgetData($resolution->record));
        } catch (ExtensionSettingException $extensionSettingException) {
            $variables['error'] = $extensionSettingException->getMessage();
            return $variables;
        }
    }

    /**
     * @return array<string, mixed>
     * @throws ExtensionSettingException
     */
    private function loadWidgetData(Record $pleskServerRecord): array
    {
        $pleskClient = $this->pleskClientFactory->create($pleskServerRecord);
        $externalIpAddress = $this->getExternalIpAddress();

        $data = [
            'pleskHost' => $pleskClient->getHost() . ':' . $pleskClient->getPort(),
            'customer' => $this->dataProvider->getCustomer($pleskClient),
            'externalIpAddress' => $externalIpAddress,
        ];

        if ($this->getBackendUser()?->isAdmin()) {
            $data['button'] = $this->getButtonProvider($pleskClient, $pleskServerRecord, $externalIpAddress);
        }

        return $data;
    }

    private function getBackendUser(): ?BackendUserAuthentication
    {
        return ($GLOBALS['BE_USER'] ?? null) instanceof BackendUserAuthentication
            ? $GLOBALS['BE_USER']
            : null;
    }

    private function getButtonProvider(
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
        return trim((string)GeneralUtility::makeInstance(RequestFactory::class)->request(self::EXTERNAL_IP_URL)->getBody()->getContents());
    }
}
