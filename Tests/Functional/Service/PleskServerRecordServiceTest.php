<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use StefanFroemken\PleskWidget\Service\PleskServerRecordService;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class PleskServerRecordServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'plesk_widget',
    ];

    protected array $coreExtensionsToLoad = [
        'dashboard',
    ];

    #[Test]
    public function getPleskServerRecordsIgnoresHiddenAndDeletedRecords(): void
    {
        $connection = $this->getConnectionPool()->getConnectionForTable('tx_pleskwidget_server');
        $connection->insert('tx_pleskwidget_server', [
            'pid' => 0,
            'title' => 'Active Plesk Server',
            'host' => 'plesk.example.com',
            'port' => 8443,
            'token' => 'encrypted-token',
            'hidden' => 0,
            'deleted' => 0,
        ]);
        $connection->insert('tx_pleskwidget_server', [
            'pid' => 0,
            'title' => 'Hidden Plesk Server',
            'host' => 'hidden.example.com',
            'port' => 8443,
            'token' => 'encrypted-token',
            'hidden' => 1,
            'deleted' => 0,
        ]);
        $connection->insert('tx_pleskwidget_server', [
            'pid' => 0,
            'title' => 'Deleted Plesk Server',
            'host' => 'deleted.example.com',
            'port' => 8443,
            'token' => 'encrypted-token',
            'hidden' => 0,
            'deleted' => 1,
        ]);

        $subject = $this->get(PleskServerRecordService::class);
        $records = $subject->getPleskServerRecords();

        self::assertCount(1, $records);
        $record = reset($records);
        self::assertInstanceOf(Record::class, $record);
        self::assertSame('Active Plesk Server', $record->get('title'));
        self::assertSame([
            0 => 'Please select a record',
            $record->getUid() => 'Active Plesk Server',
        ], $subject->getPleskServerRecordsEnum());
    }
}
