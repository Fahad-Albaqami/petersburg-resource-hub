<?php

declare(strict_types=1);

namespace App\Service;

/** Trims and checks form input, and collects one clear message per field. */
final class Validator
{
    /** @var array<string, string> */
    public array $errors = [];

    /** @var array<string, string> */
    public array $values = [];

    /** @param array<string, mixed> $input */
    public function __construct(private readonly array $input)
    {
    }

    public function text(string $field, string $label, int $max, bool $required = true): self
    {
        $value = $this->read($field);
        if ($required && $value === '') {
            $this->fail($field, "Enter $label.");
        } elseif (mb_strlen($value) > $max) {
            $this->fail($field, ucfirst($label) . " must be $max characters or fewer.");
        }

        return $this;
    }

    public function email(string $field, bool $required = true): self
    {
        $value = $this->read($field);
        if (!$required && $value === '') {
            return $this;
        }
        if (strlen($value) > 190 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->fail($field, 'Enter a full email address, like name@example.com.');
        }

        return $this;
    }

    public function phone(string $field): self
    {
        $value = $this->read($field);
        if ($value !== '' && preg_match('/^[0-9+().\-\s]{3,30}$/', $value) !== 1) {
            $this->fail($field, 'Enter a phone number using digits, like 804-555-0100.');
        }

        return $this;
    }

    /** Only http and https, so a "javascript:" address can never become a link. */
    public function url(string $field): self
    {
        $value = $this->read($field);
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        if (strlen($value) > 500 || !in_array($scheme, ['http', 'https'], true) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            $this->fail($field, 'Enter a full web address that starts with https://.');
        }

        return $this;
    }

    /** @param list<string> $allowed */
    public function choice(string $field, array $allowed, string $message): self
    {
        if (!in_array($this->read($field), $allowed, true)) {
            $this->fail($field, $message);
        }

        return $this;
    }

    /** Passwords are kept out of $values, so a form can never print one back. */
    public function newPassword(string $field, string $repeat): self
    {
        $password = $this->raw($field);
        if (mb_strlen($password) < 10) {
            $this->fail($field, 'Use at least 10 characters.');
        } elseif (strlen($password) > 72) {
            $this->fail($field, 'Use 72 characters or fewer.');
        } elseif ($password !== $this->raw($repeat)) {
            $this->fail($repeat, 'The two passwords do not match.');
        }

        return $this;
    }

    public function fail(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    private function read(string $field): string
    {
        return $this->values[$field] = trim($this->raw($field));
    }

    private function raw(string $field): string
    {
        $value = $this->input[$field] ?? '';

        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? $value : '';
    }
}
