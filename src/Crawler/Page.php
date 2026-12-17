<?php

declare(strict_types=1);

namespace App\Crawler;

/** One answer from a website. */
final class Page
{
    public function __construct(
        public readonly int $status,
        public readonly string $body = '',
        public readonly string $type = 'text/html',
        public readonly ?string $location = null,
    ) {
    }

    public function isHtml(): bool
    {
        return $this->status === 200 && preg_match('#^(text/html|application/xhtml\+xml)\b#i', $this->type) === 1;
    }
}
