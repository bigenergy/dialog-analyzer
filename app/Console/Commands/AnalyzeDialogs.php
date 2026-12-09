<?php

namespace App\Console\Commands;

use App\Analysis\AnalysisStats;
use App\Analysis\DialogAnalyzer;
use App\Jobs\AnalyzeDialogRange;
use App\Jobs\ReanalyzeDialogs;
use App\Models\Dialog;
use Illuminate\Console\Command;

class AnalyzeDialogs extends Command
{
    protected $signature = 'dialogs:analyze
        {ids?* : ID диалогов; без аргументов — все}
        {--queue : Поставить в очередь вместо выполнения сразу}';

    protected $description = 'Проанализировать диалоги включёнными правилами';

    public function handle(DialogAnalyzer $analyzer): int
    {
        /** @var list<string> $rawIds */
        $rawIds = $this->argument('ids');
        $invalid = array_filter($rawIds, fn (string $id) => ! ctype_digit($id));

        if ($invalid !== []) {
            $this->error('ID диалога должен быть целым числом: '.implode(', ', $invalid));

            return self::INVALID;
        }

        $ids = array_map('intval', $rawIds);
        $missing = $ids === [] ? [] : array_values(array_diff($ids, Dialog::query()->whereKey($ids)->pluck('id')->all()));

        if ($missing !== []) {
            $this->warn('Диалоги не найдены: '.implode(', ', $missing));
        }

        $query = Dialog::query()->when($ids !== [], fn ($q) => $q->whereKey($ids));

        if ($this->option('queue')) {
            // Задачи на диапазоны ID, как при переанализе после изменения правил.
            if ($ids === []) {
                ReanalyzeDialogs::dispatch();
                $this->info('Переанализ всех диалогов поставлен в очередь.');
            } else {
                foreach ($ids as $id) {
                    AnalyzeDialogRange::dispatch($id, $id);
                }
                $this->info('В очередь поставлено диалогов: '.count($ids));
            }

            return $missing === [] ? self::SUCCESS : self::FAILURE;
        }

        $events = 0;
        $failures = [];

        $query->with('messages')->chunkById(100, function ($dialogs) use ($analyzer, &$events, &$failures) {
            foreach ($dialogs as $dialog) {
                $report = $analyzer->analyze($dialog);
                $events += $report->eventsCount;

                foreach ($report->failedRules as $code => $reason) {
                    $failures[] = [$dialog->id, $code, $reason];
                }
            }
        });

        AnalysisStats::forget();
        $this->info("Анализ завершён, найдено замечаний: {$events}");

        if ($failures !== []) {
            $this->warn('Часть правил пропущена из-за ошибок:');
            $this->table(['Диалог', 'Правило', 'Причина'], $failures);

            return self::FAILURE;
        }

        return $missing === [] ? self::SUCCESS : self::FAILURE;
    }
}
