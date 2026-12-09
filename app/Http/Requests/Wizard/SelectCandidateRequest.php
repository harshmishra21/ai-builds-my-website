<?php

namespace App\Http\Requests\Wizard;

use Illuminate\Foundation\Http\FormRequest;

class SelectCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'candidate_id' => ['nullable', 'string'], // numeric ID or 'none'
            'city' => ['nullable', 'string', 'max:120'],
            'manual_details' => ['nullable', 'string', 'max:15000'],
        ];
    }
}
