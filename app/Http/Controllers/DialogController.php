<?php

namespace App\Http\Controllers;

use App\Enums\DialogOutcome;
use App\Enums\Severity;
use App\Http\Requests\DialogIndexRequest;
use App\Http\Resources\DialogEventResource;
use App\Http\Resources\DialogListResource;
use App\Http\Resources\DialogResource;
use App\Http\Resources\MessageResource;
use App\Models\AnalysisRule;
use App\Models\Dialog;
use App\Models\DialogEvent;
use App\Models\Manager;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class DialogController extends Controller
{
    public function index(DialogIndexRequest $request): Response
    {
        $filters = $request->filters();

        $dialogs = Dialog::query()
            ->with(['manager:id,name', 'client:id,name'])
            ->withCount([
                'messages',
                'events as high_events_count' => fn (Builder $q) => $q->where('severity', Severity::High),
                'events as medium_events_count' => fn (Builder $q) => $q->where('severity', Severity::Medium),
                'events as low_events_count' => fn (Builder $q) => $q->where('severity', Severity::Low),
            ])
            ->filter($filters)
            // NULLS LAST: в PostgreSQL при DESC пустые значения идут первыми, а диалог без сообщений не должен висеть сверху.
            ->orderByRaw('last_message_at DESC NULLS LAST')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('dialogs/Index', [
            'dialogs' => DialogListResource::collection($dialogs),
            'filters' => $filters,
            'options' => [
                'outcomes' => DialogOutcome::options(),
                'severities' => Severity::options(),
                'managers' => Manager::query()->orderBy('name')->get(['id', 'name']),
                'rules' => AnalysisRule::query()->orderBy('name')->get(['id', 'name']),
            ],
            'stats' => $this->stats(),
        ]);
    }

    public function show(Dialog $dialog): Response
    {
        $dialog->load([
            'manager:id,name',
            'client:id,name,contact',
            'messages',
            'events.rule:id,code,name,description',
            'events.messages:id,position',
        ]);

        // Сначала самые критичные, внутри одной критичности — по ходу переписки.
        $events = $dialog->events
            ->sortBy([
                fn (DialogEvent $a, DialogEvent $b) => $b->severity->weight() <=> $a->severity->weight(),
                fn (DialogEvent $a, DialogEvent $b) => ($a->messages->min('position') ?? PHP_INT_MAX) <=> ($b->messages->min('position') ?? PHP_INT_MAX),
            ])
            ->values();

        return Inertia::render('dialogs/Show', [
            'dialog' => DialogResource::make($dialog)->resolve(),
            'messages' => MessageResource::collection($dialog->messages)->resolve(),
            'events' => DialogEventResource::collection($events)->resolve(),
        ]);
    }

    /**
     * Сводка по всем диалогам для шапки списка.
     *
     * @return array<string, mixed>
     */
    private function stats(): array
    {
        $total = Dialog::query()->count();
        $purchased = Dialog::query()->where('outcome', DialogOutcome::Purchased)->count();

        // toBase(): агрегаты без моделей, строки приходят как stdClass со строковой критичностью.
        $bySeverity = DialogEvent::query()
            ->toBase()
            ->selectRaw('severity, count(*) as events, count(distinct dialog_id) as dialogs')
            ->groupBy('severity')
            ->get()
            ->keyBy('severity');

        $topRules = AnalysisRule::query()
            ->whereHas('events')
            ->withCount('events')
            ->orderByDesc('events_count')
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'severity'])
            ->map(fn (AnalysisRule $rule) => [
                'id' => $rule->id,
                'name' => $rule->name,
                'severity' => $rule->severity->value,
                'events_count' => $rule->events_count,
            ]);

        return [
            'dialogs' => $total,
            'purchased' => $purchased,
            'conversion' => $total > 0 ? round($purchased / $total * 100) : 0,
            'dialogs_with_high' => (int) ($bySeverity->get(Severity::High->value)->dialogs ?? 0),
            'events' => collect(Severity::cases())->mapWithKeys(fn (Severity $s) => [
                $s->value => (int) ($bySeverity->get($s->value)->events ?? 0),
            ]),
            'top_rules' => $topRules,
        ];
    }
}
