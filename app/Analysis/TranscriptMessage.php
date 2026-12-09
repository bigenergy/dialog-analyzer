<?php

namespace App\Analysis;

use App\Enums\MessageSender;
use App\Models\Message;
use Carbon\CarbonImmutable;

/**
 * Неизменяемое представление сообщения для детекторов.
 * Детекторы не работают с Eloquent напрямую, поэтому их легко тестировать без базы.
 */
final readonly class TranscriptMessage
{
    public function __construct(
        public int $id,
        public int $position,
        public MessageSender $sender,
        public string $body,
        public CarbonImmutable $sentAt,
    ) {}

    public static function fromModel(Message $message): self
    {
        return new self(
            id: $message->id,
            position: $message->position,
            sender: $message->sender,
            body: $message->body,
            sentAt: CarbonImmutable::instance($message->sent_at),
        );
    }

    public function isFromClient(): bool
    {
        return $this->sender === MessageSender::Client;
    }

    public function isFromManager(): bool
    {
        return $this->sender === MessageSender::Manager;
    }

    /**
     * Сколько полных минут прошло от этого сообщения до другого.
     */
    public function minutesUntil(self $later): int
    {
        return intdiv($later->sentAt->getTimestamp() - $this->sentAt->getTimestamp(), 60);
    }
}
