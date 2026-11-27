<?php

namespace App\Http\Requests;

use App\Models\Mention;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSuggestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $mention = $this->route('mention');

        return $mention instanceof Mention
            && $mention->user_id === $this->user()?->id
            && $mention->suggestion === null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:280'],
        ];
    }
}
