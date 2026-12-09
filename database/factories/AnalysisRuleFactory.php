<?php

namespace Database\Factories;

use App\Enums\Severity;
use App\Models\AnalysisRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnalysisRule>
 */
class AnalysisRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'rule_'.fake()->unique()->numberBetween(1, 1_000_000),
            'name' => 'Правило '.fake()->word(),
            'description' => null,
            'detector' => 'keywords',
            'severity' => Severity::Low,
            'outcome_filter' => null,
            'params' => ['sender' => 'client', 'keywords' => ['дорог']],
            'is_enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn () => ['is_enabled' => false]);
    }
}
