<?php

namespace Database\Factories;

use App\Models\Profession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profession>
 */
class ProfessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->jobTitle(),
            'requires_theory' => true,
            'requires_practical' => true,
        ];
    }

    /**
     * Attach the profession to the given branch.
     */
    public function branch(int $branchId): static
    {
        return $this->afterCreating(function (Profession $profession) use ($branchId): void {
            $profession->branches()->syncWithoutDetaching([$branchId]);
        });
    }
}
