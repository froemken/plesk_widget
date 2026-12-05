<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Tests\Unit\DataProvider;

use PHPUnit\Framework\Attributes\Test;
use PleskX\Api\Client;
use PleskX\Api\XmlResponse;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use StefanFroemken\PleskWidget\DataProvider\LimitsDataProvider;
use StefanFroemken\PleskWidget\Plesk\Webspace\Limit;
use StefanFroemken\PleskWidget\Plesk\Webspace\Limits;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class LimitsDataProviderTest extends UnitTestCase
{
    #[Test]
    public function limitDtoParsesNameAndValueFromXml(): void
    {
        $xml = new \SimpleXMLElement('<limit><name>max_site</name><value>10</value></limit>');

        $limit = new Limit($xml);

        self::assertSame('max_site', $limit->name);
        self::assertSame('10', $limit->value);
    }

    #[Test]
    public function limitDtoDefaultsMissingElementsToEmptyStrings(): void
    {
        $xml = new \SimpleXMLElement('<limit/>');

        $limit = new Limit($xml);

        self::assertSame('', $limit->name);
        self::assertSame('', $limit->value);
    }

    #[Test]
    public function limitsDtoParsesOveruseAndIndexedLimits(): void
    {
        $xml = new \SimpleXMLElement(
            '<limits>'
            . '<overuse>block</overuse>'
            . '<limit><name>max_site</name><value>5</value></limit>'
            . '<limit><name>max_db</name><value>-1</value></limit>'
            . '</limits>',
        );

        $limits = new Limits($xml);

        self::assertSame('block', $limits->overuse);
        self::assertCount(2, $limits->limits);
        self::assertSame('5', $limits->limits['max_site']->value);
        self::assertSame('-1', $limits->limits['max_db']->value);
    }

    #[Test]
    public function getLimitsReturnsEmptyArrayWhenResultDataIsMissing(): void
    {
        $recordStub = self::createStub(Record::class);
        $clientStub = self::createStub(Client::class);
        $clientStub->method('getPacket')->willReturn(new \SimpleXMLElement('<packet/>'));
        $clientStub->method('request')->willReturn(new XmlResponse('<packet><webspace><get/></webspace></packet>'));

        $pleskClientFactoryStub = self::createStub(PleskClientFactory::class);
        $pleskClientFactoryStub->method('create')->willReturn($clientStub);

        $subject = new LimitsDataProvider($pleskClientFactoryStub);

        self::assertSame([], $subject->getLimits($recordStub));
    }

    #[Test]
    public function getLimitsMapsUnlimitedPercentageCappingProgressClassesAndTrafficFormatting(): void
    {
        $responseXml = new XmlResponse(
            '<packet>'
            . '<webspace><get><result><data>'
            . '<limits>'
            . '<overuse>normal</overuse>'
            . '<limit><name>max_site</name><value>-1</value></limit>'
            . '<limit><name>max_subdom</name><value>10</value></limit>'
            . '<limit><name>max_db</name><value>10</value></limit>'
            . '<limit><name>max_box</name><value>100</value></limit>'
            . '<limit><name>max_traffic</name><value>1610612736</value></limit>'
            . '</limits>'
            . '<stat>'
            . '<sites>3</sites>'
            . '<subdom>15</subdom>'
            . '<db>8</db>'
            . '<box>95</box>'
            . '<traffic>524288000</traffic>'
            . '</stat>'
            . '</data></result></get></webspace>'
            . '</packet>',
        );

        $recordStub = self::createStub(Record::class);
        $clientStub = self::createStub(Client::class);
        $clientStub->method('getPacket')->willReturn(new \SimpleXMLElement('<packet/>'));
        $clientStub->method('request')->willReturn($responseXml);

        $pleskClientFactoryStub = self::createStub(PleskClientFactory::class);
        $pleskClientFactoryStub->method('create')->willReturn($clientStub);

        $subject = new LimitsDataProvider($pleskClientFactoryStub);
        $result = $subject->getLimits($recordStub);

        self::assertSame(
            [
                [
                    'label' => 'Sites',
                    'used' => '3',
                    'limit' => 'Unlimited',
                    'isUnlimited' => true,
                    'percentage' => 0,
                    'progressClass' => 'bg-success',
                ],
                [
                    'label' => 'Subdomains',
                    'used' => '15',
                    'limit' => '10',
                    'isUnlimited' => false,
                    'percentage' => 100,
                    'progressClass' => 'bg-danger',
                ],
                [
                    'label' => 'Databases',
                    'used' => '8',
                    'limit' => '10',
                    'isUnlimited' => false,
                    'percentage' => 80,
                    'progressClass' => 'bg-warning',
                ],
                [
                    'label' => 'Mailboxes',
                    'used' => '95',
                    'limit' => '100',
                    'isUnlimited' => false,
                    'percentage' => 95,
                    'progressClass' => 'bg-danger',
                ],
                [
                    'label' => 'Traffic',
                    'used' => '500 MB',
                    'limit' => '1.5 GB',
                    'isUnlimited' => false,
                    'percentage' => 33,
                    'progressClass' => 'bg-success',
                ],
            ],
            $result,
        );
    }
}
