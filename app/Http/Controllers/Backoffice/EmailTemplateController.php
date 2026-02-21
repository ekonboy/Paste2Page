<?php

namespace App\Http\Controllers\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Services\EmailTemplateRenderer;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailTemplateController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Backoffice/Templates/Index', [
            'templates' => EmailTemplate::query()
                ->latest('id')
                ->get(['id', 'name', 'subject', 'updated_at']),
        ]);
    }

    public function create(EmailTemplateRenderer $renderer): Response
    {
        return Inertia::render('Backoffice/Templates/Edit', [
            'template' => null,
            'placeholders' => $renderer->placeholders(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:190'],
            'html_body' => ['required', 'string'],
        ]);

        $template = EmailTemplate::create($validated);

        return redirect()
            ->route('backoffice.templates.edit', $template)
            ->with('success', 'Plantilla creada.');
    }

    public function edit(EmailTemplate $template, EmailTemplateRenderer $renderer): Response
    {
        return Inertia::render('Backoffice/Templates/Edit', [
            'template' => $template->only(['id', 'name', 'subject', 'html_body', 'updated_at']),
            'placeholders' => $renderer->placeholders(),
        ]);
    }

    public function update(Request $request, EmailTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:190'],
            'html_body' => ['required', 'string'],
        ]);

        $template->update($validated);

        return back()->with('success', 'Plantilla guardada.');
    }

    public function destroy(EmailTemplate $template): JsonResponse
    {
        $template->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Plantilla eliminada.',
        ]);
    }
}
