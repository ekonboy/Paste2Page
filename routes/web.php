<?php

use App\Http\Controllers\DemoPageController;
use App\Http\Controllers\Backoffice\EmailSendController;
use App\Http\Controllers\Backoffice\EmailTemplateController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/login');

Route::get('/demos/new', [DemoPageController::class, 'create'])->name('demos.create');
Route::get('/d/{demo:share_token}', [DemoPageController::class, 'show'])->name('demos.show');
Route::get('/studio/{demo:share_token}', [DemoPageController::class, 'studio'])
    ->middleware('auth')
    ->name('demos.studio');

Route::middleware('auth')->prefix('backoffice')->name('backoffice.')->group(function () {
    Route::redirect('/', '/backoffice/templates');
    Route::get('/templates', [EmailTemplateController::class, 'index'])->name('templates.index');
    Route::get('/templates/new', [EmailTemplateController::class, 'create'])->name('templates.create');
    Route::post('/templates', [EmailTemplateController::class, 'store'])->name('templates.store');
    Route::get('/templates/{template}/edit', [EmailTemplateController::class, 'edit'])->name('templates.edit');
    Route::put('/templates/{template}', [EmailTemplateController::class, 'update'])->name('templates.update');
    Route::delete('/templates/{template}', [EmailTemplateController::class, 'destroy'])->name('templates.destroy');

    Route::get('/send', [EmailSendController::class, 'index'])->name('send.index');
    Route::get('/send/templates/{template}/preview', [EmailSendController::class, 'previewTemplate'])->name('send.template-preview');
    Route::post('/send/drafts', [EmailSendController::class, 'saveDraft'])->name('send.drafts.save');
    Route::get('/send/drafts/{send}/preview', [EmailSendController::class, 'preview'])->name('send.preview');
    Route::post('/send/drafts/{send}/test', [EmailSendController::class, 'sendTest'])->name('send.test');
    Route::post('/send/drafts/{send}/final', [EmailSendController::class, 'sendFinal'])->name('send.final');
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
