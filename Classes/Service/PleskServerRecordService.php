<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Service;

use Doctrine\DBAL\Exception;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\HiddenRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;

readonly class PleskServerRecordService
{
    private const TABLE = 'tx_pleskwidget_server';

    public function __construct(
        private RecordFactory $recordFactory,
        private ConnectionPool $connectionPool,
        private LoggerInterface $logger,
    ) {}

    public function createServerSettingDefinition(): SettingDefinition
    {
        return new SettingDefinition(
            key: 'pleskServer',
            type: 'int',
            default: 0,
            label: 'plesk_widget.widget:pleskServer',
            description: 'plesk_widget.widget:pleskServer.description',
            enum: $this->getPleskServerRecordsEnum(),
        );
    }

    public function resolveFromContext(WidgetContext $context): PleskServerResolution
    {
        $pleskServerRecordUid = (int)$context->settings->get('pleskServer');
        if ($pleskServerRecordUid === 0) {
            return new PleskServerResolution(
                error: 'Please use the configuration icon to select a Plesk server record '
                    . 'created on the TYPO3 root page (ID 0).',
            );
        }

        $pleskServerRecord = $this->getPleskServerRecord($pleskServerRecordUid);
        if (!$pleskServerRecord instanceof Record) {
            return new PleskServerResolution(
                error: 'The selected Plesk server record (ID: ' . $pleskServerRecordUid . ') was not found.',
            );
        }

        return new PleskServerResolution(record: $pleskServerRecord);
    }

    /**
     * @return array<int, Record>
     */
    public function getPleskServerRecords(): array
    {
        $queryBuilder = $this->getQueryBuilder();
        $queryResult = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->executeQuery();

        $pleskServerRecords = [];

        try {
            while ($pleskServer = $queryResult->fetchAssociative()) {
                BackendUtility::workspaceOL(self::TABLE, $pleskServer);
                if (!is_array($pleskServer)) {
                    continue;
                }

                $record = $this->recordFactory->createFromDatabaseRow(
                    self::TABLE,
                    $pleskServer,
                );
                if ($record instanceof Record) {
                    $pleskServerRecords[(int)$pleskServer['uid']] = $record;
                }
            }
        } catch (Exception $e) {
            $this->logger->error('Failed to fetch Plesk server records: ' . $e->getMessage(), ['exception' => $e]);
        }

        return $pleskServerRecords;
    }

    /**
     * @return array<int, string>
     */
    public function getPleskServerRecordsEnum(): array
    {
        $pleskServerRecords = $this->getPleskServerRecords();
        if ($pleskServerRecords === []) {
            return [];
        }

        $optionsForEnum = [
            0 => 'Please select a record',
        ];
        foreach ($pleskServerRecords as $pleskServerRecord) {
            $optionsForEnum[$pleskServerRecord->getUid()] = (string)$pleskServerRecord->get('title');
        }

        return $optionsForEnum;
    }

    public function getPleskServerRecord(int $pleskServerRecordUid): ?Record
    {
        return $this->getPleskServerRecords()[$pleskServerRecordUid] ?? null;
    }

    /**
     * Return TYPO3 QueryBuilder incl. hidden restriction as we do not
     * want to show hidden records in dashboard widget configuration.
     */
    private function getQueryBuilder(): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder
            ->getRestrictions()
            ->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class))
            ->add(GeneralUtility::makeInstance(HiddenRestriction::class))
            ->add(GeneralUtility::makeInstance(WorkspaceRestriction::class));

        return $queryBuilder;
    }
}
