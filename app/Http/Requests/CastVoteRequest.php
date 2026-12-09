<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CastVoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->session()->has('voter_id') && $this->session()->has('voter_election_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $electionId = (int) $this->session()->get('voter_election_id');

        return [
            'candidate_id' => [
                'required',
                'integer',
                Rule::exists('candidates', 'id')->where('election_id', $electionId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'candidate_id.required' => 'Silakan pilih salah satu pasangan calon.',
            'candidate_id.exists' => 'Kandidat yang dipilih tidak valid untuk periode pemilihan aktif.',
        ];
    }
}
