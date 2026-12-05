<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\Test;
use Psr\Log\LoggerInterface;
use StefanFroemken\PleskWidget\Service\PleskTokenCipherService;
use TYPO3\CMS\Core\Crypto\Cipher\CipherService;
use TYPO3\CMS\Core\Crypto\Cipher\KeyFactory;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class PleskTokenCipherServiceTest extends UnitTestCase
{
    private mixed $previousEncryptionKey = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousEncryptionKey = $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] ?? null;
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = 'test-encryption-key-for-plesk-widget-unit-tests';
    }

    protected function tearDown(): void
    {
        if ($this->previousEncryptionKey === null) {
            unset($GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey']);
        } else {
            $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = $this->previousEncryptionKey;
        }

        parent::tearDown();
    }

    #[Test]
    public function encryptAndDecryptRoundtripRestoresOriginalPlainText(): void
    {
        $subject = new PleskTokenCipherService(
            new CipherService(),
            new KeyFactory(),
            self::createStub(LoggerInterface::class),
        );
        $plainText = 'plesk-api-secret-token-12345';

        $encrypted = $subject->encrypt($plainText);

        self::assertNotSame('', $encrypted);
        self::assertNotSame($plainText, $encrypted);
        self::assertSame($plainText, $subject->decrypt($encrypted));
    }

    #[Test]
    public function decryptReturnsEmptyStringForEmptyInput(): void
    {
        $loggerMock = $this->createMock(LoggerInterface::class);
        $loggerMock->expects($this->never())->method('debug');
        $subject = new PleskTokenCipherService(
            new CipherService(),
            new KeyFactory(),
            $loggerMock,
        );

        self::assertSame('', $subject->decrypt(''));
    }

    #[Test]
    public function decryptFallsBackToPlainTextOnInvalidCipherFormat(): void
    {
        $plainTextToken = 'legacy-unencrypted-api-token';

        $loggerMock = $this->createMock(LoggerInterface::class);
        $loggerMock->expects($this->once())
            ->method('debug')
            ->with(self::stringContains('Failed to decrypt Plesk token, falling back to raw value:'));
        $subject = new PleskTokenCipherService(
            new CipherService(),
            new KeyFactory(),
            $loggerMock,
        );

        self::assertSame($plainTextToken, $subject->decrypt($plainTextToken));
    }

    #[Test]
    public function decryptFallsBackToEncryptedInputWhenKeyDoesNotMatch(): void
    {
        $loggerMock = $this->createMock(LoggerInterface::class);
        $loggerMock->expects($this->once())
            ->method('debug')
            ->with(self::stringContains('Failed to decrypt Plesk token, falling back to raw value:'));
        $subject = new PleskTokenCipherService(
            new CipherService(),
            new KeyFactory(),
            $loggerMock,
        );

        $encrypted = $subject->encrypt('plesk-api-secret-token');
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = 'different-encryption-key-causing-decryption-error';

        self::assertSame($encrypted, $subject->decrypt($encrypted));
    }
}
