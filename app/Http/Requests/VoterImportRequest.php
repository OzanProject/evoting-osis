<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoterImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'election_id' => ['required', 'exists:elections,id'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
            'auto_create_classrooms' => ['nullable', 'boolean'],
            'generate_tokens' => ['nullable', 'boolean'],
        ];
    }
}
