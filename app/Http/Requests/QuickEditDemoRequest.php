<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuickEditDemoRequest extends FormRequest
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
            'headline' => ['nullable', 'string', 'max:180'],
            'subheadline' => ['nullable', 'string', 'max:320'],
            'cta_label' => ['nullable', 'string', 'max:120'],
            'theme_mode' => ['nullable', 'in:light,dark'],
            'hero_layout' => ['nullable', 'in:auto,image,text'],
            'hero_image_asset_id' => ['nullable', 'string', 'max:80'],
            'primary_color' => ['nullable', 'regex:/^#(?:[0-9a-fA-F]{6})$/'],
        ];
    }
}
