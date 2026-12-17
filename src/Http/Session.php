<?php

declare(strict_types=1);

namespace App\Http;

final class Session
{
    /** @param array<string, mixed> $data */
    public function __construct(private array &$data)
    {
    }

    public static function start(): self
    {
        session_name('hub_session');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();

        return new self($_SESSION);
    }

    public function userId(): ?int
    {
        return isset($this->data['user_id']) ? (int) $this->data['user_id'] : null;
    }

    public function signIn(int $userId): void
    {
        $this->reset();
        $this->data['user_id'] = $userId;
    }

    public function signOut(): void
    {
        $this->reset();
    }

    public function csrfToken(): string
    {
        return $this->data['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function csrfMatches(mixed $token): bool
    {
        return is_string($token) && isset($this->data['csrf']) && hash_equals($this->data['csrf'], $token);
    }

    public function flash(string $message): void
    {
        $this->data['flash'] = $message;
    }

    public function takeFlash(): ?string
    {
        $message = $this->data['flash'] ?? null;
        unset($this->data['flash']);

        return $message;
    }

    /** A new session id on every sign-in and sign-out stops session fixation. */
    private function reset(): void
    {
        $this->data = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
