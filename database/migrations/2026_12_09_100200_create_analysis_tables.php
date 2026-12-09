<?php

use App\Enums\DialogOutcome;
use App\Enums\Severity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Правило = тип детектора (код в app/Analysis/Detectors) + параметры + критичность.
        // Новые правила на существующих детекторах добавляются строкой в этой таблице, без кода.
        Schema::create('analysis_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('detector', 64)->comment('Ключ детектора из DetectorRegistry');
            $table->enum('severity', Severity::values());
            $table->enum('outcome_filter', DialogOutcome::values())->nullable()
                ->comment('Применять только к диалогам с этим результатом; NULL — ко всем');
            $table->jsonb('params')->default('{}');
            $table->boolean('is_enabled')->default(true)->index();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE analysis_rules ADD CONSTRAINT analysis_rules_code_format CHECK (code ~ '^[a-z][a-z0-9_]*$')");
        DB::statement("ALTER TABLE analysis_rules ADD CONSTRAINT analysis_rules_params_object CHECK (jsonb_typeof(params) = 'object')");

        // Найденные события. Пересоздаются при каждом анализе диалога.
        Schema::create('dialog_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dialog_id')->constrained()->cascadeOnDelete();
            $table->foreignId('analysis_rule_id')->index()->constrained()->cascadeOnDelete();
            // Копия критичности правила на момент анализа: по ней фильтруется список диалогов без join.
            $table->enum('severity', Severity::values());
            $table->text('summary');
            $table->jsonb('context')->default('{}')->comment('Числа и совпадения, на которых основан вывод');
            $table->timestampTz('detected_at');

            $table->index(['dialog_id', 'severity']);
        });

        // На какие сообщения опирается событие.
        Schema::create('dialog_event_message', function (Blueprint $table) {
            $table->foreignId('dialog_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('message_id')->index()->constrained()->cascadeOnDelete();
            $table->primary(['dialog_event_id', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dialog_event_message');
        Schema::dropIfExists('dialog_events');
        Schema::dropIfExists('analysis_rules');
    }
};
