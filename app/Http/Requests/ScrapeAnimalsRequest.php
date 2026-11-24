<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScrapeAnimalsRequest extends FormRequest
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
            'pages' => ['sometimes', 'integer', 'min:1', 'max:25'],
            'download_images' => ['sometimes', 'boolean'],
        ];
    }
}
