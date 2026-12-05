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
use StefanFroemken\PleskWidget\Client\ExtensionSettingException;
use StefanFroemken\PleskWidget\Client\PleskClientFactory;
use StefanFroemken\PleskWidget\Plesk\Webspace\Limits;
use TYPO3\CMS\Core\Domain\Record;

readonly class LimitsDataProvider
{
    private const BYTES_PER_MEGABYTE = 1048576;
    private const BYTES_PER_GIGABYTE = 1073741824;

    public function __construct(
        private PleskClientFactory $pleskClientFactory,
    ) {}

    /**
     * @return list<array<string, mixed>>
     * @throws ExtensionSettingException
     */
    public function getLimits(Record $pleskServerRecord): array
    {
        $pleskClient = $this->pleskClientFactory->create($pleskServerRecord);
        $xmlResult = $this->fetchWebspaceLimitsAndStat($pleskClient);
        if (!$xmlResult instanceof \SimpleXMLElement || !isset($xmlResult->data->limits, $xmlResult->data->stat)) {
            return [];
        }

        $limits = new Limits($xmlResult->data->limits);
        $stat = $xmlResult->data->stat;

        return $this->buildLimitItems($limits, $stat);
    }

    private function fetchWebspaceLimitsAndStat(Client $pleskClient): ?\SimpleXMLElement
    {
        $packet = $pleskClient->getPacket();
        $getTag = $packet->addChild('webspace')->addChild('get');
        $getTag->addChild('filter');
        $datasetTag = $getTag->addChild('dataset');
        $datasetTag->addChild('limits');
        $datasetTag->addChild('stat');

        $response = $pleskClient->request($packet, Client::RESPONSE_FULL);
        $results = $response->xpath('//result');

        return $results[0] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildLimitItems(Limits $limits, \SimpleXMLElement $stat): array
    {
        $mappings = [
            ['label' => 'Sites', 'stat' => 'sites', 'limit' => 'max_site', 'bytes' => false],
            ['label' => 'Subdomains', 'stat' => 'subdom', 'limit' => 'max_subdom', 'bytes' => false],
            ['label' => 'Databases', 'stat' => 'db', 'limit' => 'max_db', 'bytes' => false],
            ['label' => 'Mailboxes', 'stat' => 'box', 'limit' => 'max_box', 'bytes' => false],
            ['label' => 'Traffic', 'stat' => 'traffic', 'limit' => 'max_traffic', 'bytes' => true],
        ];

        $items = [];
        foreach ($mappings as $mapping) {
            $used = (int)($stat->{$mapping['stat']} ?? 0);
            $limit = (int)($limits->limits[$mapping['limit']]->value ?? -1);
            $items[] = $this->createLimitItem($mapping['label'], $used, $limit, $mapping['bytes']);
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function createLimitItem(string $label, int $used, int $limit, bool $formatAsBytes): array
    {
        $isUnlimited = $limit < 0;
        $percentage = $isUnlimited
            ? 0
            : ($limit > 0 ? min(100, (int)round($used / $limit * 100)) : ($used > 0 ? 100 : 0));

        return [
            'label' => $label,
            'used' => $formatAsBytes ? $this->formatBytes($used) : (string)$used,
            'limit' => $isUnlimited ? 'Unlimited' : ($formatAsBytes ? $this->formatBytes($limit) : (string)$limit),
            'isUnlimited' => $isUnlimited,
            'percentage' => $percentage,
            'progressClass' => $this->resolveProgressClass($percentage),
        ];
    }

    private function resolveProgressClass(int $percentage): string
    {
        return match (true) {
            $percentage > 90 => 'bg-danger',
            $percentage >= 75 => 'bg-warning',
            default => 'bg-success',
        };
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= self::BYTES_PER_GIGABYTE) {
            return round($bytes / self::BYTES_PER_GIGABYTE, 1) . ' GB';
        }

        return round($bytes / self::BYTES_PER_MEGABYTE, 1) . ' MB';
    }
}
