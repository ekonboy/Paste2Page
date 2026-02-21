<?php

namespace Tests\Feature;

use App\Models\Demo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_demo_from_manual_sections(): void
    {
        $response = $this->postJson('/api/import', [
            'hero' => [
                'headline' => 'Consultoria digital',
                'subheadline' => 'Servicios de estrategia y desarrollo web.',
                'image_mode' => 'none',
            ],
            'sections' => [
                [
                    'title' => 'Servicios',
                    'body' => 'Ofrecemos estrategia y desarrollo a medida.',
                    'image_mode' => 'none',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('demo.status', 'ok')
            ->assertJsonPath('payload.hero.headline', 'Consultoria digital')
            ->assertJsonPath('payload.blocks.0.title', 'Servicios')
            ->assertJsonStructure([
                'demo' => ['token', 'status', 'share_url'],
                'payload' => ['meta', 'hero', 'blocks'],
            ]);

        $this->assertDatabaseCount('demos', 1);
    }

    public function test_it_allows_quick_edit_for_existing_demo(): void
    {
        $demo = Demo::create([
            'share_token' => '01HQP2TESTTOKEN',
            'status' => 'fallback',
            'lang' => 'es-ES',
            'structured_json' => [
                'meta' => ['project' => 'paste2page', 'lang' => 'es-ES'],
                'theme' => ['preset' => 'default', 'colors' => [], 'typography_hint' => 'moderna'],
                'assets' => [],
                'hero' => ['headline' => 'Antes', 'subheadline' => 'Antes', 'ctas' => [['label' => 'Antes']]],
                'blocks' => [],
                'final_cta' => ['title' => '', 'body' => '', 'ctas' => []],
            ],
        ]);

        $response = $this->patchJson("/api/demos/{$demo->share_token}/quick-edit", [
            'headline' => 'Nuevo titular',
            'subheadline' => 'Nuevo subtitulo',
            'cta_label' => 'Contactar ahora',
        ]);

        $response->assertOk()
            ->assertJsonPath('payload.hero.headline', 'Nuevo titular')
            ->assertJsonPath('payload.hero.subheadline', 'Nuevo subtitulo')
            ->assertJsonPath('payload.hero.ctas.0.label', 'Contactar ahora');
    }
}
