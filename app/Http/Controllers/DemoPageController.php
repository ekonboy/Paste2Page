<?php

namespace App\Http\Controllers;

use App\Models\Demo;
use App\Services\Import\ImportDemoService;
use Inertia\Inertia;
use Inertia\Response;

class DemoPageController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Demos/Create');
    }

    public function show(Demo $demo, ImportDemoService $importService): Response
    {
        return Inertia::render('Demos/Show', [
            'demo' => [
                'token' => $demo->share_token,
                'status' => $demo->status,
            ],
            'payload' => $importService->resolvedPayload($demo),
        ]);
    }

    public function studio(Demo $demo, ImportDemoService $importService): Response
    {
        return Inertia::render('Demos/Studio', [
            'demo' => [
                'token' => $demo->share_token,
                'status' => $demo->status,
                'source_url' => $demo->source_url,
                'manual_edits' => $demo->manual_edits ?? [],
                'notes' => $demo->import_notes ?? [],
            ],
            'payload' => $importService->resolvedPayload($demo),
        ]);
    }
}
