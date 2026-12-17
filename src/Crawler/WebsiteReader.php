<?php

declare(strict_types=1);

namespace App\Crawler;

/**
 * Reads a few pages of one website and suggests details for a listing.
 *
 * This is the rebuilt version of the crawler from the 2022 project. That one followed
 * every link and saved raw HTML. This one stays on one site, opens the pages most likely
 * to have contact details, and returns only the facts.
 */
final class WebsiteReader
{
    private const MAX_PAGES = 5;
    private const MAX_REDIRECTS = 3;
    private const MAX_SECONDS = 20;
    private const USEFUL = '/contact|about|location|visit|hours|connect/i';

    /** @var array<string, ?Robots> null means the site did not give a usable answer */
    private array $robots = [];

    public function __construct(private readonly PageFetcher $fetcher, private readonly int $pauseMilliseconds = 300)
    {
    }

    /**
     * @return array{values: array<string, string>, pages: list<string>}|null null when the site could not be read
     */
    public function read(string $url): ?array
    {
        $started = microtime(true);
        $home = $this->open($url);
        if ($home === null) {
            return null;
        }

        $pages = [$home];
        foreach ($this->usefulLinks($home) as $link) {
            if (count($pages) >= self::MAX_PAGES || microtime(true) - $started > self::MAX_SECONDS) {
                break;
            }
            usleep($this->pauseMilliseconds * 1000);
            $page = $this->open($link, Url::site($home->url));
            if ($page !== null) {
                $pages[] = $page;
            }
        }

        $find = static function (string $fact, array $pages): string {
            foreach ($pages as $page) {
                if ($page->$fact() !== '') {
                    return $page->$fact();
                }
            }

            return '';
        };

        return [
            'values' => [
                'title' => mb_substr($home->name(), 0, 150),
                'description' => mb_substr($find('description', $pages), 0, 1000),
                'url' => $url,
                'phone' => $find('phone', $pages),
                'email' => $find('email', $pages),
                'address' => mb_substr($find('address', $pages), 0, 200),
            ],
            'pages' => array_map(static fn (HtmlPage $page): string => $page->url, $pages),
        ];
    }

    /** Opens one page, checking robots.txt again after each redirect. */
    private function open(string $url, ?string $onlySite = null): ?HtmlPage
    {
        for ($step = 0; $step <= self::MAX_REDIRECTS; $step++) {
            if (($onlySite !== null && Url::site($url) !== $onlySite) || !$this->allowed($url)) {
                return null;
            }
            $page = $this->fetcher->fetch($url);
            if ($page === null) {
                return null;
            }
            if ($page->status >= 300 && $page->status < 400 && $page->location !== null) {
                $next = Url::join($url, $page->location);
                if ($next === null) {
                    return null;
                }
                $url = $next;
                continue;
            }

            return $page->isHtml() ? new HtmlPage($page->body, $url, $page->type) : null;
        }

        return null;
    }

    private function allowed(string $url): bool
    {
        $site = Url::site($url);
        if (!array_key_exists($site, $this->robots)) {
            $file = $this->fetcher->fetch("$site/robots.txt");
            for ($step = 0; $step < self::MAX_REDIRECTS && $file !== null && $file->status >= 300 && $file->status < 400; $step++) {
                $next = Url::join("$site/robots.txt", (string) $file->location);
                $file = $next === null ? null : $this->fetcher->fetch($next);
            }
            // No file means no rules. A server error means "ask later", so the crawler stays out.
            $this->robots[$site] = match (true) {
                $file === null, $file->status >= 500 => null,
                $file->status === 200 => new Robots($file->body, SafeFetcher::AGENT),
                default => new Robots('', SafeFetcher::AGENT),
            };
        }

        return $this->robots[$site]?->allows(Url::path($url)) ?? false;
    }

    /** @return list<string> */
    private function usefulLinks(HtmlPage $home): array
    {
        $found = [];
        foreach ($home->links() as [$url, $words]) {
            $sameSite = Url::site($url) === Url::site($home->url);
            $path = Url::path($url);
            if ($sameSite && $url !== $home->url && (preg_match(self::USEFUL, $path) === 1 || preg_match(self::USEFUL, $words) === 1)) {
                // Contact pages first, because they usually have the phone number and address.
                $found[$url] ??= stripos("$path $words", 'contact') !== false ? 0 : 1;
            }
        }
        asort($found);

        return array_keys($found);
    }
}
