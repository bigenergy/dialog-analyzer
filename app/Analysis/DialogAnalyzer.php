<?php

namespace App\Analysis;

use App\Enums\Severity;
use App\Models\AnalysisRule;
use App\Models\Dialog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Прогоняет диалог через включённые правила и сохраняет найденные замечания.
 *
 * Анализ идемпотентен: замечания диалога удаляются и записываются заново в одной транзакции,
 * поэтому повторный запуск (после правки правила, новых сообщений, ретрая очереди) не плодит дубли.
 * Ошибка одного правила не мешает остальным: правило пропускается, причина пишется в лог и в отчёт.
 */
final class DialogAnalyzer
{
    public function __construct(private readonly DetectorRegistry $registry) {}

    /**
     * @param  list<int>|null  $ruleIds  пересчитать только эти правила (после изменения одного правила),
     *                                   замечания остальных правил не трогаются; null — все правила
     */
    public function analyze(Dialog $dialog, ?array $ruleIds = null): AnalysisReport
    {
        $dialog->loadMissing('messages');
        $transcript = Transcript::fromDialog($dialog);

        return DB::transaction(function () use ($dialog, $transcript, $ruleIds) {
            // Блокировка диалога: параллельные анализы одного диалога идут по очереди. Правила читаются
            // уже под блокировкой, поэтому задача, которая дождалась своей очереди, применит текущие правила,
            // а не те, что были на момент постановки в очередь, и не перезапишет более свежий результат.
            Dialog::query()->whereKey($dialog->id)->lockForUpdate()->first();

            $rules = AnalysisRule::query()
                ->enabled()
                ->when($ruleIds !== null, fn ($q) => $q->whereKey($ruleIds))
                ->orderBy('id')
                ->get();

            [$found, $failed] = $this->detect($dialog, $transcript, $rules);
            $this->store($dialog, $found, $ruleIds);

            return new AnalysisReport($dialog->id, count($found), $failed);
        });
    }

    /**
     * @param  Collection<int, AnalysisRule>  $rules
     * @return array{list<array{AnalysisRule, Finding}>, array<string, string>}
     */
    private function detect(Dialog $dialog, Transcript $transcript, Collection $rules): array
    {
        $found = [];
        $failed = [];

        foreach ($rules as $rule) {
            if (! $rule->appliesTo($dialog->outcome)) {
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

        return [$found, $failed];
    }

    /**
     * Запись пачкой: замечания и их связи с сообщениями — два INSERT на диалог, а не по два на каждое замечание.
     *
     * @param  list<array{AnalysisRule, Finding}>  $found
     * @param  list<int>|null  $ruleIds
     */
    private function store(Dialog $dialog, array $found, ?array $ruleIds): void
    {
        $dialog->events()
            ->when($ruleIds !== null, fn ($q) => $q->whereIn('analysis_rule_id', $ruleIds))
            ->delete();

        $now = now();

        if ($found !== []) {
            // Идентификаторы берутся из последовательности заранее, чтобы сразу связать замечания с сообщениями.
            /** @var list<object{id: int}> $sequence */
            $sequence = DB::select("select nextval(pg_get_serial_sequence('dialog_events', 'id')) as id from generate_series(1, ?)", [count($found)]);
            $ids = array_map(fn (object $row) => (int) $row->id, $sequence);

            $events = [];
            $links = [];

            foreach ($found as $i => [$rule, $finding]) {
                $events[] = [
                    'id' => $ids[$i],
                    'dialog_id' => $dialog->id,
                    'analysis_rule_id' => $rule->id,
                    'severity' => $rule->severity->value,
                    'summary' => $finding->summary,
                    'context' => json_encode($finding->context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'detected_at' => $now,
                ];

                $messageIds = array_unique(array_map(fn (TranscriptMessage $m) => $m->id, $finding->messages));

                foreach ($messageIds as $messageId) {
                    $links[] = ['dialog_event_id' => $ids[$i], 'message_id' => $messageId];
                }
            }

            DB::table('dialog_events')->insert($events);

            if ($links !== []) {
                DB::table('dialog_event_message')->insert($links);
            }
        }

        $dialog->forceFill([...$this->counters($dialog, $found, $ruleIds), 'analyzed_at' => $now])->save();
    }

    /**
     * Счётчики замечаний по критичности для строки диалога.
     *
     * @param  list<array{AnalysisRule, Finding}>  $found
     * @param  list<int>|null  $ruleIds
     * @return array<string, int>
     */
    private function counters(Dialog $dialog, array $found, ?array $ruleIds): array
    {
        $counts = array_fill_keys(Severity::values(), 0);

        if ($ruleIds === null) {
            // Полный анализ заменил все замечания: счётчики известны без запроса.
            foreach ($found as [$rule]) {
                $counts[$rule->severity->value]++;
            }
        } else {
            // Пересчитано одно правило, остальные замечания остались: считаем по базе.
            $rows = $dialog->events()->toBase()->selectRaw('severity, count(*) as total')->groupBy('severity')->get();

            foreach ($rows as $row) {
                $counts[$row->severity] = (int) $row->total;
            }
        }

        return collect(Severity::cases())
            ->mapWithKeys(fn (Severity $s) => [$s->counterColumn() => $counts[$s->value]])
            ->all();
    }
}
