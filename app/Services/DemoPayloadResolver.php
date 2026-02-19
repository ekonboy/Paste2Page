<?php

namespace App\Services;

use App\Models\Demo;

class DemoPayloadResolver
{
    public function resolve(Demo $demo): array
    {
        $payload = $demo->structured_json ?? [];
        $edits = $demo->manual_edits ?? [];

        if (! isset($payload['hero']) || ! is_array($payload['hero'])) {
            $payload['hero'] = [];
        }

        if (! empty($edits['headline'])) {
            $payload['hero']['headline'] = $edits['headline'];
        }

        if (! empty($edits['subheadline'])) {
            $payload['hero']['subheadline'] = $edits['subheadline'];
        }

        if (! empty($edits['cta_label'])) {
            if (! isset($payload['hero']['ctas']) || ! is_array($payload['hero']['ctas'])) {
                $payload['hero']['ctas'] = [];
            }

            if (! isset($payload['hero']['ctas'][0]) || ! is_array($payload['hero']['ctas'][0])) {
                $payload['hero']['ctas'][0] = ['label' => '', 'href' => '#contacto', 'variant' => 'primary'];
            }

            $payload['hero']['ctas'][0]['label'] = $edits['cta_label'];
        }

        return $payload;
    }
}
