<?php

namespace App\Http\Requests;

use App\Models\Zvire;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateZvireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'Name' => ['required', 'string', 'max:255'],
            'Content' => ['required', 'string'],
            'Price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'Image' => ['sometimes', 'required', 'string', 'max:500'],
            'Stav' => ['required', 'string', Rule::in(Zvire::ALLOWED_STATUSES)],
        ];
    }
}
