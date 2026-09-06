<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Widget;

enum DisplayUnit: string
{
    case MegaByte = 'mb';
    case GigaByte = 'gb';
    case Percentage = '%';

    public function getLabel(): string
    {
        return match ($this) {
            self::MegaByte => 'MB',
            self::GigaByte => 'GB',
            self::Percentage => '%',
        };
    }
}
