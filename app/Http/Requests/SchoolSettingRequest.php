<?php

namespace App\Http\Requests;

use App\Enums\SchoolLevel;
use Illuminate\Foundation\Http\FormRequest;

class SchoolSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $preset = $this->input('level_preset');

        if ($preset !== null) {
            $resolvedLevel = $preset === SchoolLevel::CUSTOM_OPTION
                ? trim((string) $this->input('custom_level', ''))
                : trim((string) $preset);

            $this->merge([
                'level' => $resolvedLevel,
                'custom_level' => trim((string) $this->input('custom_level', '')),
            ]);

            return;
        }

        if ($this->has('level')) {
            $this->merge([
                'level' => trim((string) $this->input('level', '')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isCustom = $this->input('level_preset') === SchoolLevel::CUSTOM_OPTION;

        return [
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', 'string', 'max:50'],
            'level_preset' => ['nullable', 'string', 'max:50'],
            'custom_level' => [$isCustom ? 'required' : 'nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'address' => ['nullable', 'string', 'max:1000'],
            'principal_name' => ['required', 'string', 'max:255'],
            'principal_nip' => ['nullable', 'string', 'max:50'],
            'advisor_name' => ['required', 'string', 'max:255'],
            'advisor_nip' => ['nullable', 'string', 'max:50'],
            'committee_chair_name' => ['nullable', 'string', 'max:255'],
            'sync_committee_chair' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'level.required' => 'Jenjang pendidikan wajib dipilih atau diisi.',
            'custom_level.required' => 'Silakan isi nama jenjang pendidikan kustom Anda.',
            'custom_level.max' => 'Nama jenjang pendidikan kustom maksimal 50 karakter.',
        ];
    }
}
