<?php

declare(strict_types=1);

/*
 * This file is part of the package stefanfroemken/plesk-widget.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace StefanFroemken\PleskWidget\DataProvider;

readonly class CertificateDataProvider
{
    /**
     * @return array<string, mixed>
     */
    public function inspectLiveCertificate(string $domain): array
    {
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
        $stream = @stream_socket_client(
            'ssl://' . $domain . ':443',
            $errorCode,
            $errorMessage,
            5,
            STREAM_CLIENT_CONNECT,
            $context,
        );
        if ($stream === false) {
            throw new \RuntimeException('Could not connect to ' . $domain . ':443 (' . $errorMessage . ').', 1764890001);
        }

        $params = stream_context_get_params($stream);
        fclose($stream);

        return $this->parseCertificate($params['options']['ssl']['peer_certificate'] ?? null, $domain);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseCertificate(mixed $certificate, string $domain): array
    {
        if ($certificate === null) {
            throw new \RuntimeException('No SSL certificate found for ' . $domain . '.', 1764890002);
        }

        $parsed = openssl_x509_parse($certificate);
        if (!is_array($parsed) || !isset($parsed['validTo_time_t'])) {
            throw new \RuntimeException('Unable to parse SSL certificate for ' . $domain . '.', 1764890003);
        }

        $validTo = (int)$parsed['validTo_time_t'];
        $daysRemaining = (int)floor(($validTo - time()) / 86400);

        return [
            'validUntil' => (new \DateTimeImmutable('@' . $validTo))->format('Y-m-d'),
            'daysRemaining' => $daysRemaining,
            'statusBadgeClass' => $this->resolveStatusBadgeClass($daysRemaining),
            'statusLabel' => $this->resolveStatusLabel($daysRemaining),
            'issuer' => $this->extractIssuer($parsed['issuer'] ?? []),
        ];
    }

    private function resolveStatusBadgeClass(int $daysRemaining): string
    {
        return match (true) {
            $daysRemaining > 30 => 'badge-success',
            $daysRemaining >= 8 => 'badge-warning',
            default => 'badge-danger',
        };
    }

    private function resolveStatusLabel(int $daysRemaining): string
    {
        if ($daysRemaining < 0) {
            return 'Expired';
        }

        return $daysRemaining === 1 ? '1 day left' : $daysRemaining . ' days left';
    }

    /**
     * @param array<string, mixed> $issuer
     */
    private function extractIssuer(array $issuer): string
    {
        $value = $issuer['O'] ?? $issuer['CN'] ?? 'Unknown';
        if (is_array($value)) {
            return (string)($value[0] ?? 'Unknown');
        }

        return (string)$value;
    }
}
