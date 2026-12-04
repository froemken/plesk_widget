<?php

declare(strict_types=1);

return [
    'plesk' => [
        'title' => 'Plesk',
        'description' => 'Dashboard with all Plesk server, webspace, PHP, limits, SSL certificate, database, and error log widgets',
        'iconIdentifier' => 'ext-plesk-widget-icon',
        'defaultWidgets' => [
            'plesk.server',
            'plesk.webspace',
            'plesk.php',
            'plesk.limits',
            'plesk.certificate',
            'plesk.logs',
            'plesk.database',
        ],
        'showInWizard' => true,
    ],
];
