<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Hook;

use GuzzleHttp\Exception\RequestException;
use Psr\Log\LoggerInterface;
use StefanFroemken\PleskWidget\PasswordPolicy\Validator\PleskPasswordValidator;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Crypto\Cipher\CipherService;
use TYPO3\CMS\Core\Crypto\Cipher\KeyFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\PasswordPolicy\PasswordPolicyAction;
use TYPO3\CMS\Core\PasswordPolicy\PasswordPolicyValidator;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;

final readonly class DataHandlerHook
{
    private const TABLE = 'tx_pleskwidget_server';

    public function __construct(
        private CipherService $cipherService,
        private KeyFactory $keyFactory,
        private FlashMessageService $flashMessageService,
        private LanguageServiceFactory $languageServiceFactory,
        private TcaSchemaFactory $tcaSchemaFactory,
        private ConnectionPool $connectionPool,
        private RequestFactory $requestFactory,
        private LoggerInterface $logger,
    ) {}

    /**
     * Fetches a Plesk Secret Key if username and password are provided, removes
     * non-persistent credential fields, and validates the token length.
     *
     * @param array<string, mixed>|null $incomingFieldArray
     */
    public function processDatamap_preProcessFieldArray(
        ?array &$incomingFieldArray,
        string $table,
        int|string $id,
        DataHandler $dataHandler,
    ): void {
        if ($table !== self::TABLE || !is_array($incomingFieldArray)) {
            return;
        }

        $username = trim((string)($incomingFieldArray['username'] ?? ''));
        $password = (string)($incomingFieldArray['password'] ?? '');
        unset($incomingFieldArray['username'], $incomingFieldArray['password']);

        if ($username !== '' && $password !== '') {
            $token = $this->fetchSecretKey($incomingFieldArray, $id, $username, $password);
            if ($token === null) {
                $incomingFieldArray = null;
                return;
            }
            $incomingFieldArray['token'] = $token;
        }

        if (isset($incomingFieldArray['token']) && (string)$incomingFieldArray['token'] !== '') {
            if (!$this->validateToken($incomingFieldArray)) {
                $incomingFieldArray = null;
            }
        }
    }

    /**
     * Encrypt token before storing it to the database.
     *
     * @param array<string, mixed>|bool|null $fieldArray
     */
    public function processDatamap_postProcessFieldArray(
        string $cmd,
        string $table,
        int|string $id,
        bool|null|array &$fieldArray,
        DataHandler $dataHandler,
    ): void {
        if (!is_array($fieldArray) || $table !== self::TABLE || !isset($fieldArray['token'])) {
            return;
        }

        $newToken = (string)$fieldArray['token'];
        if ($newToken === '') {
            return;
        }

        $fieldArray['token'] = $this->encrypt($newToken);
    }

    /**
     * @param array<string, mixed> $incomingFieldArray
     */
    private function fetchSecretKey(
        array $incomingFieldArray,
        int|string $id,
        string $username,
        string $password,
    ): ?string {
        [$host, $port, $verifySsl] = $this->resolveConnectionSettings($incomingFieldArray, $id);
        if (!$this->isValidHost($host)) {
            $this->enqueueErrorFlashMessage('Plesk host must be a valid hostname or public IP address.');
            return null;
        }

        try {
            $url = sprintf('https://%s:%d/api/v2/auth/keys', $host, $port);
            $response = $this->requestFactory->request($url, 'POST', [
                'auth' => [$username, $password],
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'body' => json_encode(['description' => 'TYPO3 plesk_widget'], JSON_THROW_ON_ERROR),
                'verify' => $verifySsl,
            ]);

            /** @var array<string, mixed> $payload */
            $payload = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $key = trim((string)($payload['key'] ?? ''));
            if ($key === '') {
                throw new \RuntimeException('Plesk REST API returned an empty key.', 1736610960);
            }

            return $key;
        } catch (\Throwable $e) {
            $message = $this->formatSecretKeyErrorMessage($e);
            $this->logger->error($message, ['exception' => $e]);
            $this->enqueueErrorFlashMessage($message);

            return null;
        }
    }

    private function formatSecretKeyErrorMessage(\Throwable $e): string
    {
        $statusCode = $e instanceof RequestException ? $e->getResponse()?->getStatusCode() : null;

        return match ($statusCode) {
            401 => 'Plesk authentication failed (HTTP 401). Please verify your username and password.',
            403, 404 => 'Plesk REST API access was denied or is unavailable (HTTP ' . $statusCode . '). '
                . 'Automatic token generation requires Plesk Obsidian 18.0.79 or newer with the '
                . '"Ability to use REST API" permission enabled. Otherwise, please request a Secret Key '
                . 'from your hosting provider and enter it manually in the token field.',
            default => 'Failed to retrieve Plesk Secret Key: ' . $e->getMessage(),
        };
    }

    /**
     * @param array<string, mixed> $incomingFieldArray
     * @return array{0: string, 1: int, 2: bool}
     */
    private function resolveConnectionSettings(array $incomingFieldArray, int|string $id): array
    {
        $host = trim((string)($incomingFieldArray['host'] ?? ''));
        $port = (int)($incomingFieldArray['port'] ?? 0);
        $verifySsl = array_key_exists('verify_ssl', $incomingFieldArray) ? (bool)$incomingFieldArray['verify_ssl'] : null;

        if (($host === '' || $port === 0 || $verifySsl === null) && MathUtility::canBeInterpretedAsInteger($id)) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
            $queryBuilder->getRestrictions()->removeAll();
            $record = $queryBuilder
                ->select('host', 'port', 'verify_ssl')
                ->from(self::TABLE)
                ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter((int)$id, Connection::PARAM_INT)))
                ->executeQuery()
                ->fetchAssociative();

            if (is_array($record)) {
                $host = $host !== '' ? $host : trim((string)($record['host'] ?? ''));
                $port = $port > 0 ? $port : (int)($record['port'] ?? 0);
                $verifySsl ??= (bool)($record['verify_ssl'] ?? true);
            }
        }

        return [$host, $port > 0 ? $port : 8443, $verifySsl ?? true];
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

    /**
     * @param array<string, mixed> $incomingFieldArray
     */
    private function validateToken(array $incomingFieldArray): bool
    {
        $tcaFieldConf = $this->getTcaConfigurationForField(self::TABLE, 'token', $incomingFieldArray);
        $passwordPolicy = $tcaFieldConf['passwordPolicy'] ?? '';
        $passwordPolicyValidator = GeneralUtility::makeInstance(
            PasswordPolicyValidator::class,
            PasswordPolicyAction::NEW_USER_PASSWORD,
            is_string($passwordPolicy) ? $passwordPolicy : '',
        );

        if ($passwordPolicyValidator->isValidPassword((string)$incomingFieldArray['token'])) {
            return true;
        }

        $this->enqueueErrorFlashMessage(
            sprintf(
                $this->getLanguageService()->sL('plesk_widget.password_policy:error.maximumLength'),
                PleskPasswordValidator::MAX_PASSWORD_LENGTH,
            ),
        );

        return false;
    }

    private function encrypt(string $token): string
    {
        $key = $this->keyFactory->deriveSharedKeyFromEncryptionKey(PleskPasswordValidator::ENCRYPTION_SEED);

        return (string)$this->cipherService->encrypt($token, $key);
    }

    private function enqueueErrorFlashMessage(string $message): void
    {
        if (
            Environment::isCli()
            || !($GLOBALS['BE_USER'] ?? null) instanceof BackendUserAuthentication
            || (int)($GLOBALS['BE_USER']->user['uid'] ?? 0) <= 0
        ) {
            return;
        }

        $flashMessage = GeneralUtility::makeInstance(
            FlashMessage::class,
            $message,
            '',
            ContextualFeedbackSeverity::ERROR,
            true,
        );
        $this->flashMessageService->getMessageQueueByIdentifier()->enqueue($flashMessage);
    }

    private function getLanguageService(): LanguageService
    {
        if (($GLOBALS['LANG'] ?? null) instanceof LanguageService) {
            return $GLOBALS['LANG'];
        }

        return $this->languageServiceFactory->createFromUserPreferences($GLOBALS['BE_USER'] ?? null);
    }

    /**
     * @param array<string, mixed> $currentRecord
     * @return array<string, mixed>
     */
    private function getTcaConfigurationForField(
        string $table,
        string $field,
        array $currentRecord,
    ): array {
        $schema = $this->tcaSchemaFactory->get($table);
        $recordType = BackendUtility::getTCAtypeValue($table, $currentRecord);
        if ($schema->hasSubSchema($recordType) && $schema->getSubSchema($recordType)->hasField($field)) {
            return $schema->getSubSchema($recordType)->getField($field)->getConfiguration();
        }

        return $schema->getField($field)->getConfiguration();
    }
}
