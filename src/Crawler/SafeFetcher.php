<?php

declare(strict_types=1);

namespace App\Crawler;

use Closure;

/**
 * Downloads pages from the public internet only.
 *
 * Without these checks, someone could point the crawler at this server's own files
 * or at private machines next to it (an attack called SSRF).
 */
final class SafeFetcher implements PageFetcher
{
    public const AGENT = 'PetersburgResourceHub';
    private const MAX_BYTES = 1_000_000;
    private const SECONDS = 6;

    private readonly Closure $isAllowedIp;

    /**
     * @param list<int> $ports
     * @param (Closure(string): bool)|null $isAllowedIp replaced only in tests
     */
    public function __construct(private readonly array $ports = [80, 443], ?Closure $isAllowedIp = null)
    {
        $this->isAllowedIp = $isAllowedIp ?? self::isPublicIp(...);
    }

    public function fetch(string $url): ?Page
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user'])) {
            return null;
        }
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $ip = $this->safeIp($host);
        if ($ip === null || !in_array($port, $this->ports, true)) {
            return null;
        }

        $body = '';
        $location = null;
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            // Connect to the address we just checked, so a second lookup cannot give a different one.
            CURLOPT_RESOLVE => ["$host:$port:$ip"],
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_PROXY => '',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => self::SECONDS,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => self::AGENT . '/1.0',
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$location): int {
                if (stripos($line, 'location:') === 0) {
                    $location = trim(substr($line, 9));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body): int {
                $body .= $chunk;
                // A different number tells curl to stop the download.
                return strlen($body) > self::MAX_BYTES ? -1 : strlen($chunk);
            },
        ]);
        curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $type = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        $problem = curl_errno($curl);
        curl_close($curl);

        $stoppedByUs = $problem === CURLE_WRITE_ERROR && strlen($body) > self::MAX_BYTES;

        return $status === 0 || ($problem !== 0 && !$stoppedByUs)
            ? null
            : new Page($status, substr($body, 0, self::MAX_BYTES), $type, $location);
    }

    public static function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) !== false
            && (int) explode('.', $ip)[0] < 224;
    }

    /** Every address of the host must be allowed, not only the first. */
    private function safeIp(string $host): ?string
    {
        $ips = gethostbynamel($host) ?: [];
        foreach ($ips as $ip) {
            if (!($this->isAllowedIp)($ip)) {
                return null;
            }
        }

        return $ips[0] ?? null;
    }
}
