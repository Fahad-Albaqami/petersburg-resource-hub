<?php

declare(strict_types=1);

namespace Tests;

use App\Crawler\Page;
use App\Crawler\PageFetcher;

/** Pretends to be the internet, and remembers which addresses were opened. */
final class FakeWebsite implements PageFetcher
{
    /** @var list<string> */
    public array $opened = [];

    /** @param array<string, string|Page> $pages */
    public function __construct(private readonly array $pages)
    {
    }

    public function fetch(string $url): ?Page
    {
        $this->opened[] = $url;
        $page = $this->pages[$url] ?? new Page(404);

        return is_string($page) ? new Page(200, $page) : $page;
    }
}
