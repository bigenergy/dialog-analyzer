<?php

namespace Database\Factories;

use App\Enums\Channel;
use App\Enums\DialogOutcome;
use App\Enums\MessageSender;
use App\Models\Client;
use App\Models\Dialog;
use App\Models\Manager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dialog>
 */
class DialogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'manager_id' => Manager::factory(),
            'client_id' => Client::factory(),
            'title' => fake()->sentence(3),
            'channel' => fake()->randomElement(Channel::cases()),
            'outcome' => fake()->randomElement(DialogOutcome::cases()),
            'started_at' => now()->subDay(),
        ];
    }

    public function outcome(DialogOutcome $outcome): static
    {
        return $this->state(fn () => ['outcome' => $outcome]);
    }

    /**
     * Сообщения в формате [['c'|'m', минут от начала, 'текст'], ...] — как в сидере.
     *
     * @param  list<array{0: string, 1: int, 2: string}>  $script
     */
    public function withScript(array $script): static
    {
        return $this->afterCreating(function (Dialog $dialog) use ($script) {
            $start = CarbonImmutable::instance($dialog->started_at);

            foreach ($script as $i => [$sender, $offset, $body]) {
                $dialog->messages()->create([
                    'position' => $i + 1,
                    'sender' => $sender === 'c' ? MessageSender::Client : MessageSender::Manager,
                    'body' => $body,
                    'sent_at' => $start->addMinutes($offset),
                ]);
            }

            $dialog->update(['last_message_at' => $dialog->messages()->max('sent_at')]);
        });
    }
}
