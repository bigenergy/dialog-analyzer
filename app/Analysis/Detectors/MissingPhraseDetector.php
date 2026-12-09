<?php

namespace App\Analysis\Detectors;

use App\Analysis\Contracts\Detector;
use App\Analysis\Finding;
use App\Analysis\ParamDefinition;
use App\Analysis\Support\KeywordMatcher;
use App\Analysis\Support\Quote;
use App\Analysis\Transcript;
use App\Enums\MessageSender;

/**
 * Менеджер не сказал обязательного: приветствия, предложения следующего шага и т. п.
 * Обратный к KeywordDetector: срабатывает, когда ни одна фраза из списка не встретилась.
 */
final class MissingPhraseDetector implements Detector
{
    private const SCOPES = [
        'first_message' => 'В первом сообщении менеджера',
        'whole_dialog' => 'Во всех сообщениях менеджера',
    ];

    public function key(): string
    {
        return 'missing_phrase';
    }

    public function name(): string
    {
        return 'Нет обязательной фразы';
    }

    public function description(): string
    {
        return 'Срабатывает, если менеджер не использовал ни одной фразы из списка: например, не поздоровался или не предложил следующий шаг.';
    }

    public function parameters(): array
    {
        return [
            ParamDefinition::choice('scope', 'Где искать', self::SCOPES, default: 'whole_dialog'),
            ParamDefinition::keywords('keywords', 'Фразы (достаточно любой)', help: 'По одному на строку. Достаточно начала слова.'),
        ];
    }

    public function detect(Transcript $transcript, array $params): iterable
    {
        $managerMessages = $transcript->from(MessageSender::Manager);

        // Если менеджер вообще не писал, это ситуация для правила «клиент без ответа», а не для этого.
        if ($managerMessages === []) {
            return;
        }

        $checked = $params['scope'] === 'first_message' ? [$managerMessages[0]] : $managerMessages;
        $matcher = new KeywordMatcher($params['keywords']);

        foreach ($checked as $message) {
            if ($matcher->matches($message->body) !== []) {
                return;
            }
        }

        yield new Finding(
            summary: $params['scope'] === 'first_message'
                ? sprintf('В первом сообщении менеджера (№%d) нет ни одной из фраз: %s', $checked[0]->position, Quote::list($params['keywords']))
                : sprintf(
                    'В сообщениях менеджера (%s) нет ни одной из фраз: %s',
                    implode(', ', array_map(fn ($m) => '№'.$m->position, $checked)),
                    Quote::list($params['keywords']),
                ),
            messages: $checked,
            context: ['expected' => $params['keywords']],
        );
    }
}
