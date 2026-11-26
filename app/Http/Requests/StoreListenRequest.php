<?php

namespace App\Http\Requests;

use App\Enums\LifeEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $lifeEvent = $this->input('life_event');
        $keywords = $this->keywords();

        if ($keywords === [] && is_string($lifeEvent) && $lifeEvent !== '') {
            $pack = config('listening.packs.'.$lifeEvent, []);
            $keywords = is_array($pack) ? array_values(array_filter($pack, 'is_string')) : [];
        }

        $this->merge([
            'life_event' => $lifeEvent === '' ? null : $lifeEvent,
            'keywords' => $keywords,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'life_event' => ['nullable', Rule::enum(LifeEvent::class)],
            'keywords' => ['required', 'array', 'min:1', 'max:5'],
            'keywords.*' => ['required', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'keywords.*' => 'keyword',
        ];
    }

    /**
     * @return list<string>
     */
    private function keywords(): array
    {
        $raw = $this->input('keywords', '');

        if (is_array($raw)) {
            $parts = $raw;
        } else {
            $parts = preg_split('/[,\n]+/', (string) $raw) ?: [];
        }

        return array_values(collect($parts)
            ->map(fn (mixed $keyword): string => trim((string) $keyword))
            ->filter(fn (string $keyword): bool => $keyword !== '')
            ->all());
    }
}
