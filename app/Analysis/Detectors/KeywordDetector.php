<?php

namespace App\Analysis\Detectors;

use App\Analysis\Contracts\Detector;
use App\Analysis\Finding;
use App\Analysis\ParamDefinition;
use App\Analysis\Support\KeywordMatcher;
use App\Analysis\Support\Quote;
use App\Analysis\Transcript;

/**
 * Ключевые слова в сообщениях. Универсальный детектор: на нём сделаны правила про возражения,
 * конкурентов, негатив клиента и грубость менеджера, и новые такие правила добавляются из интерфейса.
 */
final class KeywordDetector implements Detector
{
    private const SENDERS = [
        'client' => 'Клиента',
        'manager' => 'Менеджера',
        'any' => 'Обеих сторон',
    ];

    public function key(): string
    {
        return 'keywords';
    }

    public function name(): string
    {
        return 'Ключевые слова';
    }

    public function description(): string
    {
        return 'Находит сообщения со словами или фразами из списка. Слово ищется с начала: «дорог» найдёт «дорого» и «дороговато», но не «недорого».';
    }

    public function parameters(): array
    {
        return [
            ParamDefinition::choice('sender', 'Чьи сообщения проверять', self::SENDERS, default: 'client'),
            ParamDefinition::keywords('keywords', 'Слова и фразы', help: 'По одному на строку. Достаточно начала слова.'),
        ];
    }

    public function detect(Transcript $transcript, array $params): iterable
    {
        $matcher = new KeywordMatcher($params['keywords']);
        $sender = $params['sender'];

        foreach ($transcript->messages() as $message) {
            if ($sender !== 'any' && $message->sender->value !== $sender) {
                continue;
            }

            $found = $matcher->matches($message->body);

            if ($found === []) {
                continue;
            }

            yield new Finding(
                summary: sprintf(
                    'В сообщении %s №%d: %s',
                    $message->isFromClient() ? 'клиента' : 'менеджера',
                    $message->position,
                    Quote::list($found),
                ),
                messages: [$message],
                context: ['matches' => $found],
            );
        }
    }
}
