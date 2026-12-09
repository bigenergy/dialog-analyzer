<?php

namespace App\Http\Controllers;

use App\Jobs\ReanalyzeAllDialogs;
use App\Models\AnalysisRule;
use Illuminate\Http\RedirectResponse;

class ToggleAnalysisRuleController extends Controller
{
    public function __invoke(AnalysisRule $rule): RedirectResponse
    {
        $rule->update(['is_enabled' => ! $rule->is_enabled]);
        ReanalyzeAllDialogs::dispatch();

        return back()->with('success', $rule->is_enabled
            ? "Правило «{$rule->name}» включено. Диалоги переанализируются в фоне."
            : "Правило «{$rule->name}» выключено. Его события исчезнут после переанализа.");
    }
}
