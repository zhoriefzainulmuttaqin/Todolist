<?php

namespace Database\Factories;

use App\Models\Directive;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Directive>
 */
class DirectiveFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'fingerprint' => hash('sha256', fake()->uuid()),
            'title' => fake()->sentence(),
            'summary' => fake()->paragraph(),
            'questions' => [],
            'published_at' => now(),
        ];
    }
}
