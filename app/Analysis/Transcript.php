<?php

namespace App\Analysis;

use App\Enums\DialogOutcome;
use App\Enums\MessageSender;
use App\Models\Dialog;

/**
 * Переписка диалога в виде, удобном для анализа: сообщения строго по порядку (position).
 */
final readonly class Transcript
{
    /** @var list<TranscriptMessage> */
    private array $messages;

    /**
     * @param  list<TranscriptMessage>  $messages
     */
    public function __construct(
        public DialogOutcome $outcome,
        array $messages,
    ) {
        usort($messages, fn (TranscriptMessage $a, TranscriptMessage $b) => $a->position <=> $b->position);
        $this->messages = $messages;
    }

    public static function fromDialog(Dialog $dialog): self
    {
        return new self(
            $dialog->outcome,
            array_values($dialog->messages->map(TranscriptMessage::fromModel(...))->all()),
        );
    }

    /** @return list<TranscriptMessage> */
    public function messages(): array
    {
        return $this->messages;
    }

    /** @return list<TranscriptMessage> */
    public function from(MessageSender $sender): array
    {
        return array_values(array_filter($this->messages, fn (TranscriptMessage $m) => $m->sender === $sender));
    }

    public function last(): ?TranscriptMessage
    {
        return $this->messages === [] ? null : $this->messages[array_key_last($this->messages)];
    }

    public function hasMessagesFrom(MessageSender $sender): bool
    {
        return $this->from($sender) !== [];
    }

    /**
     * Сообщения в конце переписки, идущие подряд от одного автора.
     *
     * @return list<TranscriptMessage>
     */
    public function trailingFrom(MessageSender $sender): array
    {
        $trailing = [];

        for ($i = count($this->messages) - 1; $i >= 0 && $this->messages[$i]->sender === $sender; $i--) {
            array_unshift($trailing, $this->messages[$i]);
        }

        return $trailing;
    }
}
