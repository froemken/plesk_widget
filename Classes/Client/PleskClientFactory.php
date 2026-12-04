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
use StefanFroemken\PleskWidget\Service\PleskTokenCipherService;
use StefanFroemken\PleskWidget\Validator\PleskHostValidator;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Utility\MathUtility;

readonly class PleskClientFactory
{
    public function __construct(
        private LoggerInterface $logger,
        private PleskTokenCipherService $tokenCipherService,
        private PleskHostValidator $hostValidator,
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

        return $this->tokenCipherService->decrypt((string)$record->get('token'));
    }

    private function validateRecord(Record $record): bool
    {
        $host = trim((string)$record->get('host'));
        if (!$this->hostValidator->isValid($host)) {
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
}
