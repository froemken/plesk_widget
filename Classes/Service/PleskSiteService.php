<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\Service;

use PleskX\Api\Client;
use StefanFroemken\PleskWidget\Plesk\Hosting;
use StefanFroemken\PleskWidget\Plesk\Site;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;

readonly class PleskSiteService
{
    public function __construct(
        private FrontendInterface $cache,
    ) {}

    /**
     * @return list<Site>
     */
    public function getSites(Client $pleskClient): array
    {
        $cacheIdentifier = 'plesk_widget_sites_' . sha1(
            $pleskClient->getProtocol() . '://' . $pleskClient->getHost() . ':' . $pleskClient->getPort(),
        );

        // Early return, if sites are already collected
        if ($this->cache->has($cacheIdentifier)) {
            $cached = $this->cache->get($cacheIdentifier);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $sites = [];
        foreach ($pleskClient->site()->getAll() as $generalInfo) {
            $sites[] = new Site($generalInfo);
        }

        $this->cache->set($cacheIdentifier, $sites);

        return $sites;
    }

    public function getSiteByName(string $name, Client $pleskClient): ?Site
    {
        foreach ($this->getSites($pleskClient) as $site) {
            if ($site->getGeneralInformation()->name === $name) {
                return $site;
            }
        }

        return null;
    }

    public function getHosting(Site $site, Client $pleskClient): ?Hosting
    {
        $response = $pleskClient->request([
            'site' => [
                'get' => [
                    'filter' => [
                        'guid' => $site->getGeneralInformation()->guid,
                    ],
                    'dataset' => [
                        'hosting' => null,
                    ],
                ],
            ],
        ]);

        if (!property_exists($response->data->hosting, 'vrt_hst')) {
            return null;
        }

        return new Hosting(
            $response->data->hosting->vrt_hst->ip_address,
            $response->data->hosting->vrt_hst->property,
        );
    }
}
