<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Plesk;

use PleskX\Api\XmlResponse;

final readonly class Hosting
{
    /** @var list<string> */
    public array $ipAddresses;

    /** @var array<string, string> */
    public array $properties;

    /**
     * @param iterable<XmlResponse> $xmlIpAddresses
     * @param iterable<XmlResponse> $xmlProperties
     */
    public function __construct(iterable $xmlIpAddresses, iterable $xmlProperties)
    {
        $ipAddresses = [];
        foreach ($xmlIpAddresses as $xmlIpAddress) {
            $ipAddresses[] = (string)$xmlIpAddress;
        }
        $this->ipAddresses = $ipAddresses;

        $properties = [];
        foreach ($xmlProperties as $xmlProperty) {
            $properties[(string)$xmlProperty->name] = (string)$xmlProperty->value;
        }
        $this->properties = $properties;
    }

    /**
     * @return list<string>
     */
    public function getIpAddresses(): array
    {
        return $this->ipAddresses;
    }

    /**
     * @return array<string, string>
     */
    public function getProperties(): array
    {
        return $this->properties;
    }
}
