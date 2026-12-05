<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Tests\Unit\Plesk;

use PHPUnit\Framework\Attributes\Test;
use PleskX\Api\XmlResponse;
use StefanFroemken\PleskWidget\Plesk\Hosting;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class HostingTest extends UnitTestCase
{
    #[Test]
    public function emptyIterablesInitializeEmptyArraysWithoutError(): void
    {
        $subject = new Hosting([], []);

        self::assertSame([], $subject->ipAddresses);
        self::assertSame([], $subject->properties);
        self::assertSame([], $subject->getIpAddresses());
        self::assertSame([], $subject->getProperties());
    }

    #[Test]
    public function populatedIterablesPreserveIpAddressesAndProperties(): void
    {
        $xml = new XmlResponse(
            '<vrt_hst>'
            . '<ip_address>93.184.216.34</ip_address>'
            . '<ip_address>2606:4700:4700::1111</ip_address>'
            . '<property><name>php</name><value>true</value></property>'
            . '<property><name>php_handler_id</name><value>plesk-php83-fpm</value></property>'
            . '</vrt_hst>',
        );

        $subject = new Hosting($xml->ip_address, $xml->property);

        self::assertSame(['93.184.216.34', '2606:4700:4700::1111'], $subject->getIpAddresses());
        self::assertSame(
            [
                'php' => 'true',
                'php_handler_id' => 'plesk-php83-fpm',
            ],
            $subject->getProperties(),
        );
    }
}
