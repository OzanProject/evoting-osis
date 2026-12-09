<?php

namespace Database\Factories;

use App\Enums\ElectionStatus;
use App\Models\Election;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Election>
 */
class ElectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Pemilihan Ketua & Wakil Ketua OSIS Periode '.now()->year.'/'.(now()->year + 1),
            'start_at' => now()->startOfDay()->addHours(7),
            'end_at' => now()->startOfDay()->addHours(15),
            'status' => ElectionStatus::Draft,
            'committee_chair_name' => fake()->name(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ElectionStatus::Active,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ElectionStatus::Closed,
        ]);
    }
}
