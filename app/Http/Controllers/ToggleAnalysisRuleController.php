<?php

namespace App\Http\Controllers;

use App\Jobs\ReanalyzeAllDialogs;
use App\Models\AnalysisRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Включение и выключение правила. Клиент присылает нужное состояние, а не «переключить»:
 * так повторный клик или устаревшая вкладка не перевернут правило обратно.
 */
class ToggleAnalysisRuleController extends Controller
{
    public function __invoke(Request $request, AnalysisRule $rule): RedirectResponse
    {
        $validated = $request->validate(['is_enabled' => ['required', 'boolean']]);
        $rule->update(['is_enabled' => (bool) $validated['is_enabled']]);

        if (! $rule->wasChanged('is_enabled')) {
            return back(303);
        }

        ReanalyzeAllDialogs::dispatch();

        return back(303)->with('success', $rule->is_enabled
            ? "Правило «{$rule->name}» включено. Диалоги переанализируются в фоне."
            : "Правило «{$rule->name}» выключено. Его замечания исчезнут после переанализа.");
    }
}
