<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImageDownloader
{
    public function downloadMany(string $token, array $assets): array
    {
        $maxImages = (int) config('paste2page.import.max_images', 10);
        $assets = array_slice($assets, 0, $maxImages);

        foreach ($assets as $index => $asset) {
            $url = trim((string) ($asset['original_url'] ?? ''));
            if ($url === '' || ! Str::startsWith($url, ['http://', 'https://'])) {
                $assets[$index]['stored_path'] = null;
                continue;
            }

            try {
                $response = Http::timeout((int) config('paste2page.import.timeout', 15))
                    ->get($url);

                if (! $response->successful()) {
                    $response = Http::timeout((int) config('paste2page.import.timeout', 15))
                        ->withOptions(['verify' => false])
                        ->get($url);
                    if (! $response->successful()) {
                        $assets[$index]['stored_path'] = null;
                        continue;
                    }
                }

                $extension = $this->extensionFromResponse(
                    (string) $response->header('Content-Type'),
                    $url
                );

                $filename = 'imports/'.$token.'/'.($asset['id'] ?? ('img_'.$index)).'.'.$extension;
                Storage::disk('public')->put($filename, $response->body());
                $assets[$index]['stored_path'] = $filename;
            } catch (Throwable) {
                $assets[$index]['stored_path'] = null;
            }
        }

        return $assets;
    }

    private function extensionFromResponse(string $contentType, string $url): string
    {
        if (str_contains($contentType, 'png')) {
            return 'png';
        }
        if (str_contains($contentType, 'webp')) {
            return 'webp';
        }
        if (str_contains($contentType, 'gif')) {
            return 'gif';
        }
        if (str_contains($contentType, 'svg')) {
            return 'svg';
        }
        if (str_contains($contentType, 'jpeg') || str_contains($contentType, 'jpg')) {
            return 'jpg';
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)
            ? ($ext === 'jpeg' ? 'jpg' : $ext)
            : 'jpg';
    }
}
