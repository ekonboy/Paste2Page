<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ImportRequest;
use App\Services\Import\ImportDemoService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ImportController extends Controller
{
    public function detectImages(Request $request, ImportDemoService $importService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'source_url' => ['required', 'url', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'URL invalida para detectar imagenes.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $assets = $importService->detectImages((string) $validator->validated()['source_url']);

        return response()->json([
            'assets' => $assets,
        ]);
    }

    public function store(ImportRequest $request, ImportDemoService $importService): JsonResponse
    {
        $demo = $importService->import($request->validated());
        $payload = $importService->resolvedPayload($demo);

        return response()->json([
            'demo' => [
                'token' => $demo->share_token,
                'status' => $demo->status,
                'share_url' => route('demos.show', $demo->share_token),
                'studio_url' => route('demos.studio', $demo->share_token),
                'created_at' => $demo->created_at?->toISOString(),
            ],
            'payload' => $payload,
        ]);
    }
}
