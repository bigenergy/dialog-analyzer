<?php

namespace Tests\Feature\Rules;

use App\Analysis\DialogAnalyzer;
use App\Jobs\AnalyzeDialogRange;
use App\Jobs\ReanalyzeDialogs;
use App\Models\AnalysisRule;
use App\Models\Dialog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RuleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'code' => 'deadline_mention',
            'name' => 'Клиент спрашивает про сроки',
            'description' => 'Сроки важны клиенту — стоит назвать конкретную дату.',
            'detector' => 'keywords',
            'severity' => 'medium',
            'outcome_filter' => null,
            'is_enabled' => true,
            'params' => ['sender' => 'client', 'keywords' => "срок\n  когда будет  \n\n"],
        ], $overrides);
    }

    public function test_analyst_sees_rules_but_cannot_change_them(): void
    {
        $analyst = User::factory()->create();
        $rule = AnalysisRule::factory()->create();

        $this->actingAs($analyst)->get('/rules')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('rules/Index')
                ->has('rules', 1)
                ->has('detectors', 5)
                ->where('can.manage', false)
            );

        $this->actingAs($analyst)->get('/rules/create')->assertForbidden();
        $this->actingAs($analyst)->post('/rules', $this->validPayload())->assertForbidden();
        $this->actingAs($analyst)->get("/rules/{$rule->id}/edit")->assertForbidden();
        $this->actingAs($analyst)->put("/rules/{$rule->id}", $this->validPayload())->assertForbidden();
        $this->actingAs($analyst)->patch("/rules/{$rule->id}/toggle")->assertForbidden();
        $this->assertTrue($rule->fresh()->is_enabled);
    }

    public function test_admin_creates_rule_without_code_changes_and_dialogs_are_reanalyzed(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/rules', $this->validPayload(['params' => [
                'sender' => 'client',
                'keywords' => "срок\n  когда будет  \n\n",
                'not_a_param' => 'отбрасывается',
            ]]))
            ->assertRedirect('/rules')
            ->assertSessionHas('success');

        $rule = AnalysisRule::query()->where('code', 'deadline_mention')->sole();
        $this->assertSame(['sender' => 'client', 'keywords' => ['срок', 'когда будет']], $rule->params);
        // Пересчитывается только новое правило, замечания остальных не трогаются.
        Queue::assertPushed(ReanalyzeDialogs::class, fn (ReanalyzeDialogs $job) => $job->ruleId === $rule->id);
    }

    public function test_params_are_validated_by_selected_detector_schema(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/rules', $this->validPayload(['params' => ['sender' => 'robot', 'keywords' => "дорог\nдорог\nа"]]))
            ->assertSessionHasErrors(['params.sender', 'params.keywords.1', 'params.keywords.2']);

        $this->actingAs($admin)
            ->post('/rules', $this->validPayload(['detector' => 'response_time', 'params' => ['threshold_minutes' => 0]]))
            ->assertSessionHasErrors('params.threshold_minutes');

        $this->actingAs($admin)
            ->post('/rules', $this->validPayload(['detector' => 'does_not_exist']))
            ->assertSessionHasErrors('detector');

        $this->assertSame(0, AnalysisRule::query()->count());
    }

    public function test_code_must_be_unique_and_well_formed(): void
    {
        $admin = User::factory()->admin()->create();
        AnalysisRule::factory()->create(['code' => 'deadline_mention']);

        $this->actingAs($admin)->post('/rules', $this->validPayload())->assertSessionHasErrors('code');
        $this->actingAs($admin)->post('/rules', $this->validPayload(['code' => 'Bad Code']))->assertSessionHasErrors('code');
    }

    public function test_update_keeps_code_and_switches_detector_params(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();
        $rule = AnalysisRule::factory()->create(['code' => 'original_code']);

        $this->actingAs($admin)
            ->put("/rules/{$rule->id}", $this->validPayload([
                'code' => 'hacked_code',
                'detector' => 'response_time',
                'severity' => 'high',
                'params' => ['threshold_minutes' => '45', 'keywords' => 'останется от старого детектора'],
            ]))
            ->assertRedirect('/rules')
            ->assertSessionHasNoErrors();

        $rule->refresh();
        $this->assertSame('original_code', $rule->code);
        $this->assertSame('response_time', $rule->detector);
        $this->assertSame(['threshold_minutes' => 45], $rule->params);
        Queue::assertPushed(ReanalyzeDialogs::class, fn (ReanalyzeDialogs $job) => $job->ruleId === $rule->id);
    }

    public function test_saving_without_changes_does_not_trigger_reanalysis(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();
        $rule = AnalysisRule::factory()->create([
            'name' => 'Цена',
            'description' => null,
            'severity' => 'low',
            'params' => ['sender' => 'client', 'keywords' => ['дорог']],
        ]);

        $this->actingAs($admin)->put("/rules/{$rule->id}", [
            'name' => 'Цена',
            'description' => null,
            'detector' => 'keywords',
            'severity' => 'low',
            'outcome_filter' => null,
            'is_enabled' => true,
            'params' => ['sender' => 'client', 'keywords' => ['дорог']],
        ])->assertSessionHasNoErrors();

        Queue::assertNotPushed(ReanalyzeDialogs::class);

        // Название и описание на замечания не влияют.
        $this->actingAs($admin)->put("/rules/{$rule->id}", [
            'name' => 'Возражение по цене',
            'description' => 'Новое описание',
            'detector' => 'keywords',
            'severity' => 'low',
            'outcome_filter' => null,
            'is_enabled' => true,
            'params' => ['sender' => 'client', 'keywords' => ['дорог']],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Возражение по цене', $rule->fresh()->name);
        Queue::assertNotPushed(ReanalyzeDialogs::class);
    }

    public function test_toggle_sets_requested_state(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();
        $rule = AnalysisRule::factory()->create();

        $this->actingAs($admin)->from('/rules')
            ->patch("/rules/{$rule->id}/toggle", ['is_enabled' => false])
            ->assertStatus(303)
            ->assertSessionHas('success');
        $this->assertFalse($rule->fresh()->is_enabled);

        // Повтор того же запроса (двойной клик, устаревшая вкладка) ничего не меняет и не запускает переанализ.
        $this->actingAs($admin)->patch("/rules/{$rule->id}/toggle", ['is_enabled' => false])->assertSessionMissing('success');
        $this->assertFalse($rule->fresh()->is_enabled);

        $this->actingAs($admin)->patch("/rules/{$rule->id}/toggle", ['is_enabled' => true]);
        $this->assertTrue($rule->fresh()->is_enabled);
        Queue::assertPushed(ReanalyzeDialogs::class, 2);

        $this->actingAs($admin)->patch("/rules/{$rule->id}/toggle")->assertSessionHasErrors('is_enabled');
    }

    public function test_index_is_sorted_by_name_and_counts_dialogs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@example.com')->sole();

        $this->actingAs($admin)->get('/rules')->assertInertia(function (Assert $page) {
            $rules = collect($page->toArray()['props']['rules']);
            $names = $rules->pluck('name')->all();
            $sorted = $names;
            sort($sorted, SORT_STRING);
            $this->assertSame($sorted, $names);

            $competitor = $rules->firstWhere('code', 'competitor_mention');
            $this->assertSame(4, $competitor['events_count']);
            $this->assertSame(3, $competitor['dialogs_count']);
        });
    }

    public function test_reanalysis_is_split_into_id_ranges(): void
    {
        Queue::fake();

        foreach ([10, 250, 610] as $id) {
            Dialog::factory()->create(['id' => $id]);
        }

        (new ReanalyzeDialogs(ruleId: 7))->handle();

        // 10…610 по 200 ID: четыре задачи, а не задача на каждый диалог.
        Queue::assertPushed(AnalyzeDialogRange::class, 4);
        Queue::assertPushed(AnalyzeDialogRange::class, fn (AnalyzeDialogRange $job) => $job->fromId === 10 && $job->toId === 209 && $job->ruleId === 7);
        Queue::assertPushed(AnalyzeDialogRange::class, fn (AnalyzeDialogRange $job) => $job->fromId === 610 && $job->toId === 809);
    }

    public function test_disabling_rule_removes_only_its_events_and_updates_counters(): void
    {
        $admin = User::factory()->admin()->create();
        $price = AnalysisRule::factory()->create(['severity' => 'low']);
        $rude = AnalysisRule::factory()->create([
            'code' => 'rude',
            'severity' => 'high',
            'params' => ['sender' => 'manager', 'keywords' => ['не моя проблема']],
        ]);
        $dialog = Dialog::factory()->withScript([['c', 0, 'Дорого'], ['m', 5, 'Это не моя проблема']])->create();
        $this->analyzer()->analyze($dialog);
        $rudeEventId = $dialog->events()->where('analysis_rule_id', $rude->id)->value('id');

        // Очередь в тестах синхронная: переанализ выполняется прямо в запросе.
        $this->actingAs($admin)->patch("/rules/{$price->id}/toggle", ['is_enabled' => false]);

        $dialog->refresh();
        $this->assertSame([$rudeEventId], $dialog->events()->pluck('id')->all());
        $this->assertSame([0, 0, 1], [$dialog->low_events_count, $dialog->medium_events_count, $dialog->high_events_count]);

        $this->actingAs($admin)->patch("/rules/{$price->id}/toggle", ['is_enabled' => true]);

        $this->assertSame(1, $dialog->fresh()->low_events_count);
        $this->assertSame($rudeEventId, $dialog->events()->where('analysis_rule_id', $rude->id)->value('id'));
    }

    private function analyzer(): DialogAnalyzer
    {
        return app(DialogAnalyzer::class);
    }
}
