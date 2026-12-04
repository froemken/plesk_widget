<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Tests\Unit\PasswordPolicy\Validator;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use StefanFroemken\PleskWidget\PasswordPolicy\Validator\PleskPasswordValidator;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class PleskPasswordValidatorTest extends UnitTestCase
{
    private PleskPasswordValidator $subject;

    private mixed $previousLang = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousLang = $GLOBALS['LANG'] ?? null;

        $languageService = self::createStub(LanguageService::class);
        $languageService->method('sL')->willReturnCallback(
            static fn(string $input): string => match ($input) {
                'plesk_widget.password_policy:error.maximumLength' => 'Password must not exceed %d characters',
                'plesk_widget.password_policy:requirement.maximumLength' => 'Maximum %d characters allowed',
                default => $input,
            },
        );
        $GLOBALS['LANG'] = $languageService;

        $this->subject = new PleskPasswordValidator();
    }

    protected function tearDown(): void
    {
        if ($this->previousLang === null) {
            unset($GLOBALS['LANG']);
        } else {
            $GLOBALS['LANG'] = $this->previousLang;
        }

        parent::tearDown();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function validPasswordDataProvider(): array
    {
        return [
            'empty password' => [''],
            'short password' => ['secret-token'],
            'exact maximum length of 64 characters' => [str_repeat('a', 64)],
        ];
    }

    #[DataProvider('validPasswordDataProvider')]
    #[Test]
    public function validateReturnsTrueForPasswordWithinMaximumLength(string $password): void
    {
        self::assertTrue($this->subject->validate($password));
        self::assertSame([], $this->subject->getErrorMessages());
    }

    #[Test]
    public function validateReturnsFalseForPasswordExceedingMaximumLength(): void
    {
        $password = str_repeat('a', 65);

        self::assertFalse($this->subject->validate($password));
        self::assertSame(
            ['pleskPasswordValidator.maximumLength' => 'Password must not exceed 64 characters'],
            $this->subject->getErrorMessages(),
        );
    }

    #[Test]
    public function initializeRequirementsRegistersMaximumLengthRequirement(): void
    {
        $this->subject->initializeRequirements();

        self::assertSame(
            ['pleskPasswordValidator.maximumLength' => 'Maximum 64 characters allowed'],
            $this->subject->getRequirements(),
        );
    }
}
