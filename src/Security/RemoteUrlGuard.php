<?php

namespace Vish4395\LaravelFileViewer\Security;

/**
 * Decides whether the server may fetch a remote URL (SSRF protection).
 *
 * A URL passes only when remote sources are enabled and: the scheme is http or https; it has no
 * user:password part; the port is allowed (80/443 by default); the host matches remote.allowed_hosts
 * when that list is set; and every address the host resolves to is public. Loopback, private,
 * link-local (including cloud metadata at 169.254.169.254), carrier-grade NAT, multicast, reserved
 * and IPv4-mapped/NAT64 forms of those are refused. The caller connects to the address returned
 * here (pinned), so a DNS answer that changes between check and connect cannot reach inside.
 */
final class RemoteUrlGuard
{
    /** @var callable(string): list<string> */
    private $resolver;

    /**
     * @param  (callable(string): list<string>)|null  $resolver  Host → IP addresses; defaults to DNS (A and AAAA).
     */
    public function __construct(?callable $resolver = null)
    {
        $this->resolver = $resolver ?? [self::class, 'dns'];
    }

    public static function enabled(): bool
    {
        return (bool) config('laravel-file-viewer.remote.enabled', false);
    }

    /**
     * @return array{url: string, host: string, port: int, ip: string}|null The checked URL and the address to connect to, or null.
     */
    public function check(string $url): ?array
    {
        // Backslashes and control/space characters are parsed differently by PHP, cURL and browsers.
        if (! self::enabled() || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return null;
        }

        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $rawHost = $parts['host'];
        $host = strtolower(rtrim($rawHost, '.'));
        // Only plain DNS names and IP literals: anything a URL parser could read two ways is refused.
        $isV6 = str_starts_with($host, '[') && str_ends_with($host, ']') && filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
        if (! $isV6 && ! preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/', $host)) {
            return null;
        }
        // Numeric host forms that some clients read as IP addresses (2130706433, 127.1, 0x7f.1, 0177.0.0.1):
        // a host that is not a plain IPv4 literal must end in a label with a letter, as real TLDs do.
        $isV4 = (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
        if (! $isV6 && ! $isV4 && (! preg_match('/[a-z]/', (string) substr(strrchr('.'.$host, '.'), 1)) || preg_match('/(^|\.)0x/', $host))) {
            return null;
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        $ports = array_map('intval', (array) config('laravel-file-viewer.remote.allowed_ports', [80, 443]));
        if (! in_array($port, $ports, true) || ! $this->hostAllowed($host)) {
            return null;
        }

        $literal = trim($host, '[]');
        $addresses = filter_var($literal, FILTER_VALIDATE_IP) ? [$literal] : ($this->resolver)($host);
        if ($addresses === []) {
            return null;
        }

        foreach ($addresses as $ip) {
            if (! self::isPublicIp($ip)) {
                return null; // one internal answer is enough to refuse: the client could pick it
            }
        }

        // The canonical URL, rebuilt from the checked parts, is what gets requested: the HTTP client
        // never re-parses the caller's string, so its idea of the host is the one that was checked.
        $canonical = $scheme.'://'.$host.(isset($parts['port']) ? ':'.$port : '')
            .($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');

        return ['url' => $canonical, 'host' => $host, 'port' => $port, 'ip' => trim($addresses[0], '[]')];
    }

    private function hostAllowed(string $host): bool
    {
        $allowed = array_values(array_filter(array_map(
            fn ($h) => strtolower(trim((string) $h)),
            (array) config('laravel-file-viewer.remote.allowed_hosts', [])
        )));

        if ($allowed === []) {
            return true;
        }

        foreach ($allowed as $pattern) {
            if ($pattern === $host || (str_starts_with($pattern, '*.') && str_ends_with($host, substr($pattern, 1)))) {
                return true;
            }
        }

        return false;
    }

    public static function isPublicIp(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        // IPv4-mapped (::ffff:a.b.c.d), IPv4-compatible and NAT64 (64:ff9b::a.b.c.d) addresses: judge the embedded IPv4.
        if (str_contains($ip, ':') && preg_match('/^(?:::ffff:|::|64:ff9b::)(\d+\.\d+\.\d+\.\d+)$/i', $ip, $m)) {
            return self::isPublicIp($m[1]);
        }

        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        $blocked = [
            '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
            '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24',
            '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
            '::/128', '::1/128', '64:ff9b::/96', '64:ff9b:1::/48', '100::/64', '2001::/23', '2001:db8::/32',
            '2002::/16', 'fc00::/7', 'fe80::/10', 'fec0::/10', 'ff00::/8',
        ];

        foreach ($blocked as $cidr) {
            if (self::inCidr($ip, $cidr)) {
                return false;
            }
        }

        return true;
    }

    private static function inCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr);
        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton($subnet);
        if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }

        $bits = (int) $bits;
        $bytes = intdiv($bits, 8);
        if (strncmp($ipBin, $subnetBin, $bytes) !== 0) {
            return false;
        }

        $rest = $bits % 8;
        if ($rest === 0) {
            return true;
        }

        $mask = chr((0xFF << (8 - $rest)) & 0xFF);

        return ($ipBin[$bytes] & $mask) === ($subnetBin[$bytes] & $mask);
    }

    /** @return list<string> */
    public static function dns(string $host): array
    {
        $ips = [];
        foreach ([DNS_A, DNS_AAAA] as $type) {
            $records = @dns_get_record($host, $type);
            foreach ($records ?: [] as $record) {
                if (isset($record['ip'])) {
                    $ips[] = $record['ip'];
                }
                if (isset($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
