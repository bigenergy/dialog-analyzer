<?php

namespace Tests\Feature\Dialogs;

use App\Enums\DialogOutcome;
use App\Models\AnalysisRule;
use App\Models\Dialog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DialogPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function analyst(): User
    {
        return User::query()->where('email', 'analyst@example.com')->sole();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dialogs')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/dialogs');
    }

    public function test_index_lists_dialogs_with_event_counts_and_stats(): void
    {
        $this->actingAs($this->analyst())
            ->get('/dialogs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dialogs/Index')
                ->has('dialogs.data', 12)
                ->where('stats.dialogs', 12)
                ->where('stats.purchased', 6)
                ->has('dialogs.data.0.events.high')
            );
    }

    public function test_index_filters_by_outcome_severity_rule_and_search(): void
    {
        $rule = AnalysisRule::query()->where('code', 'manager_rudeness')->sole();

        $this->actingAs($this->analyst())
            ->get('/dialogs?outcome=not_purchased&severity=high&rule_id='.$rule->id)
            ->assertInertia(fn (Assert $page) => $page
                ->has('dialogs.data', 1)
                ->where('dialogs.data.0.title', 'Конфликт: грубость менеджера')
                ->where('filters.rule_id', $rule->id)
            );

        $this->actingAs($this->analyst())
            ->get('/dialogs?search='.urlencode('КОНКУРЕНТ'))
            ->assertInertia(fn (Assert $page) => $page->has('dialogs.data', 1));

        // Символы LIKE в поиске экранируются и не работают как шаблон.
        $this->actingAs($this->analyst())
            ->get('/dialogs?search='.urlencode('%'))
            ->assertInertia(fn (Assert $page) => $page->has('dialogs.data', 0));
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->analyst())
            ->from('/dialogs')
            ->get('/dialogs?severity=critical')
            ->assertRedirect('/dialogs')
            ->assertSessionHasErrors('severity');
    }

    public function test_show_contains_messages_in_order_and_events_with_message_links(): void
    {
        $dialog = Dialog::query()->where('title', 'Конфликт: грубость менеджера')->sole();

        $this->actingAs($this->analyst())
            ->get("/dialogs/{$dialog->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dialogs/Show')
                ->has('messages', 7)
                ->where('messages.0.position', 1)
                ->where('messages.6.position', 7)
                ->has('events', 6)
                ->where('events.0.severity.value', 'high')
                ->has('events.0.message_ids')
                ->has('events.0.rule.code')
            );
    }

    public function test_missing_dialog_returns_404(): void
    {
        $this->actingAs($this->analyst())->get('/dialogs/999999')->assertNotFound();
    }

    public function test_manual_reanalysis_refreshes_events(): void
    {
        $dialog = Dialog::factory()->outcome(DialogOutcome::NotPurchased)->withScript([['c', 0, 'Дорого']])->create();
        $this->assertSame(0, $dialog->events()->count());

        $this->actingAs($this->analyst())
            ->from("/dialogs/{$dialog->id}")
            ->post("/dialogs/{$dialog->id}/analyze")
            ->assertRedirect("/dialogs/{$dialog->id}")
            ->assertSessionHas('success');

        $this->assertSame(['price_objection', 'unanswered_client'], $dialog->events()->with('rule')->get()->pluck('rule.code')->sort()->values()->all());
    }

    public function test_purchased_dialog_ending_with_client_thanks_is_not_a_lost_lead(): void
    {
        $dialog = Dialog::factory()->outcome(DialogOutcome::Purchased)->withScript([
            ['c', 0, 'Здравствуйте, выставьте счёт'],
            ['m', 5, 'Добрый день! Счёт отправил'],
            ['c', 30, 'Оплатил, спасибо!'],
        ])->create();

        $this->actingAs($this->analyst())->post("/dialogs/{$dialog->id}/analyze");

        $this->assertSame([], $dialog->events()->with('rule')->get()->pluck('rule.code')->all());
    }

    public function test_dialogs_without_messages_are_listed_last(): void
    {
        $empty = Dialog::factory()->create(['title' => 'Пустой диалог', 'last_message_at' => null]);

        $this->actingAs($this->analyst())
            ->get('/dialogs?page=1')
            ->assertInertia(fn (Assert $page) => $page->where('dialogs.data.0.title', fn ($title) => $title !== 'Пустой диалог'));

        $this->actingAs($this->analyst())
            ->get('/dialogs?page=1')
            ->assertInertia(fn (Assert $page) => $page->where('dialogs.meta.total', 13));

        $lastPage = (int) ceil(13 / 15);
        $this->actingAs($this->analyst())
            ->get("/dialogs?page={$lastPage}")
            ->assertInertia(fn (Assert $page) => $page->where('dialogs.data.12.id', $empty->id));
    }

    public function test_search_for_zero_is_a_real_filter(): void
    {
        $this->actingAs($this->analyst())
            ->get('/dialogs?search=0')
            ->assertInertia(fn (Assert $page) => $page->has('dialogs.data', 0));
    }

    public function test_manual_reanalysis_warns_about_broken_rules(): void
    {
        AnalysisRule::factory()->create(['code' => 'ghost', 'detector' => 'removed_from_code', 'params' => []]);
        $dialog = Dialog::query()->firstOrFail();

        $this->actingAs($this->analyst())
            ->post("/dialogs/{$dialog->id}/analyze")
            ->assertSessionHas('warning', fn (string $message) => str_contains($message, 'ghost'));
    }
}
