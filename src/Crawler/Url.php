<?php

declare(strict_types=1);

namespace App\Crawler;

final class Url
{
    /** Turns a link such as "/contact" or "../about" into a full address. Only web links are returned. */
    public static function join(string $base, string $link): ?string
    {
        $link = explode('#', $link)[0];
        $scheme = parse_url($link, PHP_URL_SCHEME);
        if ($link === '' || $scheme === false) {
            return null;
        }
        if (is_string($scheme) || preg_match('/^[a-z][a-z0-9+.-]*:/i', $link) === 1) {
            return in_array(strtolower((string) $scheme), ['http', 'https'], true) ? $link : null;
        }
        $parts = parse_url($base);
        if (str_starts_with($link, '//')) {
            return "{$parts['scheme']}:$link";
        }
        $site = self::site($base);
        $basePath = $parts['path'] ?? '/';
        if ($link[0] === '?') {
            return $site . $basePath . $link;
        }

        [$path, $query] = explode('?', $link, 2) + [1 => null];
        if ($path[0] !== '/') {
            $path = substr($basePath, 0, (int) strrpos($basePath, '/')) . '/' . $path;
        }
        $clean = [];
        foreach (explode('/', $path) as $piece) {
            if ($piece === '..') {
                array_pop($clean);
            } elseif ($piece !== '.' && $piece !== '') {
                $clean[] = $piece;
            }
        }
        $end = $clean !== [] && str_ends_with($path, '/') ? '/' : '';

        return $site . '/' . implode('/', $clean) . $end . ($query === null ? '' : "?$query");
    }

    /** "https://example.org/a?b=c" becomes "https://example.org". */
    public static function site(string $url): string
    {
        $parts = parse_url($url);

        return strtolower(($parts['scheme'] ?? '') . '://' . ($parts['host'] ?? '')) . (isset($parts['port']) ? ":{$parts['port']}" : '');
    }

    public static function path(string $url): string
    {
        $parts = parse_url($url);

        return ($parts['path'] ?? '/') . (isset($parts['query']) ? "?{$parts['query']}" : '');
    }
}
