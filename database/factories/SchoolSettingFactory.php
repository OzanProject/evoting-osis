<?php

namespace Database\Factories;

use App\Enums\SchoolLevel;
use App\Models\SchoolSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolSetting>
 */
class SchoolSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'SMP Negeri 1 Nusantara',
            'level' => SchoolLevel::Smp->value,
            'logo_path' => null,
            'address' => fake()->address(),
            'principal_name' => 'Drs. H. Ahmad Fauzi, M.Pd.',
            'principal_nip' => '197004121995121001',
            'advisor_name' => 'Siti Rahmawati, S.Pd.',
            'advisor_nip' => '198608152010012014',
            'committee_chair_name' => 'Raka Pratama',
        ];
    }
}
