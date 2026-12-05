<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Service;

use TYPO3\CMS\Core\Domain\Record;

final readonly class PleskServerResolution
{
    public function __construct(
        public ?Record $record = null,
        public string $error = '',
    ) {}
}
