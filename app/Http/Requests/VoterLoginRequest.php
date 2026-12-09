<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoterLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nisn' => trim((string) $this->input('nisn', '')),
            'token' => strtoupper(trim((string) $this->input('token', ''))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nisn' => ['required', 'string', 'max:20'],
            'token' => ['required', 'string', 'size:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nisn.required' => 'NISN wajib diisi.',
            'token.required' => 'Token 6 karakter wajib diisi.',
            'token.size' => 'Token harus terdiri dari tepat 6 karakter.',
        ];
    }
}
