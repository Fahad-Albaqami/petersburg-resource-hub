<?php

declare(strict_types=1);

namespace App\Crawler;

use DOMDocument;
use DOMElement;
use DOMXPath;

/** Picks useful facts out of one web page. */
final class HtmlPage
{
    private readonly DOMXPath $xpath;

    public function __construct(string $html, public readonly string $url, string $type = '')
    {
        $charset = preg_match('/charset=["\']?([\w-]+)/i', $type . ' ' . substr($html, 0, 2048), $match) === 1 ? $match[1] : 'UTF-8';
        $known = array_map('strtolower', mb_list_encodings());
        $html = mb_convert_encoding($html, 'UTF-8', in_array(strtolower($charset), $known, true) ? $charset : 'UTF-8');

        $document = new DOMDocument();
        $before = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($before);
        $this->xpath = new DOMXPath($document);
    }

    public function name(): string
    {
        $siteName = $this->meta('og:site_name');
        if ($siteName !== '') {
            return $siteName;
        }
        // "Home | Hope Center" and "Hope Center - Petersburg" both hold the name in one part.
        $parts = preg_split('/\s+[|–—-]\s+/u', $this->first('//title')) ?: [];
        $parts = array_values(array_filter($parts, static fn (string $part): bool => preg_match('/^(home( ?page)?|welcome|contact( us)?|about( us)?)$/i', $part) !== 1));

        return $parts[0] ?? $this->first('//h1');
    }

    public function description(): string
    {
        return $this->meta('description') ?: $this->meta('og:description');
    }

    public function phone(): string
    {
        foreach ($this->attributes('//a[starts-with(translate(@href, "TEL", "tel"), "tel:")]/@href') as $link) {
            $phone = self::formatPhone(rawurldecode(substr($link, 4)));
            if ($phone !== '') {
                return $phone;
            }
        }
        $pattern = '/(?<![\d.-])(?:\+?1[ .-]?)?\(?[2-9]\d{2}\)?[ .-]?[2-9]\d{2}[ .-]\d{4}(?![\d-])/';

        return preg_match($pattern, $this->text(), $match) === 1 ? self::formatPhone($match[0]) : '';
    }

    public function email(): string
    {
        foreach ($this->attributes('//a[starts-with(translate(@href, "MAILTO", "mailto"), "mailto:")]/@href') as $link) {
            $email = trim(rawurldecode(explode('?', substr($link, 7))[0]));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                return $email;
            }
        }

        return '';
    }

    public function address(): string
    {
        $street = '\d{1,6}\s+(?:[NSEW]\.?\s+)?(?:(?:[A-Z][\w.\'’]*|\d+(?:st|nd|rd|th))\s+){1,4}'
            . '(?:Street|St|Avenue|Ave|Road|Rd|Drive|Dr|Boulevard|Blvd|Lane|Ln|Court|Ct|Circle|Cir|Highway|Hwy|Parkway|Pkwy|Place|Pl|Way|Square|Sq)\b\.?';
        $pattern = '/(?<![\d-])' . $street . '(?:,?\s+(?:Suite|Ste|Unit|Floor|#)\.?\s*[\w-]+)?,?\s+[A-Z][A-Za-z. ]{2,30},?\s+(?:VA|Virginia)\.?,?\s+\d{5}(?:-\d{4})?/u';

        return preg_match($pattern, $this->text(), $match) === 1 ? $match[0] : '';
    }

    /** @return list<array{string, string}> each link's full address and its words */
    public function links(): array
    {
        $links = [];
        foreach ($this->xpath->query('//a[@href]') ?: [] as $link) {
            if ($link instanceof DOMElement) {
                $address = Url::join($this->url, trim($link->getAttribute('href')));
                if ($address !== null) {
                    $links[] = [$address, self::tidy($link->textContent)];
                }
            }
        }

        return $links;
    }

    private function text(): string
    {
        $words = [];
        foreach ($this->xpath->query('//body//text()[not(ancestor::script or ancestor::style or ancestor::noscript)]') ?: [] as $node) {
            $words[] = $node->textContent;
        }

        return self::tidy(implode(' ', $words));
    }

    private function meta(string $name): string
    {
        return self::tidy($this->attributes("//meta[@name='$name' or @property='$name']/@content")[0] ?? '');
    }

    private function first(string $query): string
    {
        return self::tidy((string) ($this->xpath->query($query) ?: null)?->item(0)?->textContent);
    }

    /** @return list<string> */
    private function attributes(string $query): array
    {
        $values = [];
        foreach ($this->xpath->query($query) ?: [] as $node) {
            $values[] = trim((string) $node->nodeValue);
        }

        return $values;
    }

    private static function formatPhone(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);
        if (preg_match('/^1?([2-9]\d{2})([2-9]\d{2})(\d{4})$/', $digits, $match) === 1) {
            return "$match[1]-$match[2]-$match[3]";
        }

        return preg_match('/^[2-9]11$/', $digits) === 1 ? $digits : '';
    }

    private static function tidy(string $text): string
    {
        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }
}
