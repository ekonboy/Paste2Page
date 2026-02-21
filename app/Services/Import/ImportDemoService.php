<?php

namespace App\Services\Import;

use App\Models\Demo;
use App\Services\DemoPayloadResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ImportDemoService
{
    public function __construct(
        private readonly ContentExtractor $extractor,
        private readonly ImageDownloader $imageDownloader,
        private readonly DemoPayloadResolver $payloadResolver,
    ) {
    }

    public function import(array $input): Demo
    {
        $token = (string) Str::ulid();
        $notes = [];
        $status = 'ok';
        $rawInput = '';
        $sourceUrl = $this->normalizeSourceUrl((string) ($input['source_url'] ?? ''));

        $extracted = [
            'title' => '',
            'description' => '',
            'business_name' => '',
            'primary_color' => '#22d3ee',
            'images' => [],
        ];

        if ($sourceUrl !== '') {
            $fetched = $this->fetchUrl($sourceUrl);
            $rawInput = $fetched['content'];
            $notes = array_merge($notes, $fetched['notes']);

            if ($rawInput !== '') {
                $extracted = $this->extractor->extract($rawInput, $sourceUrl);
            }
        }

        $payload = $this->buildManualPayload($input, $extracted, $sourceUrl, $notes, $status);
        $payload['assets'] = $this->imageDownloader->downloadMany($token, $payload['assets']);
        $payload['meta']['import_notes'] = $notes;
        $payload['meta']['import_status'] = $status;

        $demo = Demo::create([
            'share_token' => $token,
            'status' => $status,
            'lang' => $payload['meta']['lang'] ?? 'es-ES',
            'business_name' => $payload['meta']['business_name'] ?? null,
            'page_title' => $payload['meta']['page_title'] ?? null,
            'source_url' => $sourceUrl !== '' ? $sourceUrl : null,
            'raw_input' => $rawInput !== '' ? Str::limit($rawInput, 60000, '') : null,
            'import_notes' => $notes,
            'structured_json' => $payload,
        ]);

        foreach ($payload['assets'] as $index => $asset) {
            $demo->assets()->create([
                'asset_id' => $asset['id'] ?? 'img_'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'role' => $asset['role'] ?? null,
                'original_url' => $asset['original_url'] ?? null,
                'stored_path' => $asset['stored_path'] ?? null,
                'alt' => $asset['alt'] ?? null,
                'notes' => $asset['notes'] ?? null,
                'sort_order' => $index,
            ]);
        }

        return $demo->fresh('assets');
    }

    public function resolvedPayload(Demo $demo): array
    {
        return $this->payloadResolver->resolve($demo);
    }

    public function detectImages(string $sourceUrl): array
    {
        $sourceUrl = $this->normalizeSourceUrl($sourceUrl);
        if ($sourceUrl === '') {
            return [];
        }

        $fetched = $this->fetchUrl($sourceUrl);
        $raw = (string) ($fetched['content'] ?? '');
        if ($raw === '') {
            return [];
        }

        $extracted = $this->extractor->extract($raw, $sourceUrl);

        return $this->normalizeAssets($extracted['images'] ?? []);
    }

    private function buildManualPayload(
        array $input,
        array $extracted,
        string $sourceUrl,
        array &$notes,
        string &$status
    ): array {
        $assets = $this->normalizeAssets($extracted['images'] ?? []);
        if ($sourceUrl !== '' && $assets === []) {
            $notes[] = 'No se detectaron imagenes validas en la URL.';
        }

        $heroInput = is_array($input['hero'] ?? null) ? $input['hero'] : [];
        $sectionsInput = is_array($input['sections'] ?? null) ? $input['sections'] : [];
        $menuLogoAssetId = trim((string) ($input['menu_logo_asset_id'] ?? ''));
        $autoCursor = 0;

        $heroImageAssetId = $this->resolveImageAssetId(
            is_array($heroInput) ? $heroInput : [],
            $assets,
            $autoCursor
        );

        $hero = [
            'eyebrow' => '',
            'headline' => trim((string) ($heroInput['headline'] ?? '')),
            'subheadline' => trim((string) ($heroInput['subheadline'] ?? '')),
            'image_asset_id' => $heroImageAssetId,
            'display_mode' => str_contains((string) ($heroInput['image_mode'] ?? ''), 'background')
                ? 'background'
                : 'normal',
            'ctas' => (bool) ($heroInput['enable_cta'] ?? false)
                ? [[
                    'label' => trim((string) ($heroInput['cta_text'] ?? '')) !== ''
                        ? trim((string) ($heroInput['cta_text'] ?? ''))
                        : 'Contactar',
                    'href' => '#contacto',
                    'variant' => 'primary',
                ]]
                : [],
        ];

        if ($heroImageAssetId !== '') {
            $heroIndex = array_search($heroImageAssetId, array_column($assets, 'id'), true);
            if ($heroIndex !== false) {
                $assets[$heroIndex]['role'] = 'hero';
            }
        }

        $blocks = [];
        foreach ($sectionsInput as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = (string) ($section['type'] ?? 'content');
            $imageAssetId = in_array($type, ['ecommerce', 'cta', 'form'], true)
                ? ''
                : $this->resolveImageAssetId($section, $assets, $autoCursor);

            $items = [];
            if ($type === 'ecommerce') {
                $selectedIds = array_values(array_filter(
                    is_array($section['ecommerce_image_ids'] ?? null) ? $section['ecommerce_image_ids'] : [],
                    fn ($id) => is_string($id) && $id !== ''
                ));

                foreach ($selectedIds as $itemIndex => $selectedId) {
                    if (! $this->assetExists($assets, $selectedId)) {
                        continue;
                    }

                    $items[] = [
                        'id' => 'p'.str_pad((string) ($itemIndex + 1), 3, '0', STR_PAD_LEFT),
                        'title' => 'Producto '.($itemIndex + 1),
                        'body' => '',
                        'image_asset_id' => $selectedId,
                        'ctas' => [
                            ['label' => 'Comprar', 'href' => '#', 'variant' => 'primary'],
                        ],
                    ];
                }
            }

            $blocks[] = [
                'id' => 'b'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'type' => match ($type) {
                    'ecommerce' => 'ecommerce',
                    'cta' => 'cta',
                    'form' => 'form',
                    default => 'richtext',
                },
                'title' => $type === 'form'
                    ? 'Solicitar demo'
                    : trim((string) ($section['title'] ?? '')),
                'body' => $type === 'form'
                    ? 'Completa el formulario y te contactaremos con una propuesta adaptada a tu negocio.'
                    : trim((string) ($section['body'] ?? '')),
                'belongs_to_previous' => $type === 'cta'
                    ? (bool) ($section['belongs_to_previous'] ?? false)
                    : false,
                'is_gallery' => $type === 'ecommerce'
                    ? (bool) ($section['is_gallery'] ?? false)
                    : false,
                'content_width_percent' => $type === 'content'
                    ? $this->normalizeContentWidthPercent(
                        $section['content_width_percent'] ?? null,
                        $section['text_max_width'] ?? null
                    )
                    : null,
                'bullets' => [],
                'items' => $items,
                'image_asset_id' => $imageAssetId,
                'ctas' => $type === 'cta'
                    ? [[
                        'label' => trim((string) ($section['button_text'] ?? '')) !== ''
                            ? trim((string) $section['button_text'])
                            : 'Contactar',
                        'href' => '#',
                        'variant' => 'primary',
                    ]]
                    : [],
            ];
        }

        if ($blocks === []) {
            $status = 'fallback';
            $notes[] = 'No se recibieron secciones validas.';
        }

        // Keep explicitly selected assets first so they survive max_images limit.
        $requiredAssetIds = array_values(array_unique(array_filter(array_merge(
            [$heroImageAssetId, $menuLogoAssetId],
            array_map(
                fn (array $block): string => (string) ($block['image_asset_id'] ?? ''),
                $blocks
            ),
            array_reduce($blocks, function (array $carry, array $block): array {
                if (($block['type'] ?? '') !== 'ecommerce') {
                    return $carry;
                }

                foreach (($block['items'] ?? []) as $item) {
                    $id = (string) ($item['image_asset_id'] ?? '');
                    if ($id !== '') {
                        $carry[] = $id;
                    }
                }

                return $carry;
            }, [])
        ), fn ($id) => $id !== '')));
        $assets = $this->prioritizeAssets($assets, $requiredAssetIds);

        return [
            'meta' => [
                'project' => 'paste2page',
                'lang' => 'es-ES',
                'layout_mode' => 'manual_v2',
                'template_name' => 'manual_v2',
                'source_url' => $sourceUrl,
                'menu_items' => $this->menuItemsFromText((string) ($input['menu_text'] ?? '')),
                'logo_asset_id' => $menuLogoAssetId,
                'menu_dark_background' => (bool) ($input['menu_dark_background'] ?? false),
                'business_name' => (string) ($extracted['business_name'] ?? ''),
                'page_title' => (string) ($extracted['title'] ?? ''),
                'page_description' => (string) ($extracted['description'] ?? ''),
                'primary_color' => (string) ($extracted['primary_color'] ?? '#22d3ee'),
                'theme_mode' => (string) ($input['theme_mode'] ?? 'light'),
                'keywords' => [],
                'import_status' => $status,
                'import_notes' => $notes,
            ],
            'theme' => [
                'preset' => 'default',
                'colors' => [
                    'primary' => (string) ($extracted['primary_color'] ?? '#22d3ee'),
                    'secondary' => '',
                    'background' => '',
                    'surface' => '',
                    'text' => '',
                ],
                'typography_hint' => 'moderna',
            ],
            'assets' => $assets,
            'hero' => $hero,
            'blocks' => $blocks,
            'final_cta' => [
                'title' => 'Contacto',
                'body' => 'Cuentanos tu proyecto y te responderemos en menos de 24 horas.',
                'ctas' => [
                    ['label' => 'Contactar', 'href' => '#contacto', 'variant' => 'primary'],
                ],
            ],
        ];
    }

    private function resolveImageAssetId(array $input, array $assets, int &$autoCursor): string
    {
        $mode = (string) ($input['image_mode'] ?? 'none');
        if ($mode === 'none' || $assets === []) {
            return '';
        }

        if (in_array($mode, ['select', 'background_select'], true)) {
            $selected = (string) ($input['image_asset_id'] ?? '');
            foreach ($assets as $asset) {
                if (($asset['id'] ?? '') === $selected) {
                    return $selected;
                }
            }

            return '';
        }

        if (! isset($assets[$autoCursor])) {
            $autoCursor = 0;
        }

        $picked = $assets[$autoCursor]['id'] ?? '';
        $autoCursor++;

        return $picked;
    }

    private function assetExists(array $assets, string $assetId): bool
    {
        foreach ($assets as $asset) {
            if (($asset['id'] ?? '') === $assetId) {
                return true;
            }
        }

        return false;
    }

    private function prioritizeAssets(array $assets, array $requiredIds): array
    {
        if ($assets === [] || $requiredIds === []) {
            return $assets;
        }

        $requiredLookup = array_fill_keys($requiredIds, true);
        $priority = [];
        $rest = [];

        foreach ($assets as $asset) {
            $id = (string) ($asset['id'] ?? '');
            if ($id !== '' && isset($requiredLookup[$id])) {
                $priority[$id] = $asset;
            } else {
                $rest[] = $asset;
            }
        }

        $orderedPriority = [];
        foreach ($requiredIds as $id) {
            if (isset($priority[$id])) {
                $orderedPriority[] = $priority[$id];
            }
        }

        return array_values(array_merge($orderedPriority, $rest));
    }

    private function menuItemsFromText(string $menuText): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $menuText) ?: [];
        $items = [];
        foreach ($lines as $line) {
            $label = trim((string) $line);
            if ($label !== '') {
                $items[] = $label;
            }
        }

        return array_slice($items, 0, 12);
    }

    private function normalizeAssets(array $images): array
    {
        $assets = [];
        $seen = [];
        $index = 1;

        foreach ($images as $image) {
            if (! is_array($image)) {
                continue;
            }

            $url = trim((string) ($image['url'] ?? ''));
            if ($url === '' || isset($seen[$url])) {
                continue;
            }

            $seen[$url] = true;
            $assets[] = [
                'id' => 'img_'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'role' => 'section',
                'original_url' => $url,
                'alt' => trim((string) ($image['alt'] ?? '')),
                'notes' => '',
            ];
            $index++;
        }

        return $assets;
    }

    private function fetchUrl(string $url): array
    {
        $notes = [];

        try {
            $response = Http::timeout((int) config('paste2page.import.timeout', 15))
                ->withHeaders([
                    'User-Agent' => 'Paste2PageBot/2.0 (+https://paste2page.infinit2.es)',
                ])
                ->get($url);

            if (! $response->successful()) {
                return [
                    'content' => '',
                    'notes' => ['No se pudo descargar la URL (HTTP '.$response->status().').'],
                ];
            }

            return [
                'content' => (string) $response->body(),
                'notes' => $notes,
            ];
        } catch (\Throwable) {
            try {
                $retry = Http::timeout((int) config('paste2page.import.timeout', 15))
                    ->withOptions(['verify' => false])
                    ->withHeaders([
                        'User-Agent' => 'Paste2PageBot/2.0 (+https://paste2page.infinit2.es)',
                    ])
                    ->get($url);

                if (! $retry->successful()) {
                    return [
                        'content' => '',
                        'notes' => ['No se pudo descargar la URL (HTTP '.$retry->status().').'],
                    ];
                }

                return [
                    'content' => (string) $retry->body(),
                    'notes' => ['Descarga con verificacion SSL desactivada (solo fallback local).'],
                ];
            } catch (\Throwable) {
                return [
                    'content' => '',
                    'notes' => ['Error de red al descargar la URL.'],
                ];
            }
        }
    }

    private function normalizeSourceUrl(string $sourceUrl): string
    {
        $sourceUrl = trim($sourceUrl);
        if ($sourceUrl !== '' && ! preg_match('#^https?://#i', $sourceUrl)) {
            return 'https://'.$sourceUrl;
        }

        return $sourceUrl;
    }

    private function normalizeContentWidthPercent(mixed $value, mixed $legacyPx = null): int
    {
        if (is_numeric($value)) {
            $percent = (int) $value;

            return max(0, min(100, $percent));
        }

        // Backward compatibility with old px-based saved payloads.
        if (is_numeric($legacyPx)) {
            $percent = (int) round((((int) $legacyPx) / 1312) * 100);

            return max(0, min(100, $percent));
        }

        return 100;
    }
}
