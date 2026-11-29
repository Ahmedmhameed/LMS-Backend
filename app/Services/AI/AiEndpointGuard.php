<?php

namespace App\Services\AI;

use Closure;
use InvalidArgumentException;

class AiEndpointGuard
{
    public const REJECTED = 'The AI provider destination is not allowed.';

    /** @param (Closure(string): list<string>)|null $lookup */
    public function __construct(private readonly ?Closure $lookup = null) {}

    /** @return list<string> */
    public function allowedHosts(): array
    {
        return array_values(array_filter(array_map(
            fn (string $host): string => strtolower(trim($host)),
            config('ai.allowed_hosts', []),
        )));
    }

    public function assertAllowed(string $url): void
    {
        $this->resolve($url);
    }

    /** @return array{host: string, ip: string, port: int} */
    public function resolve(string $url): array
    {
        if (! AiCredentials::validBaseUrl($url) || str_contains($url, '\\')) {
            throw new InvalidArgumentException(self::REJECTED);
        }

        $parts = parse_url($url);
        $host = strtolower(trim($parts['host'], '[]'));
        $port = $parts['port'] ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80);
        $hosts = $this->allowedHosts();
        if ($port === 0 || ($hosts !== [] && ! in_array($host, $hosts, true))) {
            throw new InvalidArgumentException(self::REJECTED);
        }

        $allowLoopback = app()->environment('local', 'testing') && config('ai.allow_loopback', false);
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $addresses = [$host];
        } elseif ($host === 'localhost' && $allowLoopback) {
            $addresses = ['127.0.0.1', '::1'];
        } elseif (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            && preg_match('/\.[a-z][a-z0-9-]*$/D', $host)) {
            $addresses = $this->lookup === null ? $this->lookupAddresses($host) : ($this->lookup)($host);
        } else {
            throw new InvalidArgumentException(self::REJECTED);
        }

        if ($addresses === []) {
            throw new InvalidArgumentException(self::REJECTED);
        }
        foreach ($addresses as $address) {
            if (! $this->isAllowedAddress($address, $allowLoopback)) {
                throw new InvalidArgumentException(self::REJECTED);
            }
        }

        return ['host' => $host, 'ip' => reset($addresses), 'port' => $port];
    }

    /** @return list<string> */
    private function lookupAddresses(string $host): array
    {
        $records = @dns_get_record($host.'.', DNS_A | DNS_AAAA);
        $addresses = [];
        foreach ($records ?: [] as $record) {
            if (isset($record['ip'])) {
                $addresses[] = $record['ip'];
            } elseif (isset($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        return $addresses;
    }

    private function isAllowedAddress(string $address, bool $allowLoopback): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        $packed = inet_pton($address);
        $firstByte = ord($packed[0]);
        $isIpv4 = strlen($packed) === 4;

        if ($allowLoopback && ($isIpv4 ? $firstByte === 127 : $packed === inet_pton('::1'))) {
            return true;
        }

        // Restrict to unicast destinations before applying PHP's special-use range filters.
        if ($isIpv4 ? $firstByte >= 224 : ($firstByte & 0xe0) !== 0x20) {
            return false;
        }

        return filter_var(
            $address,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_GLOBAL_RANGE,
        ) !== false;
    }
}
