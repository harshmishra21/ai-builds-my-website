<?php

namespace App\Http\Requests\Wizard;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmFactsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'language' => ['nullable', 'in:en,hi'],
            'facts' => ['nullable', 'array'],
            'facts.*.action' => ['nullable', 'in:confirm,reject'],
            'facts.*.value' => ['nullable'],
            'conflicts' => ['nullable', 'array'],
            'conflicts.*.mode' => ['nullable', 'in:selected,use_both,custom'],
            'conflicts.*.fact_id' => ['nullable', 'integer'],
            'conflicts.*.custom_value' => ['nullable', 'string', 'max:2000'],
            'missing' => ['nullable', 'array'],
            'missing.*' => ['nullable', 'string', 'max:5000'],
            'skip_missing' => ['nullable', 'array'],
        ];
    }
}
