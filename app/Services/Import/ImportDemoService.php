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
        private readonly OpenAiHomeGenerator $openAiGenerator,
        private readonly FallbackHomeGenerator $fallbackGenerator,
        private readonly ImageDownloader $imageDownloader,
        private readonly DemoPayloadResolver $payloadResolver,
    ) {
    }

    public function import(array $input): Demo
    {
        $token = (string) Str::ulid();
        $notes = [];
        $rawInput = trim((string) ($input['content'] ?? ''));
        $sourceUrl = trim((string) ($input['source_url'] ?? ''));

        if ($rawInput === '' && $sourceUrl !== '') {
            $fetched = $this->fetchUrl($sourceUrl);
            $rawInput = $fetched['content'];
            $notes = array_merge($notes, $fetched['notes']);
        }

        $extracted = $this->extractor->extract($rawInput, $sourceUrl);
        if (($extracted['text'] ?? '') === '') {
            $notes[] = 'No se detectó texto suficiente del origen.';
        }

        $generated = $this->openAiGenerator->generate($input, $extracted);
        $status = 'ok';

        if (! is_array($generated)) {
            $generated = $this->fallbackGenerator->generate($input, $extracted);
            $status = 'fallback';
            $notes[] = 'No se recibió respuesta IA válida.';
        }

        $normalized = $this->normalizePayload($generated, $input, $extracted, $status, $notes);
        if ($status === 'ok' && count($normalized['blocks']) < 4) {
            $normalized['meta']['import_status'] = 'partial';
            $status = 'partial';
            $notes[] = 'Contenido reducido: menos de 4 bloques.';
        }

        $normalized['assets'] = $this->imageDownloader->downloadMany($token, $normalized['assets']);
        $normalized['meta']['import_notes'] = $notes;
        $normalized['meta']['import_status'] = $status;

        $demo = Demo::create([
            'share_token' => $token,
            'status' => $status,
            'lang' => $normalized['meta']['lang'] ?? 'es-ES',
            'business_name' => $normalized['meta']['business_name'] ?? null,
            'page_title' => $normalized['meta']['page_title'] ?? null,
            'source_url' => $sourceUrl !== '' ? $sourceUrl : null,
            'raw_input' => $rawInput !== '' ? Str::limit($rawInput, 60000, '') : null,
            'import_notes' => $notes,
            'structured_json' => $normalized,
        ]);

        foreach ($normalized['assets'] as $index => $asset) {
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

    private function fetchUrl(string $url): array
    {
        $notes = [];

        try {
            $response = Http::timeout((int) config('paste2page.import.timeout', 15))
                ->withHeaders([
                    'User-Agent' => 'Paste2PageBot/1.0 (+https://paste2page.infinit2.es)',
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
            return [
                'content' => '',
                'notes' => ['Error de red al descargar la URL.'],
            ];
        }
    }

    private function normalizePayload(
        array $payload,
        array $input,
        array $extracted,
        string $status,
        array $notes
    ): array {
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
        $theme = is_array($payload['theme'] ?? null) ? $payload['theme'] : [];
        $hero = is_array($payload['hero'] ?? null) ? $payload['hero'] : [];
        $blocks = is_array($payload['blocks'] ?? null) ? $payload['blocks'] : [];
        $assets = is_array($payload['assets'] ?? null) ? $payload['assets'] : [];
        $finalCta = is_array($payload['final_cta'] ?? null) ? $payload['final_cta'] : [];

        $meta = array_merge([
            'project' => 'paste2page',
            'lang' => 'es-ES',
            'source_url' => (string) ($input['source_url'] ?? ''),
            'business_name' => (string) ($extracted['business_name'] ?? ''),
            'page_title' => (string) ($extracted['title'] ?? ''),
            'page_description' => (string) ($extracted['description'] ?? ''),
            'keywords' => [],
            'import_status' => $status,
            'import_notes' => $notes,
        ], $meta);

        $theme = array_merge([
            'preset' => 'default',
            'colors' => [
                'primary' => '',
                'secondary' => '',
                'background' => '',
                'surface' => '',
                'text' => '',
            ],
            'typography_hint' => 'moderna',
        ], $theme);

        if (! is_array($theme['colors'] ?? null)) {
            $theme['colors'] = [
                'primary' => '',
                'secondary' => '',
                'background' => '',
                'surface' => '',
                'text' => '',
            ];
        }

        $hero = array_merge([
            'eyebrow' => '',
            'headline' => '',
            'subheadline' => '',
            'image_asset_id' => '',
            'ctas' => [],
        ], $hero);

        if (! is_array($hero['ctas'] ?? null)) {
            $hero['ctas'] = [];
        }

        $normalizedBlocks = [];
        foreach ($blocks as $index => $block) {
            if (! is_array($block)) {
                continue;
            }

            $normalizedBlocks[] = array_merge([
                'id' => 'b'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'type' => 'richtext',
                'title' => '',
                'body' => '',
                'bullets' => [],
                'items' => [],
                'image_asset_id' => '',
                'ctas' => [],
            ], $block);
        }

        if ($normalizedBlocks === []) {
            $normalizedBlocks = $this->fallbackGenerator->generate($input, $extracted)['blocks'];
        }

        $normalizedAssets = [];
        foreach ($assets as $index => $asset) {
            if (! is_array($asset)) {
                continue;
            }

            $normalizedAssets[] = array_merge([
                'id' => 'img_'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'role' => 'section',
                'original_url' => '',
                'alt' => '',
                'notes' => '',
            ], $asset);
        }

        $finalCta = array_merge([
            'title' => '',
            'body' => '',
            'ctas' => [],
        ], $finalCta);

        return [
            'meta' => $meta,
            'theme' => $theme,
            'assets' => $normalizedAssets,
            'hero' => $hero,
            'blocks' => $normalizedBlocks,
            'final_cta' => $finalCta,
        ];
    }
}
