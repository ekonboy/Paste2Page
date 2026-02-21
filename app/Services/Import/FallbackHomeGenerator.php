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
        $paragraphs = array_values(array_filter(array_map(
            fn ($p) => $this->cleanText((string) $p),
            $extracted['paragraphs'] ?? []
        )));

        $headline = $extracted['headings'][0]
            ?? ($extracted['title'] ?: 'Tu negocio, explicado con claridad');
        $subheadline = $paragraphs[0] ?? ($sentences[0] ?? 'Creamos una propuesta clara y directa para tu home.');
        $ctaLabel = trim((string) ($input['cta_label'] ?? 'Solicitar informacion'));
        $primaryColor = (string) ($extracted['primary_color'] ?? '#22d3ee');

        $assets = [];
        foreach (array_slice($extracted['images'] ?? [], 0, 8) as $index => $image) {
            $assets[] = [
                'id' => 'img_'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'role' => $index === 0 ? 'hero' : 'gallery',
                'original_url' => $image['url'] ?? '',
                'alt' => $image['alt'] ?? '',
                'notes' => '',
            ];
        }

        $serviceItems = $this->serviceItems($extracted, $sentences, $assets);
        $blocks = [[
            'id' => 'b001',
            'type' => 'services',
            'title' => 'Servicios',
            'body' => Str::limit(
                $paragraphs[1] ?? ($extracted['description'] ?? 'Servicios para agencias y negocios digitales.'),
                320,
                ''
            ),
            'bullets' => [],
            'items' => $serviceItems,
            'image_asset_id' => '',
            'ctas' => [],
        ]];

        return [
            'meta' => [
                'project' => 'paste2page',
                'lang' => 'es-ES',
                'layout_mode' => (string) ($input['layout_mode'] ?? 'vistarapida'),
                'template_name' => 'vistarapida',
                'source_url' => (string) ($input['source_url'] ?? ''),
                'business_name' => (string) ($extracted['business_name'] ?? ''),
                'page_title' => (string) ($extracted['title'] ?? ''),
                'page_description' => (string) ($extracted['description'] ?? ''),
                'primary_color' => $primaryColor,
                'keywords' => $this->keywords($text),
                'import_status' => 'fallback',
                'import_notes' => ['Se aplico modo fallback por falta de respuesta IA o contenido incompleto.'],
            ],
            'theme' => [
                'preset' => 'default',
                'colors' => [
                    'primary' => $primaryColor,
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
                'title' => 'Footer',
                'body' => 'Contacto, enlaces y cierre de marca.',
                'ctas' => [
                    ['label' => $ctaLabel !== '' ? $ctaLabel : 'Contactar', 'href' => '#contacto', 'variant' => 'primary'],
                ],
            ],
        ];
    }

    private function serviceItems(array $extracted, array $sentences, array $assets): array
    {
        $headings = array_values(array_filter(array_map(
            fn ($h) => $this->cleanText((string) $h),
            $extracted['headings'] ?? []
        )));
        $paragraphs = array_values(array_filter(array_map(
            fn ($p) => $this->cleanText((string) $p),
            $extracted['paragraphs'] ?? []
        )));

        $priorityTitles = ['Web sólida y eficiente', 'Una extensión de tu equipo', 'Desarrollo ágil que acelera tu proyecto', 'Libera tu negocio de limitaciones técnicas', 'El rendimiento se convierte en ventas', 'Optimización', 'Productividad', 'Integraciones', 'Programación'];
        $pickedTitles = [];
        $seen = [];

        foreach ($priorityTitles as $target) {
            $found = collect($headings)->first(function ($heading) use ($target) {
                return Str::contains(Str::lower($heading), Str::lower($target));
            });

            $candidate = $found ?: $target;
            $key = Str::lower($candidate);
            if (!isset($seen[$key])) {
                $pickedTitles[] = $candidate;
                $seen[$key] = true;
            }
        }

        $bannedTokens = ['inicio', 'contacto', 'proyectos destacados', 'stack tecnológico', 'hazme pull', 'comunidad'];
        foreach ($headings as $heading) {
            if (mb_strlen($heading) < 10) {
                continue;
            }

            $lower = Str::lower($heading);
            if (collect($bannedTokens)->contains(fn ($token) => Str::contains($lower, $token))) {
                continue;
            }

            if (!isset($seen[$lower])) {
                $pickedTitles[] = $heading;
                $seen[$lower] = true;
            }

            if (count($pickedTitles) >= 12) {
                break;
            }
        }

        $items = [];
        $targetCount = max(6, min(12, count($pickedTitles)));

        for ($i = 0; $i < $targetCount; $i++) {
            $title = $pickedTitles[$i] ?? ('Servicio '.($i + 1));
            $body = $paragraphs[$i + 1]
                ?? $paragraphs[0]
                ?? $sentences[$i + 1]
                ?? 'Servicio orientado a resultados y experiencia de usuario.';
            $asset = $assets[$i + 1]['id'] ?? $assets[($i % max(count($assets), 1))]['id'] ?? '';

            $items[] = [
                'title' => Str::limit($title, 70, ''),
                'body' => Str::limit($this->cleanText($body), 220, ''),
                'image_asset_id' => $asset,
            ];
        }

        return $items;
    }

    private function cleanText(string $value): string
    {
        $value = preg_replace('/\s+/', ' ', trim($value)) ?? '';
        return trim($value);
    }

    private function keywords(string $text): array
    {
        $clean = Str::of($text)
            ->lower()
            ->replaceMatches('/[^\p{L}\p{N}\s]/u', ' ')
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
