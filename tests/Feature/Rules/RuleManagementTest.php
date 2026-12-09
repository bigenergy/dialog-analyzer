<?php

namespace Tests\Feature\Rules;

use App\Jobs\AnalyzeDialog;
use App\Jobs\ReanalyzeAllDialogs;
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
        Queue::assertPushed(ReanalyzeAllDialogs::class);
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
        Queue::assertPushed(ReanalyzeAllDialogs::class);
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

        Queue::assertNotPushed(ReanalyzeAllDialogs::class);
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
        Queue::assertPushed(ReanalyzeAllDialogs::class, 2);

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

    public function test_reanalyze_job_dispatches_job_per_dialog(): void
    {
        Queue::fake();
        Dialog::factory()->count(3)->create();

        (new ReanalyzeAllDialogs)->handle();

        Queue::assertPushed(AnalyzeDialog::class, 3);
    }
}
