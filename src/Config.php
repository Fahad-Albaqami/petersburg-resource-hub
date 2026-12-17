<?php

declare(strict_types=1);

namespace App;

/** Settings come from environment variables, so no password is ever stored in the code. */
final class Config
{
    public function __construct(
        public readonly string $dsn,
        public readonly ?string $dbUser,
        public readonly ?string $dbPassword,
        public readonly string $uploadDir,
        public readonly bool $debug = false,
    ) {
    }

    public static function fromEnvironment(string $root): self
    {
        $env = static function (string $key): ?string {
            $value = getenv($key);
            return $value === false || $value === '' ? null : $value;
        };

        return new self(
            dsn: $env('DB_DSN') ?? "sqlite:$root/var/hub.sqlite",
            dbUser: $env('DB_USER'),
            dbPassword: $env('DB_PASSWORD'),
            uploadDir: $env('UPLOAD_DIR') ?? "$root/public/uploads",
            debug: $env('APP_DEBUG') === '1',
        );
    }
}
