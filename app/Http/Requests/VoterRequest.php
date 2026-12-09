<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Models\Voter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nisn' => trim((string) $this->input('nisn', '')),
            'name' => trim((string) $this->input('name', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Voter|null $voter */
        $voter = $this->route('voter');
        $electionId = $this->input('election_id', $voter?->election_id);

        return [
            'election_id' => ['required', 'exists:elections,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'nisn' => [
                'required',
                'string',
                'max:20',
                Rule::unique('voters', 'nisn')
                    ->where('election_id', $electionId)
                    ->ignore($voter?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nisn.unique' => 'NISN tersebut sudah terdaftar pada periode pemilihan ini.',
        ];
    }
}
