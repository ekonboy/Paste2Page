<?php

namespace App\Services;

class EmailTemplateRenderer
{
    /**
     * @return array<string, string>
     */
    public function placeholders(): array
    {
        return [
            '{{empresa}}' => 'Nombre de la empresa',
            '{{portfolio_url}}' => 'URL del portfolio para esa empresa',
            '{{contacto_nombre}}' => 'Nombre de la persona de contacto',
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $content, array $data): string
    {
        $replacements = [
            '{{empresa}}' => (string) ($data['company'] ?? ''),
            '{{portfolio_url}}' => (string) ($data['portfolio_url'] ?? ''),
            '{{contacto_nombre}}' => (string) ($data['contact_name'] ?? ''),
        ];

        return strtr($content, $replacements);
    }
}
