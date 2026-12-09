<?php

namespace App\Jobs;

use App\Models\Dialog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Переанализ после изменения правил: делит диалоги на диапазоны ID и ставит по задаче на диапазон.
 *
 * Сама задача только раскладывает работу и укладывается в таймаут воркера на любом объёме:
 * 200 тыс. диалогов — 1000 задач, а не 200 тыс. отдельных постановок в очередь.
 * С $ruleId пересчитывается одно правило: замечания остальных правил не трогаются.
 */
class ReanalyzeDialogs implements ShouldQueue
{
    use Queueable;

    public const CHUNK = 200;

    public function __construct(public ?int $ruleId = null)
    {
        $this->onQueue(config('analysis.queue'));
    }

    public function handle(): void
    {
        $min = Dialog::query()->min('id');
        $max = Dialog::query()->max('id');

        if ($min === null || $max === null) {
            return;
        }

        for ($from = (int) $min; $from <= (int) $max; $from += self::CHUNK) {
            AnalyzeDialogRange::dispatch($from, $from + self::CHUNK - 1, $this->ruleId);
        }
    }
}
