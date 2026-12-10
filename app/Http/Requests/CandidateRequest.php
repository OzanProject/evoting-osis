<?php

namespace App\Http\Requests;

use App\Models\Candidate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $viceName = trim((string) $this->input('vice_name', ''));

        $this->merge([
            'chairman_name' => trim((string) $this->input('chairman_name', '')),
            'vice_name' => $viceName !== '' ? $viceName : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Candidate|null $candidate */
        $candidate = $this->route('candidate');
        $electionId = $this->input('election_id', $candidate?->election_id);

        return [
            'election_id' => ['required', 'exists:elections,id'],
            'number' => [
                'required',
                'integer',
                'min:1',
                'max:99',
                Rule::unique('candidates', 'number')
                    ->where('election_id', $electionId)
                    ->ignore($candidate?->id),
            ],
            'chairman_name' => ['required', 'string', 'max:255'],
            'vice_name' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'vision' => ['required', 'string', 'max:3000'],
            'mission' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number.unique' => 'Nomor urut kandidat sudah digunakan pada periode pemilihan ini.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB (2048 KB).',
        ];
    }
}
