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
        if (! isset($payload['meta']) || ! is_array($payload['meta'])) {
            $payload['meta'] = [];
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

        if (! empty($edits['theme_mode']) && in_array($edits['theme_mode'], ['light', 'dark'], true)) {
            $payload['meta']['theme_mode'] = $edits['theme_mode'];
        }

        if (! empty($edits['hero_layout']) && in_array($edits['hero_layout'], ['auto', 'image', 'text'], true)) {
            $payload['meta']['hero_layout'] = $edits['hero_layout'];
        }

        if (! empty($edits['hero_image_asset_id'])) {
            $payload['hero']['image_asset_id'] = $edits['hero_image_asset_id'];
        }

        if (! empty($edits['primary_color']) && preg_match('/^#(?:[0-9a-fA-F]{6})$/', $edits['primary_color']) === 1) {
            if (! isset($payload['theme']) || ! is_array($payload['theme'])) {
                $payload['theme'] = [];
            }
            if (! isset($payload['theme']['colors']) || ! is_array($payload['theme']['colors'])) {
                $payload['theme']['colors'] = [];
            }

            $payload['theme']['colors']['primary'] = strtolower($edits['primary_color']);
            $payload['meta']['primary_color'] = strtolower($edits['primary_color']);
        }

        return $payload;
    }
}
