<?php

namespace App\Jobs;

use App\Models\Dialog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * После изменения правил ставит в очередь анализ всех диалогов, порциями.
 */
class ReanalyzeAllDialogs implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(config('analysis.queue'));
    }

    public function handle(): void
    {
        Dialog::query()->select('id')->chunkById(200, function ($dialogs) {
            foreach ($dialogs as $dialog) {
                AnalyzeDialog::dispatch($dialog);
            }
        });
    }
}
