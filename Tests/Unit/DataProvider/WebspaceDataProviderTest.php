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
use PleskX\Api\Operator\Webspace;
use PleskX\Api\Struct\Webspace\DiskUsage;
use PleskX\Api\Struct\Webspace\GeneralInfo;
use PleskX\Api\XmlResponse;
use Psr\Http\Message\ServerRequestInterface;
use StefanFroemken\PleskWidget\Client\ExtensionSettingException;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use StefanFroemken\PleskWidget\DataProvider\WebspaceDataProvider;
use StefanFroemken\PleskWidget\Widget\DisplayUnit;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Settings\SettingsInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class WebspaceDataProviderTest extends UnitTestCase
{
    #[Test]
    public function getChartDataReturnsEmptyArrayWhenRecordIsNull(): void
    {
        $subject = new WebspaceDataProvider(self::createStub(PleskClientFactory::class));
        $widgetContext = $this->createWidgetContext(DisplayUnit::Percentage->value);

        self::assertSame([], $subject->getChartData(null, $widgetContext));
    }

    #[Test]
    public function getChartDataReturnsEmptyArrayWhenClientFactoryThrowsException(): void
    {
        $recordStub = self::createStub(Record::class);
        $widgetContext = $this->createWidgetContext(DisplayUnit::Percentage->value);

        $pleskClientFactoryStub = self::createStub(PleskClientFactory::class);
        $pleskClientFactoryStub->method('create')
            ->willThrowException(new ExtensionSettingException('Invalid settings', 1736610959));

        $subject = new WebspaceDataProvider($pleskClientFactoryStub);

        self::assertSame([], $subject->getChartData($recordStub, $widgetContext));
    }

    #[Test]
    public function getChartDataReturnsFiveSlicesWithSemanticColorsAndTwoDecimalRounding(): void
    {
        $recordStub = self::createStub(Record::class);
        $clientStub = $this->createPleskClientStub(
            httpdocs: 700,
            httpsdocs: 300,
            dbases: 500,
            logs: 250,
            mailboxes: 250,
            diskSpaceLimit: 3000,
        );

        $pleskClientFactoryStub = self::createStub(PleskClientFactory::class);
        $pleskClientFactoryStub->method('create')->willReturn($clientStub);

        $subject = new WebspaceDataProvider($pleskClientFactoryStub);
        $result = $subject->getChartData(
            $recordStub,
            $this->createWidgetContext(DisplayUnit::Percentage->value),
        );

        self::assertSame(['HTTP', 'Database', 'Logs', 'Mailboxes', 'Free'], $result['labels']);
        self::assertSame(
            ['#FF8700', '#6F42C1', '#1D70B8', '#17A2B8', '#28A745'],
            $result['datasets'][0]['backgroundColor'],
        );
        self::assertSame(0, $result['datasets'][0]['border']);
        self::assertSame([33.33, 16.67, 8.33, 8.33, 33.33], $result['datasets'][0]['data']);
    }

    #[Test]
    public function getChartDataHandlesUnlimitedDiskSpaceGuard(): void
    {
        $recordStub = self::createStub(Record::class);
        $clientStub = $this->createPleskClientStub(
            httpdocs: 1048576,
            httpsdocs: 0,
            dbases: 524288,
            logs: 262144,
            mailboxes: 131072,
            diskSpaceLimit: -1,
        );

        $pleskClientFactoryStub = self::createStub(PleskClientFactory::class);
        $pleskClientFactoryStub->method('create')->willReturn($clientStub);

        $subject = new WebspaceDataProvider($pleskClientFactoryStub);
        $result = $subject->getChartData(
            $recordStub,
            $this->createWidgetContext(DisplayUnit::Percentage->value),
        );

        self::assertSame([0.0, 0.0, 0.0, 0.0, 0.0], $result['datasets'][0]['data']);
    }

    #[Test]
    public function getChartDataFormatsDiskUsageInMegaBytes(): void
    {
        $recordStub = self::createStub(Record::class);
        $clientStub = $this->createPleskClientStub(
            httpdocs: 1572864,
            httpsdocs: 0,
            dbases: 524288,
            logs: 262144,
            mailboxes: 131072,
            diskSpaceLimit: -1,
        );

        $pleskClientFactoryStub = self::createStub(PleskClientFactory::class);
        $pleskClientFactoryStub->method('create')->willReturn($clientStub);

        $subject = new WebspaceDataProvider($pleskClientFactoryStub);
        $result = $subject->getChartData(
            $recordStub,
            $this->createWidgetContext(DisplayUnit::MegaByte->value),
        );

        self::assertSame([1.5, 0.5, 0.25, 0.13, 0.0], $result['datasets'][0]['data']);
    }

    private function createWidgetContext(string $unit): WidgetContext
    {
        $settingsStub = self::createStub(SettingsInterface::class);
        $settingsStub->method('get')->willReturn($unit);

        return new WidgetContext(
            'plesk-webspace',
            [],
            self::createStub(WidgetConfigurationInterface::class),
            $settingsStub,
            self::createStub(ServerRequestInterface::class),
        );
    }

    private function createPleskClientStub(
        int $httpdocs,
        int $httpsdocs,
        int $dbases,
        int $logs,
        int $mailboxes,
        int $diskSpaceLimit,
    ): Client {
        $generalInfoXml = new XmlResponse('<result><id>42</id><data><gen_info><name>example.com</name></gen_info></data></result>');
        $generalInfo = new GeneralInfo($generalInfoXml->data->gen_info);
        $generalInfo->id = 42;

        $diskUsageXml = new XmlResponse(
            '<disk_usage>'
            . '<httpdocs>' . $httpdocs . '</httpdocs>'
            . '<httpsdocs>' . $httpsdocs . '</httpsdocs>'
            . '<subdomains>0</subdomains>'
            . '<anonftp>0</anonftp>'
            . '<logs>' . $logs . '</logs>'
            . '<dbases>' . $dbases . '</dbases>'
            . '<mailboxes>' . $mailboxes . '</mailboxes>'
            . '<maillists>0</maillists>'
            . '<domaindumps>0</domaindumps>'
            . '<configs>0</configs>'
            . '<chroot>0</chroot>'
            . '</disk_usage>',
        );
        $diskUsage = new DiskUsage($diskUsageXml);

        $webspaceOperatorStub = self::createStub(Webspace::class);
        $webspaceOperatorStub->method('getAll')->willReturn([$generalInfo]);
        $webspaceOperatorStub->method('getDiskUsage')->willReturn($diskUsage);

        $limitsResponse = new XmlResponse(
            '<packet><webspace><get><result><data><limits>'
            . '<limit><name>disk_space</name><value>' . $diskSpaceLimit . '</value></limit>'
            . '</limits></data></result></get></webspace></packet>',
        );

        $clientStub = self::createStub(Client::class);
        $clientStub->method('webspace')->willReturn($webspaceOperatorStub);
        $clientStub->method('getPacket')->willReturn(new \SimpleXMLElement('<packet/>'));
        $clientStub->method('request')->willReturn($limitsResponse);

        return $clientStub;
    }
}
