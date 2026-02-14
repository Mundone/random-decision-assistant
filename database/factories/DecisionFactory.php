<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Decision>
 */
class DecisionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $options = [
            [
                'id' => 'opt_a',
                'label' => fake()->words(3, true),
                'rationale' => fake()->sentence(8),
                'next_step' => fake()->sentence(6),
            ],
            [
                'id' => 'opt_b',
                'label' => fake()->words(3, true),
                'rationale' => fake()->sentence(8),
                'next_step' => fake()->sentence(6),
            ],
            [
                'id' => 'opt_c',
                'label' => fake()->words(3, true),
                'rationale' => fake()->sentence(8),
                'next_step' => fake()->sentence(6),
            ],
        ];

        return [
            'session_id' => Str::uuid()->toString(),
            'prompt_text' => fake()->sentence(12),
            'mode' => 'practical',
            'option_count' => 3,
            'options_json' => $options,
            'chosen_option_id' => null,
            'rng_seed' => null,
            'reroll_count' => 0,
            'status' => 'GENERATED',
            'feedback' => null,
        ];
    }
}
