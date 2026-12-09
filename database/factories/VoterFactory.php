<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\Voter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Voter>
 */
class VoterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'election_id' => Election::factory(),
            'classroom_id' => Classroom::factory(),
            'nisn' => fake()->unique()->numerify('00########'),
            'name' => fake()->name(),
            'gender' => fake()->randomElement([Gender::Male, Gender::Female]),
            'token' => null,
            'has_voted' => false,
            'voted_at' => null,
        ];
    }

    public function male(): static
    {
        return $this->state(fn (array $attributes): array => [
            'gender' => Gender::Male,
        ]);
    }

    public function female(): static
    {
        return $this->state(fn (array $attributes): array => [
            'gender' => Gender::Female,
        ]);
    }

    public function withToken(string $token = 'ABC234'): static
    {
        return $this->state(fn (array $attributes): array => [
            'token' => strtoupper($token),
        ]);
    }

    public function voted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'has_voted' => true,
            'voted_at' => now(),
            'token' => null,
        ]);
    }
}
