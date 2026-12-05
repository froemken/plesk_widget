<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Service;

use Psr\Log\LoggerInterface;
use StefanFroemken\PleskWidget\PasswordPolicy\Validator\PleskPasswordValidator;
use TYPO3\CMS\Core\Crypto\Cipher\CipherService;
use TYPO3\CMS\Core\Crypto\Cipher\CipherValue;
use TYPO3\CMS\Core\Crypto\Cipher\KeyFactory;

final readonly class PleskTokenCipherService
{
    public function __construct(
        private CipherService $cipherService,
        private KeyFactory $keyFactory,
        private LoggerInterface $logger,
    ) {}

    public function encrypt(string $plainText): string
    {
        $key = $this->keyFactory->deriveSharedKeyFromEncryptionKey(PleskPasswordValidator::ENCRYPTION_SEED);

        return (string)$this->cipherService->encrypt($plainText, $key);
    }

    public function decrypt(string $encrypted): string
    {
        if ($encrypted === '') {
            return '';
        }

        try {
            $secretKey = $this->keyFactory->deriveSharedKeyFromEncryptionKey(PleskPasswordValidator::ENCRYPTION_SEED);
            $cipherValue = CipherValue::fromSerialized($encrypted);

            return $this->cipherService->decrypt($cipherValue, $secretKey);
        } catch (\Exception $e) {
            // If decryption fails, assume the token is still in plain text.
            $this->logger->debug('Failed to decrypt Plesk token, falling back to raw value: ' . $e->getMessage());

            return $encrypted;
        }
    }
}
