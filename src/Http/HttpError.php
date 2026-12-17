<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;

/** Stops a request straight away, so no code after a failed check can run. */
final class HttpError extends RuntimeException
{
    public function __construct(public readonly Response $response)
    {
        parent::__construct("HTTP $response->status");
    }
}
