<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Widget;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

readonly class DatabaseWidget implements WidgetRendererInterface
{
    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private BackendViewFactory $backendViewFactory,
        private PleskServerRecordService $pleskServerRecordService,
        private PleskClientFactory $pleskClientFactory,
        private ConnectionPool $connectionPool,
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
            content: $view->render('Widget/Database'),
            label: $context->configuration->getTitle(),
            refreshable: true,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveWidgetVariables(WidgetContext $context): array
    {
        $connection = $this->connectionPool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
        $dbName = (string)$connection->getDatabase();
        $platform = $connection->getDatabasePlatform();
        $isMySqlCompatible = $platform instanceof AbstractMySQLPlatform;

        $variables = [
            'configuration' => $context->configuration,
            'dbName' => $dbName !== '' ? $dbName : '-',
            'isMySqlCompatible' => $isMySqlCompatible,
            'platformName' => $this->resolvePlatformName($platform),
        ];

        if ($isMySqlCompatible) {
            $variables = array_merge($variables, $this->resolveMySqlMetrics($connection));
        }

        $pleskServerRecordUid = (int)$context->settings->get('pleskServer');

        return array_merge($variables, $this->resolvePleskDatabaseInfo($pleskServerRecordUid, $dbName));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveMySqlMetrics(Connection $connection): array
    {
        $tables = $connection->executeQuery('SHOW TABLE STATUS')->fetchAllAssociative();
        $dataSize = 0;
        $indexSize = 0;

        foreach ($tables as $table) {
            $dataSize += (int)($table['Data_length'] ?? 0);
            $indexSize += (int)($table['Index_length'] ?? 0);
        }

        return [
            'version' => $this->fetchMySqlVersion($connection),
            'tableCount' => count($tables),
            'dataSize' => $this->formatBytes($dataSize),
            'indexSize' => $this->formatBytes($indexSize),
            'totalSize' => $this->formatBytes($dataSize + $indexSize),
        ];
    }

    private function fetchMySqlVersion(Connection $connection): string
    {
        $row = $connection->executeQuery("SHOW VARIABLES LIKE 'version'")->fetchAssociative();
        if (is_array($row) && isset($row['Value']) && (string)$row['Value'] !== '') {
            return (string)$row['Value'];
        }

        $fallback = $connection->executeQuery('SELECT VERSION()')->fetchOne();

        return $fallback !== false ? (string)$fallback : '';
    }

    private function resolvePlatformName(AbstractPlatform $platform): string
    {
        if ($platform instanceof SQLitePlatform) {
            return 'SQLite';
        }

        if ($platform instanceof PostgreSQLPlatform) {
            return 'PostgreSQL';
        }

        return basename(str_replace('\\', '/', $platform::class));
    }

    /**
     * @return array<string, int|string>
     */
    private function resolvePleskDatabaseInfo(int $pleskServerRecordUid, string $dbName): array
    {
        if ($pleskServerRecordUid <= 0 || $dbName === '') {
            return [];
        }

        try {
            $pleskServerRecord = $this->pleskServerRecordService->getPleskServerRecord($pleskServerRecordUid);
            if (!$pleskServerRecord instanceof Record) {
                return [];
            }

            $pleskClient = $this->pleskClientFactory->create($pleskServerRecord);
            $databaseInfo = $pleskClient->database()->get('name', $dbName);

            return [
                'pleskDbId' => $databaseInfo->id,
                'pleskDbType' => $databaseInfo->type,
            ];
        } catch (\Throwable) {
            return [];
        }
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $value = (float)max(0, $bytes);
        $unitIndex = 0;

        while ($value >= 1024 && $unitIndex < count($units) - 1) {
            $value /= 1024;
            $unitIndex++;
        }

        return number_format($value, 2, '.', '') . ' ' . $units[$unitIndex];
    }
}
