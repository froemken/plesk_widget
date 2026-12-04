<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Plesk\Webspace;

final readonly class Limits
{
    public string $overuse;

    /** @var array<string, Limit> */
    public array $limits;

    public function __construct(\SimpleXMLElement $apiResponse)
    {
        $this->overuse = (string)($apiResponse->overuse ?? '');
        $limits = [];
        foreach ($apiResponse->limit ?? [] as $limit) {
            $limits[(string)$limit->name] = new Limit($limit);
        }
        $this->limits = $limits;
    }
}
