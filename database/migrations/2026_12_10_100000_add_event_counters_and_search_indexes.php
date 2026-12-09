<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Производительность на больших объёмах (замер: 200 тыс. диалогов, 1,4 млн замечаний).
 * Список и сводка считали замечания агрегатами по всей dialog_events на каждый запрос (≈1,3 с),
 * поиск подстрокой просматривал таблицы целиком.
 */
return new class extends Migration
{
    private const SEVERITIES = ['high', 'medium', 'low'];

    public function up(): void
    {
        // Счётчики замечаний по критичности. Их пишет DialogAnalyzer в той же транзакции, что и сами замечания,
        // поэтому они не расходятся с dialog_events; список и сводка читают строку диалога, а не агрегат.
        Schema::table('dialogs', function (Blueprint $table) {
            $table->unsignedInteger('high_events_count')->default(0);
            $table->unsignedInteger('medium_events_count')->default(0);
            $table->unsignedInteger('low_events_count')->default(0);
        });

        DB::statement('ALTER TABLE dialogs ADD CONSTRAINT dialogs_events_counts_non_negative
            CHECK (high_events_count >= 0 AND medium_events_count >= 0 AND low_events_count >= 0)');

        // Заполнение по уже сохранённым замечаниям.
        DB::statement(<<<'SQL'
            UPDATE dialogs d SET
                high_events_count = e.high,
                medium_events_count = e.medium,
                low_events_count = e.low
            FROM (
                SELECT dialog_id,
                       count(*) FILTER (WHERE severity = 'high') AS high,
                       count(*) FILTER (WHERE severity = 'medium') AS medium,
                       count(*) FILTER (WHERE severity = 'low') AS low
                FROM dialog_events
                GROUP BY dialog_id
            ) e
            WHERE e.dialog_id = d.id
        SQL);

        // Фильтр «есть замечания такой критичности»: частичные индексы в порядке сортировки списка,
        // страница и счётчик для пагинации читаются из индекса.
        foreach (self::SEVERITIES as $severity) {
            DB::statement("CREATE INDEX dialogs_{$severity}_events_index
                ON dialogs (last_message_at DESC NULLS LAST, id DESC) WHERE {$severity}_events_count > 0");
        }

        // Фильтр списка по правилу и счётчики замечаний по правилам: индекс (правило, диалог) вместо (правило).
        Schema::table('dialog_events', function (Blueprint $table) {
            $table->dropIndex(['analysis_rule_id']);
            $table->index(['analysis_rule_id', 'dialog_id']);
        });

        // Поиск подстрокой (ilike '%…%') по названию диалога и имени клиента.
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('CREATE INDEX dialogs_title_trgm_index ON dialogs USING gin (title gin_trgm_ops)');
        DB::statement('CREATE INDEX clients_name_trgm_index ON clients USING gin (name gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS clients_name_trgm_index');
        DB::statement('DROP INDEX IF EXISTS dialogs_title_trgm_index');

        Schema::table('dialog_events', function (Blueprint $table) {
            $table->dropIndex(['analysis_rule_id', 'dialog_id']);
            $table->index('analysis_rule_id');
        });

        foreach (self::SEVERITIES as $severity) {
            DB::statement("DROP INDEX IF EXISTS dialogs_{$severity}_events_index");
        }

        DB::statement('ALTER TABLE dialogs DROP CONSTRAINT IF EXISTS dialogs_events_counts_non_negative');

        Schema::table('dialogs', function (Blueprint $table) {
            $table->dropColumn(['high_events_count', 'medium_events_count', 'low_events_count']);
        });
    }
};
