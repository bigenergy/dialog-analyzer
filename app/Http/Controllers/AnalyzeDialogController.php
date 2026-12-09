<?php

namespace App\Http\Controllers;

use App\Analysis\AnalysisStats;
use App\Analysis\DialogAnalyzer;
use App\Models\Dialog;
use Illuminate\Http\RedirectResponse;

/**
 * Ручной перезапуск анализа одного диалога (синхронно, чтобы результат был виден сразу).
 */
class AnalyzeDialogController extends Controller
{
    public function __invoke(Dialog $dialog, DialogAnalyzer $analyzer): RedirectResponse
    {
        $report = $analyzer->analyze($dialog);
        // Пользователь ждёт новые цифры сразу, не дожидаясь обновления кэша сводки.
        AnalysisStats::forget();

        if ($report->hasFailures()) {
            return back()->with('warning', sprintf(
                'Анализ выполнен, но правила пропущены из-за ошибок: %s. Подробности в логе.',
                implode(', ', array_keys($report->failedRules)),
            ));
        }

        return back()->with('success', "Анализ выполнен, замечаний: {$report->eventsCount}.");
    }
}
