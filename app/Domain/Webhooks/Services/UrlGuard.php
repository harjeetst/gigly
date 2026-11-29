<?php

declare(strict_types=1);

namespace App\Domain\Webhooks\Services;

use Closure;

/**
 * SSRF protection for user supplied webhook URLs: HTTPS only, and the host must resolve
 * to public addresses. The caller connects to the vetted address, which defeats DNS rebinding.
 */
class UrlGuard
{
    /** @param  (Closure(string): list<string>)|null  $resolver */
    public function __construct(private ?Closure $resolver = null) {}

    /** @return array{host: string, port: int, ip: string}|null null when the URL is not allowed */
    public function inspect(string $url): ?array
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = trim($parts['host'], '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->resolve($host);

        foreach ($ips as $ip) {
            // PHP's flags miss the shared carrier-grade NAT range (100.64.0.0/10), used by some cloud metadata services.
            $cgnat = ($long = ip2long($ip)) !== false && ($long & 0xFFC00000) === ip2long('100.64.0.0');

            if ($cgnat || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        return $ips === [] ? null : ['host' => $host, 'port' => $parts['port'] ?? 443, 'ip' => $ips[0]];
    }

    /** @return list<string> */
    private function resolve(string $host): array
    {
        if ($this->resolver) {
            return ($this->resolver)($host);
        }

        return gethostbynamel($host) ?: [];
    }
}
