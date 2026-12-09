<?php

namespace App\Jobs;

use App\Analysis\DialogAnalyzer;
use App\Models\AnalysisRule;
use App\Models\Dialog;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Анализ диалогов с ID в диапазоне [from, to]: все правила или одно ($ruleId).
 *
 * Уникальна по диапазону и правилу, пока ждёт в очереди: несколько правок правила подряд не плодят
 * одинаковую работу. Уникальность снимается при старте, а правила анализатор читает под блокировкой
 * диалога, поэтому правка во время выполнения не теряется: следующая задача пересчитает по новым правилам.
 */
class AnalyzeDialogRange implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 30];

    /** Блокировка уникальности истекает сама: если задачу потеряли (очистили очередь), диапазон не заблокирован навсегда. */
    public int $uniqueFor = 3600;

    public function __construct(public int $fromId, public int $toId, public ?int $ruleId = null)
    {
        $this->onQueue(config('analysis.queue'));
    }

    public function uniqueId(): string
    {
        return ($this->ruleId ?? 'all').":{$this->fromId}-{$this->toId}";
    }

    public function handle(DialogAnalyzer $analyzer): void
    {
        $ruleIds = $this->ruleId === null ? null : [$this->ruleId];

        // Правило выключено: работа только в диалогах, где остались его замечания, — их нужно удалить.
        $onlyWithRuleEvents = $this->ruleId !== null
            && ! AnalysisRule::query()->whereKey($this->ruleId)->where('is_enabled', true)->exists();

        Dialog::query()
            ->whereBetween('id', [$this->fromId, $this->toId])
            ->when($onlyWithRuleEvents, fn (Builder $q) => $q->whereHas(
                'events', fn (Builder $e) => $e->where('analysis_rule_id', $this->ruleId)
            ))
            ->with('messages')
            ->chunkById(50, function ($dialogs) use ($analyzer, $ruleIds) {
                foreach ($dialogs as $dialog) {
                    $analyzer->analyze($dialog, $ruleIds);
                }
            });
    }
}
