<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Всё или ничего: если сидер упадёт посередине, база останется пустой
        // и demo:seed-if-empty при следующем старте контейнера попробует снова.
        DB::transaction(fn () => $this->call([
            UserSeeder::class,
            AnalysisRuleSeeder::class,
            DemoDialogSeeder::class,
        ]));

        // Демо-данные анализируются сразу, не дожидаясь воркера очереди.
        $this->command?->call('dialogs:analyze');
    }
}
