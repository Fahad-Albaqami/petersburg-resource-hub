<?php

declare(strict_types=1);

namespace App\Crawler;

/** Reads a robots.txt file, where a website says which pages crawlers may open. */
final class Robots
{
    /** @var list<array{bool, string}> */
    private array $rules = [];

    public function __construct(string $text, string $agent)
    {
        $groups = [];
        $names = [];
        $readingNames = false;
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim((string) preg_replace('/#.*/', '', $line));
            if (preg_match('/^(user-agent|allow|disallow)\s*:\s*(.*)$/i', $line, $match) !== 1) {
                continue;
            }
            [$key, $value] = [strtolower($match[1]), $match[2]];
            if ($key === 'user-agent') {
                $names = $readingNames ? [...$names, strtolower($value)] : [strtolower($value)];
                $readingNames = true;
                foreach ($names as $name) {
                    $groups[$name] ??= [];
                }
                continue;
            }
            $readingNames = false;
            foreach ($names as $name) {
                if ($value !== '') {
                    $groups[$name][] = [$key === 'allow', $value];
                }
            }
        }
        // Rules written for this crawler replace the rules for everyone.
        $this->rules = $groups[strtolower($agent)] ?? $groups['*'] ?? [];
    }

    /** The longest matching rule wins, and "allow" wins a tie. */
    public function allows(string $path): bool
    {
        $allowed = true;
        $length = -1;
        foreach ($this->rules as [$allow, $pattern]) {
            $regex = str_replace(['\*', '\$'], ['.*', '$'], preg_quote($pattern, '#'));
            if (preg_match("#^$regex#", $path) === 1 && (strlen($pattern) > $length || (strlen($pattern) === $length && $allow))) {
                $allowed = $allow;
                $length = strlen($pattern);
            }
        }

        return $allowed;
    }
}
