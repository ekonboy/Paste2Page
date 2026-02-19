<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;
use Throwable;

class OpenAiHomeGenerator
{
    public function generate(array $input, array $extracted): ?array
    {
        $apiKey = (string) config('paste2page.openai.api_key');
        if ($apiKey === '') {
            return null;
        }

        $rules = file_exists(base_path('RULES.md'))
            ? (string) file_get_contents(base_path('RULES.md'))
            : 'Devuelve JSON válido para una home.';

        $payload = [
            'model' => (string) config('paste2page.openai.model', 'gpt-4o-mini'),
            'temperature' => (float) config('paste2page.openai.temperature', 0.2),
            'max_tokens' => (int) config('paste2page.openai.max_tokens', 2200),
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => "Sigue estas reglas de salida JSON estricta:\n{$rules}",
                ],
                [
                    'role' => 'user',
                    'content' => json_encode([
                        'input' => $input,
                        'extracted' => $extracted,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            ],
        ];

        try {
            $response = Http::withToken($apiKey)
                ->timeout((int) config('paste2page.openai.timeout', 60))
                ->post('https://api.openai.com/v1/chat/completions', $payload)
                ->throw()
                ->json();

            $content = $response['choices'][0]['message']['content'] ?? null;
            if (! is_string($content) || $content === '') {
                return null;
            }

            $decoded = json_decode($content, true);
            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }
}
