<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Dialog;
use App\Models\Manager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnexpectedValueException;

/**
 * Диалоги из database/seeders/data/dialogs.php. Время сообщений задано смещением от начала диалога,
 * а сам диалог привязан к «N дней назад», чтобы демо выглядело свежим при любой дате запуска.
 */
class DemoDialogSeeder extends Seeder
{
    private const SENDERS = ['c' => 'client', 'm' => 'manager'];

    private const TIMEZONE = 'Europe/Moscow';

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::dialogs() as $data) {
                $this->createDialog($data);
            }
        });
    }

    /** @return list<array<string, mixed>> */
    public static function dialogs(): array
    {
        return require __DIR__.'/data/dialogs.php';
    }

    /** @param array<string, mixed> $data */
    private function createDialog(array $data): void
    {
        // Повторный запуск сидера не дублирует сценарии: названия демо-диалогов уникальны.
        if (Dialog::query()->where('title', $data['title'])->exists()) {
            return;
        }

        $manager = Manager::query()->firstOrCreate(
            ['name' => $data['manager']],
            ['email' => Str::slug(Str::ascii($data['manager']), '.').'@sales.example.com'],
        );
        $client = Client::query()->create($data['client']);

        $start = CarbonImmutable::now(self::TIMEZONE)
            ->subDays($data['starts']['days_ago'])
            ->setTimeFromTimeString($data['starts']['time'])
            ->utc();

        $messages = [];
        $previousOffset = -1;

        foreach ($data['messages'] as $index => [$sender, $offset, $body]) {
            if ($offset < $previousOffset) {
                throw new UnexpectedValueException("«{$data['title']}»: сообщение №".($index + 1).' раньше предыдущего.');
            }
            $previousOffset = $offset;

            $messages[] = [
                'position' => $index + 1,
                'sender' => self::SENDERS[$sender] ?? throw new UnexpectedValueException("Неизвестный автор «{$sender}»."),
                'body' => $body,
                'sent_at' => $start->addMinutes($offset),
            ];
        }

        if ($messages === []) {
            throw new UnexpectedValueException("«{$data['title']}»: в диалоге нет сообщений.");
        }

        $dialog = Dialog::query()->create([
            'manager_id' => $manager->id,
            'client_id' => $client->id,
            'title' => $data['title'],
            'channel' => $data['channel'],
            'outcome' => $data['outcome'],
            'started_at' => $start,
            'last_message_at' => $messages[array_key_last($messages)]['sent_at'],
        ]);

        $dialog->messages()->createMany($messages);
    }
}
