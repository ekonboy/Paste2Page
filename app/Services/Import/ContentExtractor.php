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
            $src = trim(
                (string) ($node->attributes?->getNamedItem('src')?->nodeValue
                ?: $node->attributes?->getNamedItem('data-src')?->nodeValue)
            );
            if ($src === '') {
                continue;
            }

            $alt = trim((string) $node->attributes?->getNamedItem('alt')?->nodeValue);
            $images[] = [
                'url' => $this->absolutizeUrl($src, $sourceUrl),
                'alt' => Str::limit($alt, 120, ''),
            ];
        }

        $text = trim(implode("\n", array_filter(array_merge($headings, $paragraphs))));

        return [
            'title' => $title,
            'description' => $description,
            'business_name' => $businessName,
            'text' => $text,
            'headings' => $headings,
            'links' => array_values(array_unique($links, SORT_REGULAR)),
            'images' => array_values(array_unique($images, SORT_REGULAR)),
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
}
