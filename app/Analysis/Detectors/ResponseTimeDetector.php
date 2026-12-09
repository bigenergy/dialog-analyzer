<?php

namespace App\Analysis\Detectors;

use App\Analysis\Contracts\Detector;
use App\Analysis\Finding;
use App\Analysis\ParamDefinition;
use App\Analysis\Support\Duration;
use App\Analysis\Transcript;
use App\Analysis\TranscriptMessage;

/**
 * Долгий ответ менеджера.
 *
 * Время ожидания считается от первого неотвеченного сообщения клиента: если клиент написал
 * три сообщения подряд, ждал он с первого из них, а не с последнего.
 */
final class ResponseTimeDetector implements Detector
{
    public function key(): string
    {
        return 'response_time';
    }

    public function name(): string
    {
        return 'Время ответа менеджера';
    }

    public function description(): string
    {
        return 'Находит ответы менеджера, пришедшие позже порога. Ожидание считается от первого неотвеченного сообщения клиента.';
    }

    public function parameters(): array
    {
        return [
            ParamDefinition::integer('threshold_minutes', 'Порог, минут', default: 30, min: 1, max: 10080),
        ];
    }

    public function detect(Transcript $transcript, array $params): iterable
    {
        $threshold = $params['threshold_minutes'];
        /** @var TranscriptMessage|null $waitingSince */
        $waitingSince = null;

        foreach ($transcript->messages() as $message) {
            if ($message->isFromClient()) {
                $waitingSince ??= $message;

                continue;
            }

            if ($waitingSince === null) {
                continue;
            }

            $minutes = $waitingSince->minutesUntil($message);

            if ($minutes > $threshold) {
                yield new Finding(
                    summary: sprintf(
                        'Менеджер ответил через %s на сообщение клиента №%d',
                        Duration::humanize($minutes),
                        $waitingSince->position,
                    ),
                    messages: [$waitingSince, $message],
                    context: ['minutes' => $minutes, 'threshold_minutes' => $threshold],
                );
            }

            $waitingSince = null;
        }
    }
}
