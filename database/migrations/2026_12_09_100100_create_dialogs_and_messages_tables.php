<?php

use App\Enums\Channel;
use App\Enums\DialogOutcome;
use App\Enums\MessageSender;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dialogs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manager_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->index()->constrained()->restrictOnDelete();
            $table->string('title', 200)->nullable()->comment('Короткое описание для списка');
            $table->enum('channel', Channel::values());
            $table->enum('outcome', DialogOutcome::values())->index();
            $table->timestampTz('started_at');
            // Денормализация: по этому полю сортируется список, чтобы не считать MAX(sent_at) на каждый запрос.
            $table->timestampTz('last_message_at')->nullable();
            $table->timestampTz('analyzed_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dialog_id')->constrained()->cascadeOnDelete();
            // Порядковый номер внутри диалога: стабильный ключ последовательности
            // (sent_at может совпадать у двух сообщений) и номер для ссылок «сообщение №14».
            $table->unsignedInteger('position');
            $table->enum('sender', MessageSender::values());
            $table->text('body');
            $table->timestampTz('sent_at');
            $table->timestampsTz();

            $table->unique(['dialog_id', 'position']);
            $table->index(['dialog_id', 'sent_at']);
        });

        // Индекс в том же порядке, что и сортировка списка: диалоги без сообщений уходят в конец.
        DB::statement('CREATE INDEX dialogs_last_message_at_index ON dialogs (last_message_at DESC NULLS LAST, id DESC)');
        DB::statement('ALTER TABLE messages ADD CONSTRAINT messages_position_positive CHECK (position > 0)');
        DB::statement('ALTER TABLE messages ADD CONSTRAINT messages_body_not_blank CHECK (length(btrim(body)) > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('dialogs');
    }
};
