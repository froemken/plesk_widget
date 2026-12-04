<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\DataProvider;

use PleskX\Api\Client;
use PleskX\Api\Struct\Webspace\DiskUsage;
use PleskX\Api\Struct\Webspace\GeneralInfo;
use StefanFroemken\PleskWidget\Client\ExtensionSettingException;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use StefanFroemken\PleskWidget\Plesk\Webspace\Limit;
use StefanFroemken\PleskWidget\Plesk\Webspace\Limits;
use StefanFroemken\PleskWidget\Widget\DisplayUnit;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;

readonly class WebspaceDataProvider
{
    public function __construct(
        private PleskClientFactory $pleskClientFactory,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getChartData(?Record $pleskServerRecord, WidgetContext $widgetContext): array
    {
        if (!$pleskServerRecord instanceof Record) {
            return [];
        }

        try {
            $pleskClient = $this->pleskClientFactory->create($pleskServerRecord);
        } catch (ExtensionSettingException) {
            return [];
        }

        return [
            'labels' => [
                0 => 'HTTP',
                1 => 'Database',
                2 => 'Logs',
                3 => 'Mailboxes',
                4 => 'Free',
            ],
            'datasets' => [
                [
                    'backgroundColor' => [
                        0 => '#FF8700',
                        1 => '#6F42C1',
                        2 => '#1D70B8',
                        3 => '#17A2B8',
                        4 => '#28A745',
                    ],
                    'border' => 0,
                    'data' => $this->getWebSpaceStatus($pleskClient, $widgetContext),
                ],
            ],
        ];
    }

    /**
     * @return list<float>
     */
    private function getWebSpaceStatus(
        Client $pleskClient,
        WidgetContext $widgetContext,
    ): array {
        $diskUsage = $this->getDiskUsage($pleskClient);

        if (!$diskUsage instanceof DiskUsage) {
            return [];
        }

        $diskSpace = (int)($this->getLimit('disk_space', $pleskClient)?->value ?? 0);
        $httpdocs = $diskUsage->httpdocs + $diskUsage->httpsdocs;
        $usedSpace = $httpdocs + $diskUsage->dbases + $diskUsage->logs + $diskUsage->mailboxes;
        $freeSpace = $diskSpace > 0 ? max(0, $diskSpace - $usedSpace) : 0;

        return [
            0 => $this->calcDiskUsage($httpdocs, $diskSpace, $widgetContext),
            1 => $this->calcDiskUsage($diskUsage->dbases, $diskSpace, $widgetContext),
            2 => $this->calcDiskUsage($diskUsage->logs, $diskSpace, $widgetContext),
            3 => $this->calcDiskUsage($diskUsage->mailboxes, $diskSpace, $widgetContext),
            4 => $this->calcDiskUsage($freeSpace, $diskSpace, $widgetContext),
        ];
    }

    private function calcDiskUsage(int $part, int $total, WidgetContext $widgetContext): float
    {
        $displayUnit = DisplayUnit::tryFrom((string)$widgetContext->settings->get('unit')) ?? DisplayUnit::Percentage;

        return match ($displayUnit) {
            DisplayUnit::Percentage => $total > 0 ? round(100 / $total * $part, 2) : 0.0,
            DisplayUnit::MegaByte => round($part / 1024 / 1024, 2),
            DisplayUnit::GigaByte => round($part / 1024 / 1024 / 1024, 2),
        };
    }

    private function getLimit(string $limit, Client $pleskClient): ?Limit
    {
        return $this->getLimits($pleskClient)?->limits[$limit] ?? null;
    }

    private function getLimits(Client $pleskClient): ?Limits
    {
        $packet = $pleskClient->getPacket();
        $getTag = $packet->addChild('webspace')->addChild('get');
        $getTag->addChild('filter');
        $getTag->addChild('dataset')->addChild('limits');
        $response = $pleskClient->request($packet, Client::RESPONSE_FULL);

        $results = $response->xpath('//result') ?: [];
        foreach ($results as $xmlResult) {
            if (isset($xmlResult->data->limits)) {
                return new Limits($xmlResult->data->limits);
            }
        }

        return null;
    }

    private function getDiskUsage(Client $pleskClient): ?DiskUsage
    {
        $webspace = $this->getFirstAvailableWebspace($pleskClient);

        if ($webspace instanceof GeneralInfo) {
            return $pleskClient->webspace()->getDiskUsage('id', $webspace->id);
        }

        return null;
    }

    private function getFirstAvailableWebspace(Client $pleskClient): ?GeneralInfo
    {
        $webspaces = $pleskClient->webspace()->getAll();
        $firstAvailableWebspace = reset($webspaces);

        return $firstAvailableWebspace instanceof GeneralInfo ? $firstAvailableWebspace : null;
    }
}
