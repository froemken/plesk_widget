<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Plesk\Webspace;

final readonly class Limit
{
    public string $name;

    public string $value;

    public function __construct(\SimpleXMLElement $apiResponse)
    {
        $this->name = (string)($apiResponse->name ?? '');
        $this->value = (string)($apiResponse->value ?? '');
    }
}
