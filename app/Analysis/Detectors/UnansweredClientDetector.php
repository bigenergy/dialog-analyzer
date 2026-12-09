<?php

namespace App\Analysis\Detectors;

use App\Analysis\Contracts\Detector;
use App\Analysis\Finding;
use App\Analysis\Transcript;
use App\Enums\MessageSender;

/**
 * Клиент остался без ответа: переписка заканчивается сообщениями клиента.
 */
final class UnansweredClientDetector implements Detector
{
    public function key(): string
    {
        return 'unanswered_client';
    }

    public function name(): string
    {
        return 'Клиент без ответа';
    }

    public function description(): string
    {
        return 'Срабатывает, если переписка заканчивается сообщениями клиента, на которые менеджер так и не ответил.';
    }

    public function parameters(): array
    {
        return [];
    }

    public function detect(Transcript $transcript, array $params): iterable
    {
        $unanswered = $transcript->trailingFrom(MessageSender::Client);

        if ($unanswered === []) {
            return;
        }

        $first = $unanswered[0];
        $count = count($unanswered);

        yield new Finding(
            summary: $count === 1
                ? sprintf('Сообщение клиента №%d осталось без ответа', $first->position)
                : sprintf('%d сообщения клиента подряд (№%d–№%d) остались без ответа', $count, $first->position, $unanswered[$count - 1]->position),
            messages: $unanswered,
            context: ['unanswered_count' => $count],
        );
    }
}
