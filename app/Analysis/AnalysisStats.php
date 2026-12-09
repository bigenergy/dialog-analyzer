<?php

namespace App\Analysis;

use App\Enums\DialogOutcome;
use App\Enums\Severity;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Сводные цифры для шапки списка диалогов и страницы правил.
 *
 * Считаются двумя запросами (по счётчикам в dialogs и по индексу (правило, диалог) в dialog_events)
 * и кэшируются: 15 секунд считаются свежими, дальше до 10 минут отдаётся прежнее значение, а новое
 * считается в фоне после ответа (Cache::flexible). Так тяжёлый агрегат не выполняется на каждый
 * запрос каждого пользователя, а цифры отстают от фонового переанализа не больше чем на 15 секунд.
 * Ручные действия, после которых пользователь ждёт новых цифр сразу, сбрасывают кэш через forget().
 */
final class AnalysisStats
{
    private const KEY = 'analysis-stats';

    /**
     * @return array{
     *     dialogs: int,
     *     purchased: int,
     *     dialogs_with_high: int,
     *     events: array<string, int>,
     *     rules: array<int, array{events: int, dialogs: int}>
     * }
     */
    public function get(): array
    {
        return Cache::flexible(self::KEY, [15, 600], fn () => $this->compute());
    }

    public static function forget(): void
    {
        Cache::forget(self::KEY);
    }

    /**
     * @return array{
     *     dialogs: int,
     *     purchased: int,
     *     dialogs_with_high: int,
     *     events: array<string, int>,
     *     rules: array<int, array{events: int, dialogs: int}>
     * }
     */
    public function compute(): array
    {
        $severityColumns = array_map(
            fn (Severity $s) => "coalesce(sum({$s->counterColumn()}), 0) as {$s->value}",
            Severity::cases(),
        );

        /** @var object{dialogs: int, purchased: int, dialogs_with_high: int, high: int, medium: int, low: int} $totals */
        $totals = DB::table('dialogs')
            ->selectRaw(implode(', ', [
                'count(*) as dialogs',
                'count(*) filter (where outcome = ?) as purchased',
                'count(*) filter (where '.Severity::High->counterColumn().' > 0) as dialogs_with_high',
                ...$severityColumns,
            ]), [DialogOutcome::Purchased->value])
            ->first();

        $rules = DB::table('dialog_events')
            ->selectRaw('analysis_rule_id, count(*) as events, count(distinct dialog_id) as dialogs')
            ->groupBy('analysis_rule_id')
            ->get()
            ->mapWithKeys(fn (object $row) => [
                (int) $row->analysis_rule_id => ['events' => (int) $row->events, 'dialogs' => (int) $row->dialogs],
            ])
            ->all();

        return [
            'dialogs' => (int) $totals->dialogs,
            'purchased' => (int) $totals->purchased,
            'dialogs_with_high' => (int) $totals->dialogs_with_high,
            'events' => collect(Severity::cases())
                ->mapWithKeys(fn (Severity $s) => [$s->value => (int) $totals->{$s->value}])
                ->all(),
            'rules' => $rules,
        ];
    }
}
