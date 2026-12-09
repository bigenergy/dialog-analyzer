<?php

namespace App\Http\Controllers;

use App\Analysis\AnalysisStats;
use App\Analysis\DetectorRegistry;
use App\Enums\DialogOutcome;
use App\Enums\Severity;
use App\Http\Requests\AnalysisRuleRequest;
use App\Http\Resources\AnalysisRuleResource;
use App\Jobs\ReanalyzeDialogs;
use App\Models\AnalysisRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AnalysisRuleController extends Controller
{
    public function __construct(private readonly DetectorRegistry $registry) {}

    public function index(AnalysisStats $stats): Response
    {
        $counts = $stats->get()['rules'];

        // Порядок только по названию: после включения или выключения строка остаётся на месте.
        // Число замечаний и диалогов — из закэшированной сводки, а не агрегатом по dialog_events на каждый запрос.
        $rules = AnalysisRule::query()
            ->orderBy('name')
            ->get()
            ->each(fn (AnalysisRule $rule) => $rule->setAttribute('events_count', $counts[$rule->id]['events'] ?? 0)
                ->setAttribute('dialogs_count', $counts[$rule->id]['dialogs'] ?? 0));

        return Inertia::render('rules/Index', [
            'rules' => AnalysisRuleResource::collection($rules)->resolve(),
            'detectors' => $this->registry->describe(),
            'can' => ['manage' => Gate::allows('create', AnalysisRule::class)],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('rules/Form', [
            'rule' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(AnalysisRuleRequest $request): RedirectResponse
    {
        $rule = AnalysisRule::query()->create($request->ruleAttributes());

        if (! $rule->is_enabled) {
            return to_route('rules.index')->with('success', "Правило «{$rule->name}» создано выключенным.");
        }

        ReanalyzeDialogs::dispatch($rule->id);

        return to_route('rules.index')->with('success', "Правило «{$rule->name}» создано. Диалоги проверяются им в фоне.");
    }

    public function edit(AnalysisRule $rule): Response
    {
        return Inertia::render('rules/Form', [
            'rule' => AnalysisRuleResource::make($rule)->resolve(),
            ...$this->formOptions(),
        ]);
    }

    public function update(AnalysisRuleRequest $request, AnalysisRule $rule): RedirectResponse
    {
        $rule->update($request->ruleAttributes());

        // Название и описание на замечания не влияют; у выключенного правила замечаний нет, пересчитывать нечего.
        $affectsEvents = $rule->wasChanged(AnalysisRule::ANALYSIS_ATTRIBUTES)
            && ($rule->is_enabled || $rule->wasChanged('is_enabled'));

        if (! $affectsEvents) {
            return to_route('rules.index')->with('success', "Правило «{$rule->name}» сохранено.");
        }

        ReanalyzeDialogs::dispatch($rule->id);

        return to_route('rules.index')->with('success', "Правило «{$rule->name}» сохранено. Его замечания пересчитываются в фоне.");
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'detectors' => $this->registry->describe(),
            'severities' => Severity::options(),
            'outcomes' => DialogOutcome::options(),
        ];
    }
}
