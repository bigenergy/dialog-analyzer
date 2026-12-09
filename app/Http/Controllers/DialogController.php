<?php

namespace App\Http\Controllers;

use App\Analysis\AnalysisStats;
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
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DialogController extends Controller
{
    public function index(DialogIndexRequest $request, AnalysisStats $stats): Response
    {
        $filters = $request->filters();

        // Счётчики замечаний — колонки диалога (их пишет анализатор), без подзапросов к dialog_events на каждую строку.
        $dialogs = Dialog::query()
            ->with(['manager:id,name', 'client:id,name'])
            ->filter($filters)
            // NULLS LAST: в PostgreSQL при DESC пустые значения идут первыми, а диалог без сообщений не должен висеть сверху.
            ->orderByRaw('last_message_at DESC NULLS LAST')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Число сообщений только для показанной страницы: при OFFSET подзапрос в SELECT считался бы и для пропущенных строк.
        $dialogs->getCollection()->loadCount('messages');

        $rules = AnalysisRule::query()->orderBy('name')->get(['id', 'name', 'severity']);

        return Inertia::render('dialogs/Index', [
            'dialogs' => DialogListResource::collection($dialogs),
            'filters' => $filters,
            'options' => [
                'outcomes' => DialogOutcome::options(),
                'severities' => Severity::options(),
                'managers' => Manager::query()->orderBy('name')->get(['id', 'name']),
                'rules' => $rules->map(fn (AnalysisRule $rule) => ['id' => $rule->id, 'name' => $rule->name]),
            ],
            'stats' => $this->summary($stats->get(), $rules),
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
     * Сводка для шапки списка из закэшированных цифр.
     *
     * @param  array{dialogs: int, purchased: int, dialogs_with_high: int, events: array<string, int>, rules: array<int, array{events: int, dialogs: int}>}  $stats
     * @param  Collection<int, AnalysisRule>  $rules
     * @return array<string, mixed>
     */
    private function summary(array $stats, Collection $rules): array
    {
        $topRules = $rules
            ->map(fn (AnalysisRule $rule) => [
                'id' => $rule->id,
                'name' => $rule->name,
                'severity' => $rule->severity->value,
                'events_count' => $stats['rules'][$rule->id]['events'] ?? 0,
            ])
            ->filter(fn (array $rule) => $rule['events_count'] > 0)
            ->sortBy([['events_count', 'desc'], ['name', 'asc']])
            ->take(5)
            ->values();

        return [
            'dialogs' => $stats['dialogs'],
            'purchased' => $stats['purchased'],
            'conversion' => $stats['dialogs'] > 0 ? round($stats['purchased'] / $stats['dialogs'] * 100) : 0,
            'dialogs_with_high' => $stats['dialogs_with_high'],
            'events' => $stats['events'],
            'top_rules' => $topRules,
        ];
    }
}
