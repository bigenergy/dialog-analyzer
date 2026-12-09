<?php

namespace App\Console\Commands;

use App\Analysis\DialogAnalyzer;
use App\Jobs\AnalyzeDialog;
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
        $query = Dialog::query()->when($this->argument('ids'), fn ($q, $ids) => $q->whereKey($ids));

        if ($this->option('queue')) {
            $count = 0;
            $query->select('id')->chunkById(200, function ($dialogs) use (&$count) {
                foreach ($dialogs as $dialog) {
                    AnalyzeDialog::dispatch($dialog);
                    $count++;
                }
            });
            $this->info("В очередь поставлено диалогов: {$count}");

            return self::SUCCESS;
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

        $this->info("Анализ завершён, найдено событий: {$events}");

        if ($failures !== []) {
            $this->warn('Часть правил пропущена из-за ошибок:');
            $this->table(['Диалог', 'Правило', 'Причина'], $failures);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
