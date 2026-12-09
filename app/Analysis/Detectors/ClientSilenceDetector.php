<?php

namespace App\Analysis\Detectors;

use App\Analysis\Contracts\Detector;
use App\Analysis\Finding;
use App\Analysis\ParamDefinition;
use App\Analysis\Transcript;
use App\Enums\MessageSender;

/**
 * Клиент перестал отвечать: последнее слово за менеджером, а клиент пропал.
 *
 * По умолчанию срабатывает, только если последнее сообщение менеджера содержит вопрос:
 * «Хорошо, если передумаете — пишите» — это нормальное завершение, а не потерянный клиент.
 */
final class ClientSilenceDetector implements Detector
{
    public function key(): string
    {
        return 'client_silence';
    }

    public function name(): string
    {
        return 'Клиент перестал отвечать';
    }

    public function description(): string
    {
        return 'Срабатывает, если переписка заканчивается сообщением менеджера и клиент на него не ответил.';
    }

    public function parameters(): array
    {
        return [
            ParamDefinition::boolean(
                'require_question',
                'Только если менеджер задал вопрос',
                default: true,
                help: 'Срабатывать, только когда в последнем сообщении менеджера есть вопрос.',
            ),
        ];
    }

    public function detect(Transcript $transcript, array $params): iterable
    {
        $last = $transcript->last();

        if ($last === null || ! $last->isFromManager() || ! $transcript->hasMessagesFrom(MessageSender::Client)) {
            return;
        }

        if ($params['require_question'] && ! self::asksQuestion($last->body)) {
            return;
        }

        yield new Finding(
            summary: sprintf('Клиент перестал отвечать после сообщения менеджера №%d', $last->position),
            messages: [$last],
            context: ['manager_messages_without_reply' => count($transcript->trailingFrom(MessageSender::Manager))],
        );
    }

    /**
     * Вопрос — это «?» в конце фразы, а не внутри ссылки (…/order?id=5).
     */
    public static function asksQuestion(string $text): bool
    {
        return preg_match('/\?+[!.)»"\']*(?=\s|$)/u', $text) === 1;
    }
}
