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
            'theme_mode' => ['nullable', 'in:light,dark'],
            'menu_text' => ['nullable', 'string', 'max:4000'],
            'menu_logo_asset_id' => ['nullable', 'string', 'max:80'],
            'menu_dark_background' => ['nullable', 'boolean'],
            'hero' => ['required', 'array'],
            'hero.headline' => ['required', 'string', 'max:180'],
            'hero.subheadline' => ['required', 'string', 'max:1200'],
            'hero.enable_cta' => ['nullable', 'boolean'],
            'hero.cta_text' => ['nullable', 'string', 'max:120'],
            'hero.image_mode' => ['nullable', 'in:none,auto,select,background_auto,background_select'],
            'hero.image_asset_id' => ['nullable', 'string', 'max:80'],
            'sections' => ['required', 'array', 'min:1', 'max:30'],
            'sections.*.type' => ['nullable', 'in:content,ecommerce,cta,form'],
            'sections.*.title' => ['nullable', 'string', 'max:180'],
            'sections.*.body' => ['nullable', 'string', 'max:5000'],
            'sections.*.content_width_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'sections.*.text_max_width' => ['nullable', 'integer', 'min:520', 'max:1200'],
            'sections.*.button_text' => ['nullable', 'string', 'max:120'],
            'sections.*.belongs_to_previous' => ['nullable', 'boolean'],
            'sections.*.image_mode' => ['nullable', 'in:none,auto,select'],
            'sections.*.image_asset_id' => ['nullable', 'string', 'max:80'],
            'sections.*.is_gallery' => ['nullable', 'boolean'],
            'sections.*.ecommerce_image_ids' => ['nullable', 'array'],
            'sections.*.ecommerce_image_ids.*' => ['string', 'max:80'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $sourceUrl = trim((string) $this->input('source_url', ''));
        if ($sourceUrl !== '' && ! preg_match('#^https?://#i', $sourceUrl)) {
            $sourceUrl = 'https://'.$sourceUrl;
        }

        $this->merge([
            'source_url' => $sourceUrl,
            'theme_mode' => $this->input('theme_mode', 'light'),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $sections = $this->input('sections', []);
            $hero = $this->input('hero', []);

            if (is_array($hero) && (bool) ($hero['enable_cta'] ?? false)) {
                $ctaText = trim((string) ($hero['cta_text'] ?? ''));
                if ($ctaText === '') {
                    $validator->errors()->add('hero.cta_text', 'El texto del CTA del hero es obligatorio.');
                }
            }

            if (! is_array($sections)) {
                return;
            }

            foreach ($sections as $index => $section) {
                if (! is_array($section)) {
                    continue;
                }

                $type = (string) ($section['type'] ?? 'content');
                $belongsToPrevious = (bool) ($section['belongs_to_previous'] ?? false);
                $title = trim((string) ($section['title'] ?? ''));

                if (! in_array($type, ['form'], true) && ! ($type === 'cta' && $belongsToPrevious) && $title === '') {
                    $validator->errors()->add(
                        "sections.{$index}.title",
                        'El titulo es obligatorio en esta seccion.'
                    );
                }

                if ($type !== 'ecommerce') {
                    continue;
                }

                $ids = $section['ecommerce_image_ids'] ?? [];
                if (! is_array($ids) || count($ids) < 4 || count($ids) > 8) {
                    $validator->errors()->add(
                        "sections.{$index}.ecommerce_image_ids",
                        'La seccion ecommerce requiere entre 4 y 8 imagenes.'
                    );
                }
            }
        });
    }
}
