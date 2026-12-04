<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Tests\Unit\Validator;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use StefanFroemken\PleskWidget\Validator\PleskHostValidator;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class PleskHostValidatorTest extends UnitTestCase
{
    private PleskHostValidator $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new PleskHostValidator();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function validHostDataProvider(): array
    {
        return [
            'standard hostname' => ['plesk.example.com'],
            'subdomain hostname' => ['my-server-01.hosting.example.org'],
            'public IPv4 address' => ['93.184.216.34'],
            'public IPv6 address' => ['2606:4700:4700::1111'],
        ];
    }

    #[DataProvider('validHostDataProvider')]
    #[Test]
    public function isValidReturnsTrueForValidHosts(string $host): void
    {
        self::assertTrue($this->subject->isValid($host));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidHostDataProvider(): array
    {
        return [
            'empty string' => [''],
            'localhost lowercase' => ['localhost'],
            'localhost uppercase' => ['LOCALHOST'],
            'loopback IPv4' => ['127.0.0.1'],
            'private IPv4' => ['10.0.0.1'],
            'link-local metadata IPv4' => ['169.254.169.254'],
            'loopback IPv6' => ['::1'],
            'URL with https scheme' => ['https://plesk.example.com'],
            'URL with http scheme and path' => ['http://plesk.example.com/path'],
            'hostname with path' => ['plesk.example.com/path'],
        ];
    }

    #[DataProvider('invalidHostDataProvider')]
    #[Test]
    public function isValidReturnsFalseForInvalidHosts(string $host): void
    {
        self::assertFalse($this->subject->isValid($host));
    }
}
