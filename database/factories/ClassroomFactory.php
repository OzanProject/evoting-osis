<?php

namespace Database\Factories;

use App\Models\Classroom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grade = fake()->randomElement([7, 8, 9]);
        $suffix = fake()->unique()->bothify('?##');

        return [
            'name' => $grade.$suffix,
            'grade_level' => $grade,
        ];
    }
}
