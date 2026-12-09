<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

/**
 * Наполняет базу демо-данными при первом запуске контейнера. Повторный запуск ничего не трогает.
 */
class SeedDemoIfEmpty extends Command
{
    protected $signature = 'demo:seed-if-empty';

    protected $description = 'Заполнить базу демо-данными, если в ней ещё нет пользователей';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Данные уже есть, сидер не запускается.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
