<?php

declare(strict_types=1);

namespace App\Crawler;

interface PageFetcher
{
    /** Requests one address, without following redirects. Returns null when there is no usable answer. */
    public function fetch(string $url): ?Page;
}
