<?php

namespace Database\Factories;

use App\Models\LabType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabType>
 */
class LabTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
        ];
    }
}
