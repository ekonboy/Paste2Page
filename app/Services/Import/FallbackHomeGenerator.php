<?php

namespace App\Services\Import;

use Illuminate\Support\Str;

class FallbackHomeGenerator
{
    public function generate(array $input, array $extracted): array
    {
        $text = $extracted['text'] ?? '';
        $sentences = preg_split('/(?<=[\.\!\?])\s+/', $text) ?: [];
        $sentences = array_values(array_filter(array_map('trim', $sentences)));

        $headline = $extracted['headings'][0]
            ?? ($extracted['title'] ?: 'Tu negocio, explicado con claridad');
        $subheadline = $sentences[0] ?? 'Creamos una propuesta clara y directa para tu home.';
        $ctaLabel = trim((string) ($input['cta_label'] ?? 'Solicitar información'));

        $assets = [];
        foreach (array_slice($extracted['images'] ?? [], 0, 8) as $index => $image) {
            $assets[] = [
                'id' => 'img_'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'role' => $index === 0 ? 'hero' : 'section',
                'original_url' => $image['url'] ?? '',
                'alt' => $image['alt'] ?? '',
                'notes' => '',
            ];
        }

        $blocks = [];
        $blockBodies = array_slice($sentences, 0, 6);
        if (count($blockBodies) < 3) {
            $blockBodies = array_pad($blockBodies, 3, 'Contenido importado automáticamente desde la web original.');
        }

        foreach ($blockBodies as $index => $body) {
            $blocks[] = [
                'id' => 'b'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'type' => 'richtext',
                'title' => $index === 0 ? 'Qué ofrecemos' : 'Bloque '.($index + 1),
                'body' => Str::limit($body, 260, ''),
                'bullets' => [],
                'items' => [],
                'image_asset_id' => $assets[$index]['id'] ?? '',
                'ctas' => [],
            ];
        }

        return [
            'meta' => [
                'project' => 'paste2page',
                'lang' => 'es-ES',
                'source_url' => (string) ($input['source_url'] ?? ''),
                'business_name' => (string) ($extracted['business_name'] ?? ''),
                'page_title' => (string) ($extracted['title'] ?? ''),
                'page_description' => (string) ($extracted['description'] ?? ''),
                'keywords' => $this->keywords($text),
                'import_status' => 'fallback',
                'import_notes' => ['Se aplicó modo fallback por falta de respuesta IA o contenido incompleto.'],
            ],
            'theme' => [
                'preset' => 'default',
                'colors' => [
                    'primary' => '',
                    'secondary' => '',
                    'background' => '',
                    'surface' => '',
                    'text' => '',
                ],
                'typography_hint' => 'moderna',
            ],
            'assets' => $assets,
            'hero' => [
                'eyebrow' => '',
                'headline' => Str::limit($headline, 150, ''),
                'subheadline' => Str::limit($subheadline, 260, ''),
                'image_asset_id' => $assets[0]['id'] ?? '',
                'ctas' => [
                    ['label' => $ctaLabel !== '' ? $ctaLabel : 'Contactar', 'href' => '#contacto', 'variant' => 'primary'],
                ],
            ],
            'blocks' => $blocks,
            'final_cta' => [
                'title' => 'Hablemos de tu proyecto',
                'body' => 'Solicita una propuesta adaptada a tus necesidades.',
                'ctas' => [
                    ['label' => $ctaLabel !== '' ? $ctaLabel : 'Contactar', 'href' => '#contacto', 'variant' => 'primary'],
                ],
            ],
        ];
    }

    private function keywords(string $text): array
    {
        $clean = Str::of($text)
            ->lower()
            ->replaceMatches('/[^a-z0-9áéíóúüñ\s]/u', ' ')
            ->squish()
            ->value();

        $words = preg_split('/\s+/', $clean) ?: [];
        $counts = [];
        $stopwords = ['de', 'la', 'el', 'y', 'en', 'a', 'que', 'los', 'las', 'un', 'una', 'con', 'para', 'por'];

        foreach ($words as $word) {
            if (mb_strlen($word) < 4 || in_array($word, $stopwords, true)) {
                continue;
            }
            $counts[$word] = ($counts[$word] ?? 0) + 1;
        }

        arsort($counts);
        return array_slice(array_keys($counts), 0, 8);
    }
}
