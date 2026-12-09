<?php

namespace Database\Seeders;

use App\Models\AnalysisRule;
use Illuminate\Database\Seeder;

class AnalysisRuleSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array<string, mixed>> $rules */
        $rules = require __DIR__.'/data/rules.php';

        // firstOrCreate: повторный db:seed добавляет недостающие правила, но не откатывает правки администратора.
        foreach ($rules as $rule) {
            AnalysisRule::query()->firstOrCreate(['code' => $rule['code']], [
                'name' => $rule['name'],
                'description' => $rule['description'],
                'detector' => $rule['detector'],
                'severity' => $rule['severity'],
                'outcome_filter' => $rule['outcome_filter'] ?? null,
                'params' => $rule['params'],
                'is_enabled' => $rule['is_enabled'] ?? true,
            ]);
        }
    }
}
