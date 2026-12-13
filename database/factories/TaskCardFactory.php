<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Models\TaskCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskCard>
 */
class TaskCardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment' => fake()->unique()->realText(120),
            'scenario' => fake()->unique()->sentence(),
            'steps' => fake()->unique()->paragraph(),
            'difficulty' => fake()->randomElement(Difficulty::cases()),
        ];
    }

    public function easy(): static
    {
        return $this->state(fn (): array => ['difficulty' => Difficulty::easy]);
    }

    public function medium(): static
    {
        return $this->state(fn (): array => ['difficulty' => Difficulty::medium]);
    }

    public function hard(): static
    {
        return $this->state(fn (): array => ['difficulty' => Difficulty::hard]);
    }
}
