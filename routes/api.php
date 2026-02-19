<?php

use App\Http\Controllers\Api\DemoController;
use App\Http\Controllers\Api\ImportController;
use Illuminate\Support\Facades\Route;

Route::post('/import', [ImportController::class, 'store'])->name('api.import.store');
Route::patch('/demos/{demo:share_token}/quick-edit', [DemoController::class, 'quickEdit'])
    ->name('api.demos.quick-edit');
