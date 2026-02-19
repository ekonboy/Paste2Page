<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\QuickEditDemoRequest;
use App\Models\Demo;
use App\Services\Import\ImportDemoService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DemoController extends Controller
{
    public function quickEdit(
        QuickEditDemoRequest $request,
        Demo $demo,
        ImportDemoService $importService
    ): JsonResponse {
        $demo->update([
            'manual_edits' => array_filter($request->validated(), fn ($value) => $value !== null && $value !== ''),
        ]);

        return response()->json([
            'ok' => true,
            'payload' => $importService->resolvedPayload($demo->fresh()),
        ]);
    }
}
