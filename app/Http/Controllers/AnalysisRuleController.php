<?php

namespace App\Http\Controllers;

use App\Analysis\DetectorRegistry;
use App\Enums\DialogOutcome;
use App\Enums\Severity;
use App\Http\Requests\AnalysisRuleRequest;
use App\Http\Resources\AnalysisRuleResource;
use App\Jobs\ReanalyzeAllDialogs;
use App\Models\AnalysisRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AnalysisRuleController extends Controller
{
    public function __construct(private readonly DetectorRegistry $registry) {}

    public function index(): Response
    {
        // Порядок только по названию: после включения или выключения строка остаётся на месте.
        $rules = AnalysisRule::query()
            ->withCount([
                'events',
                'events as dialogs_count' => fn (Builder $q) => $q->select(DB::raw('count(distinct dialog_id)')),
            ])
            ->orderBy('name')
            ->get();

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
        ReanalyzeAllDialogs::dispatch();

        return to_route('rules.index')->with('success', "Правило «{$rule->name}» создано. Диалоги переанализируются в фоне.");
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

        if ($rule->wasChanged()) {
            ReanalyzeAllDialogs::dispatch();
        }

        return to_route('rules.index')->with('success', "Правило «{$rule->name}» сохранено. Диалоги переанализируются в фоне.");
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
