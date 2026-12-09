<?php

namespace App\Http\Requests\Wizard;

use Illuminate\Foundation\Http\FormRequest;

class StoreBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) config('ai.uploads.max_kb', 10240);

        return [
            'name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'language' => ['nullable', 'in:en,hi'],
            'links' => ['nullable', 'array', 'max:12'],
            'links.*' => ['nullable', 'string', 'max:2048'],
            'files' => ['nullable', 'array', 'max:15'],
            'files.*' => [
                'file',
                "max:{$maxKb}",
                'mimes:pdf,csv,xlsx,xls,txt,jpg,jpeg,png,webp',
            ],
            'manual_notes' => ['nullable', 'string', 'max:15000'],
        ];
    }

    public function messages(): array
    {
        return [
            'files.*.mimes' => 'Unsupported file type. Upload PDF, CSV, XLSX, TXT, JPG, PNG, or WEBP files.',
            'files.*.max' => 'Each uploaded file must be smaller than '.round(((int) config('ai.uploads.max_kb', 10240)) / 1024).' MB.',
        ];
    }
}
