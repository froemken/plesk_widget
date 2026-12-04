<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Upgrades;

use Psr\Log\LoggerInterface;
use StefanFroemken\PleskWidget\PasswordPolicy\Validator\PleskPasswordValidator;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Crypto\Cipher\CipherService;
use TYPO3\CMS\Core\Crypto\Cipher\CipherValue;
use TYPO3\CMS\Core\Crypto\Cipher\KeyFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[UpgradeWizard('pleskWidget_migrateCredentialsToToken')]
final readonly class MigrateCredentialsToTokenUpgradeWizard implements UpgradeWizardInterface
{
    private const TABLE = 'tx_pleskwidget_server';

    public function __construct(
        private ConnectionPool $connectionPool,
        private CipherService $cipherService,
        private KeyFactory $keyFactory,
        private LoggerInterface $logger,
    ) {}

    public function getTitle(): string
    {
        return 'Migrate Plesk server credentials to Secret Key (token)';
    }

    public function getDescription(): string
    {
        return 'Fetches a Plesk API Secret Key (token) for existing server records that still have username and password stored, and stores the encrypted token.';
    }

    /**
     * @return list<class-string>
     */
    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    public function updateNecessary(): bool
    {
        if (!$this->hasRequiredColumns()) {
            return false;
        }

        return $this->getRecordsToMigrate() !== [];
    }

    public function executeUpdate(): bool
    {
        if (!$this->hasRequiredColumns()) {
            return true;
        }

        $allSucceeded = true;
        foreach ($this->getRecordsToMigrate() as $record) {
            if (!$this->migrateRecord($record)) {
                $allSucceeded = false;
            }
        }

        return $allSucceeded;
    }

    private function hasRequiredColumns(): bool
    {
        $schemaManager = $this->connectionPool->getConnectionForTable(self::TABLE)->createSchemaManager();
        $columns = $schemaManager->listTableColumns(self::TABLE);

        return isset($columns['username'], $columns['password'], $columns['token']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getRecordsToMigrate(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $queryBuilder
            ->select('uid', 'username', 'password')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('token', $queryBuilder->createNamedParameter('')),
                $queryBuilder->expr()->neq('username', $queryBuilder->createNamedParameter('')),
                $queryBuilder->expr()->neq('password', $queryBuilder->createNamedParameter('')),
            )
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /**
     * @param array<string, mixed> $record
     */
    private function migrateRecord(array $record): bool
    {
        $uid = (int)($record['uid'] ?? 0);
        if ($uid <= 0) {
            return false;
        }

        try {
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start(
                [
                    self::TABLE => [
                        $uid => [
                            'username' => (string)$record['username'],
                            'password' => $this->decryptPassword((string)$record['password']),
                        ],
                    ],
                ],
                [],
                $this->getBackendUser(),
            );
            $dataHandler->process_datamap();

            if ($dataHandler->errorLog !== []) {
                $this->logger->error('Failed to migrate Plesk server record ' . $uid . ': ' . implode('; ', $dataHandler->errorLog));
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            $this->logger->error('Exception migrating Plesk server record ' . $uid . ': ' . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }

    private function decryptPassword(string $encryptedPassword): string
    {
        if ($encryptedPassword === '') {
            return '';
        }

        try {
            $secretKey = $this->keyFactory->deriveSharedKeyFromEncryptionKey(PleskPasswordValidator::ENCRYPTION_SEED);
            $cipherValue = CipherValue::fromSerialized($encryptedPassword);

            return $this->cipherService->decrypt($cipherValue, $secretKey);
        } catch (\Exception) {
            return $encryptedPassword;
        }
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        if (($GLOBALS['BE_USER'] ?? null) instanceof BackendUserAuthentication) {
            return $GLOBALS['BE_USER'];
        }

        $backendUser = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $backendUser->user = [
            'uid' => 0,
            'username' => '_upgrade_wizard_',
            'admin' => 1,
            'workspace_id' => 0,
        ];

        return $backendUser;
    }
}
