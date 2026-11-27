<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListeningUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'draft_replies' => ['required', 'boolean'],
            'search_limit' => ['required', 'integer', Rule::in(config('listening.search_limits'))],
            'search_days' => ['nullable', 'integer', Rule::in(config('listening.search_days'))],
        ];
    }
}
