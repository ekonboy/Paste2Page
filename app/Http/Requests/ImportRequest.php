<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_url' => ['nullable', 'url', 'max:2048'],
            'content' => ['nullable', 'string', 'max:300000'],
            'cta_label' => ['nullable', 'string', 'max:120'],
            'tone' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $sourceUrl = (string) $this->input('source_url', '');
            $content = (string) $this->input('content', '');

            if (trim($sourceUrl) === '' && trim($content) === '') {
                $validator->errors()->add(
                    'source_url',
                    'Debes indicar una URL o pegar contenido.'
                );
            }
        });
    }
}
