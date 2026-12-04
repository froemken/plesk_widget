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
use PleskX\Api\Struct\Customer\GeneralInfo;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Utility\GeneralUtility;

readonly class ServerDataProvider
{
    public function getCustomer(Client $pleskClient): ?GeneralInfo
    {
        $customers = $pleskClient->customer()->getAll();
        $customer = reset($customers);

        return $customer instanceof GeneralInfo ? $customer : null;
    }

    public function getLoginLink(
        Client $pleskClient,
        Record $pleskServerRecord,
        string $externalIpAddress,
    ): string {
        $customer = $this->getCustomer($pleskClient);
        if (GeneralUtility::validIP($externalIpAddress) && $customer instanceof GeneralInfo) {
            // Return direct login link
            return sprintf(
                '%s://%s:%d/enterprise/rsession_init.php?PLESKSESSID=%s&success_redirect_url=%s',
                $pleskClient->getProtocol() ?: 'https',
                $pleskClient->getHost(),
                $pleskClient->getPort(),
                $pleskClient->server()->createSession(
                    $customer->login,
                    $externalIpAddress,
                ),
                '/smb/web/view',
            );
        }

        // Return link to login form
        return sprintf(
            '%s://%s:%d',
            $pleskClient->getProtocol() ?: 'https',
            $pleskClient->getHost(),
            $pleskClient->getPort(),
        );
    }
}
