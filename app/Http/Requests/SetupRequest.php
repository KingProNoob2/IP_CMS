<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! User::query()->exists();
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json([
            'error' => 'setup_completed',
            'message' => 'Initial setup has already been completed.',
        ], 403, [], JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username may only contain letters, numbers, dots, underscores, and hyphens.',
            'password.min' => 'Password must be at least 8 characters long.',
            'password.max' => 'Password may not exceed 128 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
        ];
    }
}
