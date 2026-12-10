<?php

namespace Database\Factories;

use App\Models\Candidate;
use App\Models\Election;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Candidate>
 */
class CandidateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'election_id' => Election::factory(),
            'number' => fake()->numberBetween(1, 5),
            'chairman_name' => fake()->name(),
            'vice_name' => fake()->name(),
            'photo_path' => null,
            'vision' => fake()->sentence(12),
            'mission' => "1. Meningkatkan prestasi akademik dan non-akademik siswa.\n2. Menumbuhkan budaya disiplin, ramah, dan peduli lingkungan.\n3. Mengoptimalkan kegiatan ekstrakurikuler sekolah.",
        ];
    }

    public function singleCandidate(): static
    {
        return $this->state(fn (array $attributes): array => [
            'vice_name' => null,
        ]);
    }
}
