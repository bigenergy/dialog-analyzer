<?php

namespace App\Jobs;

use App\Analysis\DialogAnalyzer;
use App\Models\Dialog;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Анализ одного диалога в фоне. Уникальна по диалогу: если задача уже в очереди, вторая не добавится.
 */
/**
 * Уникальность снимается, когда задача начала выполняться: если правила изменились во время анализа,
 * новая задача для того же диалога встанет в очередь и пересчитает его уже по новым правилам.
 */
class AnalyzeDialog implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 30];

    /** Диалог удалили, пока задача ждала в очереди: просто пропускаем. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Dialog $dialog)
    {
        $this->onQueue(config('analysis.queue'));
    }

    public function uniqueId(): string
    {
        return (string) $this->dialog->id;
    }

    public function handle(DialogAnalyzer $analyzer): void
    {
        $analyzer->analyze($this->dialog);
    }
}
