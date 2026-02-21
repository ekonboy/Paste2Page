<?php

namespace App\Services\Import;

use Illuminate\Support\Str;

class ContentExtractor
{
    public function extract(string $raw, string $sourceUrl = ''): array
    {
        $isHtml = Str::contains($raw, ['<html', '<body', '<div', '<p', '<h1']);

        if (! $isHtml) {
            return [
                'title' => '',
                'description' => '',
                'business_name' => '',
                'text' => trim($raw),
                'headings' => [],
                'links' => [],
                'images' => [],
            ];
        }

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML($raw);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        $title = trim($this->firstNodeText($xpath, '//title'));
        $description = trim($this->metaContent($xpath, 'description'));
        $businessName = trim($this->metaContent($xpath, 'og:site_name'));

        $headings = $this->nodeTexts($xpath, '//h1 | //h2 | //h3', 20);
        $paragraphs = $this->nodeTexts($xpath, '//p', 40);

        $links = [];
        foreach ($xpath->query('//a[@href]') as $node) {
            if ($this->isHiddenNode($node)) {
                continue;
            }

            $href = trim((string) $node->attributes?->getNamedItem('href')?->nodeValue);
            $label = trim($node->textContent ?? '');

            if ($href === '' || Str::startsWith($href, ['javascript:', 'mailto:', 'tel:'])) {
                continue;
            }

            $links[] = [
                'label' => Str::limit($label, 120, ''),
                'href' => $this->absolutizeUrl($href, $sourceUrl),
            ];
        }

        $images = [];
        foreach ($xpath->query('//img') as $node) {
            if ($this->isHiddenNode($node)) {
                continue;
            }

            $src = trim(
                (string) ($node->attributes?->getNamedItem('src')?->nodeValue
                ?: $node->attributes?->getNamedItem('data-src')?->nodeValue)
            );
            if ($src === '') {
                continue;
            }

            $alt = trim((string) $node->attributes?->getNamedItem('alt')?->nodeValue);
            $class = trim((string) $node->attributes?->getNamedItem('class')?->nodeValue);
            $id = trim((string) $node->attributes?->getNamedItem('id')?->nodeValue);
            $width = (int) ($node->attributes?->getNamedItem('width')?->nodeValue ?? 0);
            $height = (int) ($node->attributes?->getNamedItem('height')?->nodeValue ?? 0);
            $absoluteUrl = $this->absolutizeUrl($src, $sourceUrl);

            $images[] = [
                'url' => $absoluteUrl,
                'alt' => Str::limit($alt, 120, ''),
                'is_logo' => $this->isLikelyLogo($absoluteUrl, $alt, $class, $id, $width, $height),
            ];
        }

        $text = trim(implode("\n", array_filter(array_merge($headings, $paragraphs))));

        $images = array_values(array_unique($images, SORT_REGULAR));
        $nonLogos = array_values(array_filter($images, fn ($image) => !($image['is_logo'] ?? false)));
        $logos = array_values(array_filter($images, fn ($image) => ($image['is_logo'] ?? false)));

        return [
            'title' => $title,
            'description' => $description,
            'business_name' => $businessName,
            'primary_color' => $this->detectPrimaryColor($raw, $xpath),
            'text' => $text,
            'headings' => $headings,
            'paragraphs' => $paragraphs,
            'links' => array_values(array_unique($links, SORT_REGULAR)),
            'images' => $nonLogos !== [] ? $nonLogos : array_slice($logos, 0, 1),
        ];
    }

    private function firstNodeText(\DOMXPath $xpath, string $query): string
    {
        $node = $xpath->query($query)?->item(0);
        return trim($node?->textContent ?? '');
    }

    private function nodeTexts(\DOMXPath $xpath, string $query, int $limit): array
    {
        $result = [];
        foreach ($xpath->query($query) as $node) {
            if ($this->isHiddenNode($node)) {
                continue;
            }

            $text = trim(preg_replace('/\s+/', ' ', $node->textContent ?? '') ?? '');
            if ($text !== '') {
                $result[] = Str::limit($text, 220, '');
            }
            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }

    private function metaContent(\DOMXPath $xpath, string $name): string
    {
        $node = $xpath->query("//meta[@name='{$name}']")?->item(0)
            ?: $xpath->query("//meta[@property='{$name}']")?->item(0);

        return trim((string) $node?->attributes?->getNamedItem('content')?->nodeValue);
    }

    private function absolutizeUrl(string $url, string $baseUrl): string
    {
        if ($url === '' || Str::startsWith($url, ['http://', 'https://'])) {
            return $url;
        }

        if ($baseUrl === '') {
            return $url;
        }

        if (Str::startsWith($url, '//')) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
            return "{$scheme}:{$url}";
        }

        $parts = parse_url($baseUrl);
        if (! $parts || empty($parts['host'])) {
            return $url;
        }

        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'];
        $port = isset($parts['port']) ? ":{$parts['port']}" : '';

        if (Str::startsWith($url, '/')) {
            return "{$scheme}://{$host}{$port}{$url}";
        }

        $path = $parts['path'] ?? '/';
        $dir = Str::contains($path, '/') ? rtrim(dirname($path), '/') : '';

        return "{$scheme}://{$host}{$port}{$dir}/{$url}";
    }

    private function isLikelyLogo(
        string $url,
        string $alt,
        string $class,
        string $id,
        int $width,
        int $height
    ): bool {
        $haystack = Str::lower($url.' '.$alt.' '.$class.' '.$id);
        $logoHints = ['logo', 'brand', 'favicon', 'icon', 'sprite', 'avatar', 'isotype'];

        if (Str::contains($haystack, $logoHints)) {
            return true;
        }

        if (($width > 0 && $width <= 220) && ($height > 0 && $height <= 120)) {
            return true;
        }

        return false;
    }

    private function detectPrimaryColor(string $raw, \DOMXPath $xpath): string
    {
        $metaTheme = trim($this->metaContent($xpath, 'theme-color'));
        if ($this->isValidHexColor($metaTheme)) {
            return $this->normalizeHexColor($metaTheme);
        }

        $cssVarPatterns = [
            '/--wp--preset--color--primary\s*:\s*(#[0-9a-fA-F]{3,8})/i',
            '/--color-brand-primary(?:-[a-z]+)?\s*:\s*(#[0-9a-fA-F]{3,8})/i',
            '/--primary(?:-color)?\s*:\s*(#[0-9a-fA-F]{3,8})/i',
        ];

        foreach ($cssVarPatterns as $pattern) {
            if (preg_match($pattern, $raw, $matches) === 1 && $this->isValidHexColor($matches[1] ?? '')) {
                return $this->normalizeHexColor($matches[1]);
            }
        }

        if (preg_match_all('/#[0-9a-fA-F]{6}/', $raw, $allHex) > 0) {
            foreach ($allHex[0] as $hex) {
                $normalized = $this->normalizeHexColor($hex);
                if ($this->isUsableAccentColor($normalized)) {
                    return $normalized;
                }
            }
        }

        return '#22d3ee';
    }

    private function isValidHexColor(string $value): bool
    {
        return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', trim($value)) === 1;
    }

    private function normalizeHexColor(string $hex): string
    {
        $hex = trim($hex);
        if (!str_starts_with($hex, '#')) {
            return '#22d3ee';
        }

        if (strlen($hex) === 4) {
            return sprintf(
                '#%s%s%s%s%s%s',
                $hex[1], $hex[1], $hex[2], $hex[2], $hex[3], $hex[3]
            );
        }

        return strtolower(substr($hex, 0, 7));
    }

    private function isUsableAccentColor(string $hex): bool
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return false;
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $luma = (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255;

        return $luma > 0.18 && $luma < 0.88;
    }

    private function isHiddenNode(?\DOMNode $node): bool
    {
        while ($node instanceof \DOMElement) {
            $style = Str::lower((string) $node->getAttribute('style'));

            if ($style !== '' && preg_match('/display\s*:\s*none/', $style) === 1) {
                return true;
            }

            if ($node->hasAttribute('hidden')) {
                return true;
            }

            $node = $node->parentNode;
        }

        return false;
    }
}
