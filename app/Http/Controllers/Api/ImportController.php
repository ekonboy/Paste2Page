<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ImportRequest;
use App\Services\Import\ImportDemoService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ImportController extends Controller
{
    public function store(ImportRequest $request, ImportDemoService $importService): JsonResponse
    {
        $demo = $importService->import($request->validated());
        $payload = $importService->resolvedPayload($demo);

        return response()->json([
            'demo' => [
                'token' => $demo->share_token,
                'status' => $demo->status,
                'share_url' => route('demos.show', $demo->share_token),
                'created_at' => $demo->created_at?->toISOString(),
            ],
            'payload' => $payload,
        ]);
    }
}
