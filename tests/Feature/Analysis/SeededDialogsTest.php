<?php

namespace Tests\Feature\Analysis;

use App\Models\Dialog;
use App\Models\DialogEvent;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDialogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Демо-диалоги одновременно служат спецификацией правил: у каждого сценария в data/dialogs.php
 * записано, какие события на нём должны появиться. Тест сверяет это с результатом анализа.
 */
class SeededDialogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_demo_dialog_produces_exactly_the_expected_events(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expected = collect(DemoDialogSeeder::dialogs())
            ->mapWithKeys(fn (array $d) => [$d['title'] => collect($d['expect'] ?? [])->sortKeys()->all()]);

        $actual = Dialog::query()->with('events.rule')->get()
            ->mapWithKeys(fn (Dialog $d) => [
                $d->title => $d->events->countBy(fn (DialogEvent $e) => $e->rule->code)->sortKeys()->all(),
            ]);

        $this->assertEquals($expected->sortKeys()->all(), $actual->sortKeys()->all());
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [Dialog::query()->count(), DialogEvent::query()->count()];

        $this->artisan('demo:seed-if-empty')->assertSuccessful();

        $this->assertSame($counts, [Dialog::query()->count(), DialogEvent::query()->count()]);
    }
}
