<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Client;

use PleskX\Api\Client;
use Psr\Log\LoggerInterface;
use StefanFroemken\PleskWidget\PasswordPolicy\Validator\PleskPasswordValidator;
use TYPO3\CMS\Core\Crypto\Cipher\CipherService;
use TYPO3\CMS\Core\Crypto\Cipher\CipherValue;
use TYPO3\CMS\Core\Crypto\Cipher\KeyFactory;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Utility\MathUtility;

readonly class PleskClientFactory
{
    public function __construct(
        private LoggerInterface $logger,
        private CipherService $cipherService,
        private KeyFactory $keyFactory,
    ) {}

    /**
     * @throws ExtensionSettingException
     */
    public function create(Record $record): Client
    {
        $apiKey = $this->getApiKey($record);

        $pleskClient = new Client(
            $record->get('host'),
            (int)$record->get('port'),
        );
        $pleskClient->setSecretKey($apiKey);

        return $pleskClient;
    }

    /**
     * @throws ExtensionSettingException
     */
    public function getApiKey(Record $record): string
    {
        if ($this->validateRecord($record) === false) {
            throw new ExtensionSettingException(
                'Incomplete plesk widget extension settings. See logs for more details',
                1736610959,
            );
        }

        return $this->resolveToken((string)$record->get('token'));
    }

    private function resolveToken(string $encryptedToken): string
    {
        if ($encryptedToken === '') {
            return '';
        }

        try {
            $secretKey = $this->keyFactory->deriveSharedKeyFromEncryptionKey(PleskPasswordValidator::ENCRYPTION_SEED);
            $cipherValue = CipherValue::fromSerialized($encryptedToken);

            return $this->cipherService->decrypt($cipherValue, $secretKey);
        } catch (\Exception $e) {
            // If decryption fails, assume the token is still in plain text.
            $this->logger->debug('Failed to decrypt Plesk token, falling back to raw value: ' . $e->getMessage());

            return $encryptedToken;
        }
    }

    private function validateRecord(Record $record): bool
    {
        $host = trim((string)$record->get('host'));
        if (!$this->isValidHost($host)) {
            $this->logger->error('Plesk host must be a valid hostname or public IP address');
            return false;
        }

        if (!MathUtility::canBeInterpretedAsInteger($record->get('port'))) {
            $this->logger->error('Plesk server port must be a valid integer');
            return false;
        }

        if ($record->get('token') === '') {
            $this->logger->error('Plesk token must not be empty');
            return false;
        }

        return true;
    }

    private function isValidHost(string $host): bool
    {
        if ($host === '' || strtolower($host) === 'localhost') {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
