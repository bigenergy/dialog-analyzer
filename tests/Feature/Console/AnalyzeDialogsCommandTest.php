<?php

namespace Tests\Feature\Console;

use App\Jobs\AnalyzeDialogRange;
use App\Jobs\ReanalyzeDialogs;
use App\Models\AnalysisRule;
use App\Models\Dialog;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AnalyzeDialogsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_analyzes_selected_dialogs(): void
    {
        AnalysisRule::factory()->create();
        $dialog = Dialog::factory()->withScript([['c', 0, 'Дорого']])->create();
        $other = Dialog::factory()->withScript([['c', 0, 'Дорого']])->create();

        $this->artisan('dialogs:analyze', ['ids' => [$dialog->id]])
            ->expectsOutputToContain('найдено замечаний: 1')
            ->assertExitCode(Command::SUCCESS);

        $this->assertNotNull($dialog->fresh()->analyzed_at);
        $this->assertNull($other->fresh()->analyzed_at);
    }

    public function test_rejects_non_numeric_ids_without_touching_the_database(): void
    {
        $this->artisan('dialogs:analyze', ['ids' => ['abc']])
            ->expectsOutputToContain('целым числом: abc')
            ->assertExitCode(Command::INVALID);
    }

    public function test_reports_missing_dialogs_as_failure(): void
    {
        $dialog = Dialog::factory()->withScript([['c', 0, 'Привет']])->create();

        $this->artisan('dialogs:analyze', ['ids' => [$dialog->id, 999999]])
            ->expectsOutputToContain('Диалоги не найдены: 999999')
            ->assertExitCode(Command::FAILURE);

        $this->assertNotNull($dialog->fresh()->analyzed_at);
    }

    public function test_queue_option_dispatches_range_jobs(): void
    {
        Queue::fake();
        [$first, $second] = Dialog::factory()->count(2)->create();

        $this->artisan('dialogs:analyze', ['--queue' => true])->assertExitCode(Command::SUCCESS);
        Queue::assertPushed(ReanalyzeDialogs::class, fn (ReanalyzeDialogs $job) => $job->ruleId === null);

        $this->artisan('dialogs:analyze', ['ids' => [$first->id, $second->id], '--queue' => true])->assertExitCode(Command::SUCCESS);
        Queue::assertPushed(AnalyzeDialogRange::class, 2);
        Queue::assertPushed(AnalyzeDialogRange::class, fn (AnalyzeDialogRange $job) => $job->fromId === $first->id && $job->toId === $first->id);
    }
}
