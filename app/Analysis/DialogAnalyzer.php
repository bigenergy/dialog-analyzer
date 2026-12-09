<?php

namespace App\Analysis;

use App\Models\AnalysisRule;
use App\Models\Dialog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Прогоняет диалог через включённые правила и сохраняет найденные события.
 *
 * Анализ идемпотентен: старые события диалога удаляются и записываются заново в одной транзакции,
 * поэтому повторный запуск (после правки правила, новых сообщений, ретрая очереди) не плодит дубли.
 * Ошибка одного правила не мешает остальным: правило пропускается, причина пишется в лог и в отчёт.
 */
final class DialogAnalyzer
{
    public function __construct(private readonly DetectorRegistry $registry) {}

    /**
     * @param  Collection<int, AnalysisRule>|null  $rules  правила; по умолчанию все включённые
     */
    public function analyze(Dialog $dialog, ?Collection $rules = null): AnalysisReport
    {
        $rules ??= AnalysisRule::query()->enabled()->orderBy('id')->get();
        $dialog->loadMissing('messages');
        $transcript = Transcript::fromDialog($dialog);

        /** @var list<array{AnalysisRule, Finding}> $found */
        $found = [];
        $failed = [];

        foreach ($rules as $rule) {
            if (! $rule->is_enabled || ! $rule->appliesTo($dialog->outcome)) {
                continue;
            }

            try {
                $detector = $this->registry->get($rule->detector);
                $params = ParamDefinition::resolveAll($detector->parameters(), $rule->params ?? []);

                foreach ($detector->detect($transcript, $params) as $finding) {
                    $found[] = [$rule, $finding];
                }
            } catch (Throwable $e) {
                $failed[$rule->code] = $e->getMessage();
                Log::error('Правило анализа пропущено из-за ошибки', [
                    'rule' => $rule->code,
                    'dialog_id' => $dialog->id,
                    'exception' => $e,
                ]);
            }
        }

        $this->store($dialog, $found);

        return new AnalysisReport($dialog->id, count($found), $failed);
    }

    /**
     * @param  list<array{AnalysisRule, Finding}>  $found
     */
    private function store(Dialog $dialog, array $found): void
    {
        DB::transaction(function () use ($dialog, $found) {
            // Блокировка строки диалога: два параллельных анализа одного диалога выполнятся по очереди.
            Dialog::query()->whereKey($dialog->id)->lockForUpdate()->first();

            $dialog->events()->delete();
            $now = now();

            foreach ($found as [$rule, $finding]) {
                $event = $dialog->events()->create([
                    'analysis_rule_id' => $rule->id,
                    'severity' => $rule->severity,
                    'summary' => $finding->summary,
                    'context' => $finding->context,
                    'detected_at' => $now,
                ]);

                $event->messages()->attach(array_map(fn (TranscriptMessage $m) => $m->id, $finding->messages));
            }

            $dialog->forceFill(['analyzed_at' => $now])->save();
        });
    }
}
