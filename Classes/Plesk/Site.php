<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Plesk;

use PleskX\Api\Struct\Site\GeneralInfo;

final readonly class Site
{
    public function __construct(
        public GeneralInfo $generalInformation,
    ) {}

    public function getGeneralInformation(): GeneralInfo
    {
        return $this->generalInformation;
    }
}
