<?php

namespace Tests\Feature\Analysis;

use App\Analysis\Support\KeywordMatcher;
use App\Enums\Severity;
use App\Models\AnalysisRule;
use App\Models\Client;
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

    public function test_seeders_are_idempotent_and_keep_admin_changes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $counts = [Dialog::query()->count(), Client::query()->count(), DialogEvent::query()->count()];
        AnalysisRule::query()->where('code', 'slow_response')->update(['severity' => 'high']);

        $this->artisan('demo:seed-if-empty')->assertSuccessful();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, [Dialog::query()->count(), Client::query()->count(), DialogEvent::query()->count()]);
        $this->assertSame(Severity::High, AnalysisRule::query()->where('code', 'slow_response')->sole()->severity);
    }

    public function test_greeting_rule_recognizes_common_greetings(): void
    {
        $rules = require database_path('seeders/data/rules.php');
        $keywords = collect($rules)->firstWhere('code', 'no_greeting')['params']['keywords'];
        $matcher = new KeywordMatcher($keywords);

        foreach (['Здравствуйте!', 'Добрый день', 'Доброго дня', 'Доброе утро', 'Доброй ночи', 'Привет', 'Здрасьте', 'Приветствую'] as $greeting) {
            $this->assertNotSame([], $matcher->matches($greeting), $greeting);
        }
        $this->assertSame([], $matcher->matches('Счёт отправил'));
    }
}
