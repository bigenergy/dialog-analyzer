<?php

namespace Tests\Feature\Analysis;

use App\Analysis\Contracts\Detector;
use App\Analysis\DetectorRegistry;
use App\Analysis\DialogAnalyzer;
use App\Analysis\Transcript;
use App\Enums\DialogOutcome;
use App\Models\AnalysisRule;
use App\Models\Dialog;
use App\Models\DialogEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class DialogAnalyzerTest extends TestCase
{
    use RefreshDatabase;

    private function dialog(DialogOutcome $outcome = DialogOutcome::NotPurchased): Dialog
    {
        return Dialog::factory()->outcome($outcome)->withScript([
            ['c', 0, 'Здравствуйте, дорого у вас'],
            ['m', 90, 'Добрый день! Есть тариф дешевле'],
            ['c', 95, 'Подумаю'],
        ])->create();
    }

    private function analyzer(): DialogAnalyzer
    {
        return app(DialogAnalyzer::class);
    }

    public function test_events_are_stored_with_rule_severity_and_source_messages(): void
    {
        $rule = AnalysisRule::factory()->create(['params' => ['sender' => 'client', 'keywords' => ['дорог']]]);
        $dialog = $this->dialog();

        $report = $this->analyzer()->analyze($dialog);

        $this->assertSame(1, $report->eventsCount);
        $event = DialogEvent::query()->with('messages')->sole();
        $this->assertTrue($event->rule->is($rule));
        $this->assertSame($rule->severity, $event->severity);
        $this->assertSame([1], $event->messages->pluck('position')->all());
        $this->assertSame(['дорого'], $event->context['matches']);
        $this->assertNotNull($dialog->fresh()->analyzed_at);
    }

    public function test_reanalysis_replaces_previous_events(): void
    {
        $rule = AnalysisRule::factory()->create();
        $dialog = $this->dialog();

        $this->analyzer()->analyze($dialog);
        $this->analyzer()->analyze($dialog);
        $this->assertSame(1, DialogEvent::query()->count());

        $rule->update(['params' => ['sender' => 'client', 'keywords' => ['конкурент']]]);
        $this->analyzer()->analyze($dialog);
        $this->assertSame(0, DialogEvent::query()->count());
    }

    public function test_disabled_rules_and_outcome_filter_are_respected(): void
    {
        AnalysisRule::factory()->disabled()->create();
        AnalysisRule::factory()->create(['outcome_filter' => DialogOutcome::Purchased]);
        $notPurchased = AnalysisRule::factory()->create(['outcome_filter' => DialogOutcome::NotPurchased]);

        $this->analyzer()->analyze($this->dialog(DialogOutcome::NotPurchased));

        $this->assertSame([$notPurchased->id], DialogEvent::query()->pluck('analysis_rule_id')->all());
    }

    public function test_failing_rule_is_reported_and_does_not_block_other_rules(): void
    {
        app(DetectorRegistry::class)->register(new class implements Detector
        {
            public function key(): string
            {
                return 'broken';
            }

            public function name(): string
            {
                return 'Сломанный';
            }

            public function description(): string
            {
                return '';
            }

            public function parameters(): array
            {
                return [];
            }

            public function detect(Transcript $transcript, array $params): iterable
            {
                throw new RuntimeException('boom');
            }
        });

        AnalysisRule::factory()->create(['code' => 'broken_rule', 'detector' => 'broken', 'params' => []]);
        AnalysisRule::factory()->create(['code' => 'unknown_detector', 'detector' => 'removed_from_code', 'params' => []]);
        AnalysisRule::factory()->create(['code' => 'bad_params', 'detector' => 'response_time', 'params' => ['threshold_minutes' => -5]]);
        AnalysisRule::factory()->create(['code' => 'good_rule']);
        Log::spy();

        $report = $this->analyzer()->analyze($this->dialog());

        $this->assertSame(['broken_rule', 'unknown_detector', 'bad_params'], array_keys($report->failedRules));
        $this->assertSame(1, $report->eventsCount);
        Log::shouldHaveReceived('error')->times(3);
    }

    public function test_dialog_without_findings_gets_analyzed_at_and_no_events(): void
    {
        AnalysisRule::factory()->create(['params' => ['sender' => 'client', 'keywords' => ['конкурент']]]);
        $dialog = $this->dialog();

        $report = $this->analyzer()->analyze($dialog);

        $this->assertSame(0, $report->eventsCount);
        $this->assertFalse($report->hasFailures());
        $this->assertNotNull($dialog->fresh()->analyzed_at);
    }

    public function test_counters_and_event_details_are_written_with_batch_insert(): void
    {
        AnalysisRule::factory()->create(['severity' => 'low', 'params' => ['sender' => 'client', 'keywords' => ['дорог', 'подума']]]);
        AnalysisRule::factory()->create(['code' => 'slow', 'detector' => 'response_time', 'severity' => 'medium', 'params' => ['threshold_minutes' => 30]]);
        $dialog = $this->dialog();

        $report = $this->analyzer()->analyze($dialog);

        $dialog->refresh();
        $this->assertSame(3, $report->eventsCount);
        $this->assertSame([2, 1, 0], [$dialog->low_events_count, $dialog->medium_events_count, $dialog->high_events_count]);

        $slow = DialogEvent::query()->whereRelation('rule', 'code', 'slow')->sole();
        $this->assertSame(['minutes' => 90, 'threshold_minutes' => 30], $slow->context);
        $this->assertSame([1, 2], $slow->messages()->orderBy('position')->pluck('position')->all());
    }

    public function test_single_rule_reanalysis_keeps_other_rules_events(): void
    {
        $price = AnalysisRule::factory()->create(['severity' => 'low', 'params' => ['sender' => 'client', 'keywords' => ['дорог']]]);
        $slow = AnalysisRule::factory()->create(['code' => 'slow', 'detector' => 'response_time', 'severity' => 'medium', 'params' => ['threshold_minutes' => 30]]);
        $dialog = $this->dialog();
        $this->analyzer()->analyze($dialog);
        $slowEventId = $dialog->events()->where('analysis_rule_id', $slow->id)->value('id');

        $price->update(['severity' => 'high']);
        $this->analyzer()->analyze($dialog, [$price->id]);

        $dialog->refresh();
        $this->assertSame($slowEventId, $dialog->events()->where('analysis_rule_id', $slow->id)->value('id'));
        $this->assertSame('high', $dialog->events()->where('analysis_rule_id', $price->id)->sole()->severity->value);
        $this->assertSame([0, 1, 1], [$dialog->low_events_count, $dialog->medium_events_count, $dialog->high_events_count]);
    }

    public function test_rules_are_read_at_analysis_time(): void
    {
        $rule = AnalysisRule::factory()->create(['params' => ['sender' => 'client', 'keywords' => ['дорог']]]);
        $dialog = $this->dialog();

        // Задача ждала в очереди, а правило за это время выключили: анализ применяет текущее состояние.
        $rule->update(['is_enabled' => false]);
        $this->analyzer()->analyze($dialog, [$rule->id]);

        $this->assertSame(0, $dialog->events()->count());
    }
}
