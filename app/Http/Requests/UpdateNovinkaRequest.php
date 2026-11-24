<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNovinkaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Allow either "Přílohy" or lowercase "prilohy" in the JSON payload.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->exists('Přílohy') && $this->exists('prilohy')) {
            $this->merge(['Přílohy' => $this->input('prilohy')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'Title' => ['required', 'string', 'max:255'],
            'Subtitle' => ['required', 'string', 'max:255'],
            'Content' => ['required', 'string'],
            'Přílohy' => ['nullable', 'array'],
            'Přílohy.*' => ['required', 'string'],
        ];
    }

    /**
     * Check whether the client explicitly included Přílohy/prilohy (even as null).
     */
    public function hasPrilohyField(): bool
    {
        return $this->exists('Přílohy') || $this->exists('prilohy');
    }
}
