<?php

namespace App\Http\Controllers\Backoffice;

use App\Http\Controllers\Controller;
use App\Mail\DynamicTemplateMail;
use App\Models\EmailSend;
use App\Models\EmailTemplate;
use App\Services\EmailTemplateRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class EmailSendController extends Controller
{
    public function index(EmailTemplateRenderer $renderer): Response
    {
        return Inertia::render('Backoffice/Send', [
            'templates' => EmailTemplate::query()
                ->latest('id')
                ->get(['id', 'name', 'subject', 'html_body']),
            'history' => EmailSend::query()
                ->where('status', 'sent')
                ->whereNotNull('sent_at')
                ->latest('sent_at')
                ->limit(50)
                ->get(['id', 'company', 'sent_at']),
            'placeholders' => $renderer->placeholders(),
            'test_email' => 'gabrielrese@gmail.com',
        ]);
    }

    public function saveDraft(Request $request, EmailTemplateRenderer $renderer): JsonResponse
    {
        $validated = $request->validate([
            'draft_id' => ['nullable', 'integer', 'exists:email_sends,id'],
            'template_id' => ['nullable', 'integer', 'exists:email_templates,id'],
            'company' => ['required', 'string', 'max:160'],
            'recipient_email' => ['required', 'email', 'max:190'],
            'reply_to' => ['nullable', 'email', 'max:190'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'portfolio_url' => ['nullable', 'url', 'max:2048'],
            'subject' => ['required', 'string', 'max:190'],
            'html_body' => ['required', 'string'],
        ]);

        $templateId = $validated['template_id'] ?? null;
        $draft = isset($validated['draft_id'])
            ? EmailSend::query()->findOrFail((int) $validated['draft_id'])
            : new EmailSend();

        $renderData = [
            'company' => $validated['company'],
            'contact_name' => $validated['contact_name'] ?? '',
            'portfolio_url' => $validated['portfolio_url'] ?? '',
        ];

        $draft->fill([
            'email_template_id' => $templateId,
            'company' => $validated['company'],
            'recipient_email' => $validated['recipient_email'],
            'reply_to' => $validated['reply_to'] ?? null,
            'contact_name' => $validated['contact_name'] ?? null,
            'portfolio_url' => $validated['portfolio_url'] ?? null,
            'subject' => $renderer->render($validated['subject'], $renderData),
            'html_body' => $renderer->render($validated['html_body'], $renderData),
            'status' => 'draft',
            'sent_at' => null,
        ]);
        $draft->save();

        return response()->json([
            'ok' => true,
            'draft_id' => $draft->id,
            'preview_url' => route('backoffice.send.preview', $draft),
        ]);
    }

    public function preview(EmailSend $send)
    {
        return response($send->html_body, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function previewTemplate(EmailTemplate $template, EmailTemplateRenderer $renderer)
    {
        $sampleData = [
            'company' => 'Empresa Demo',
            'contact_name' => 'Gabriel',
            'portfolio_url' => 'https://exitus.es',
        ];

        $html = $renderer->render($template->html_body, $sampleData);

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function sendTest(EmailSend $send): JsonResponse
    {
        Mail::to('gabrielrese@gmail.com')->send(
            new DynamicTemplateMail($send->subject, $send->html_body, $send->reply_to)
        );

        $send->update(['status' => 'test_sent']);

        return response()->json([
            'ok' => true,
            'message' => 'Test enviado a gabrielrese@gmail.com.',
        ]);
    }

    public function sendFinal(EmailSend $send): JsonResponse
    {
        Mail::to($send->recipient_email)->send(
            new DynamicTemplateMail($send->subject, $send->html_body, $send->reply_to)
        );

        $send->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Email enviado correctamente.',
            'history' => [
                'id' => $send->id,
                'company' => $send->company,
                'sent_at' => $send->sent_at?->toISOString(),
            ],
        ]);
    }
}
