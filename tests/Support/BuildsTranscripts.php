<?php

namespace Tests\Support;

use App\Analysis\Contracts\Detector;
use App\Analysis\Finding;
use App\Analysis\ParamDefinition;
use App\Analysis\Transcript;
use App\Analysis\TranscriptMessage;
use App\Enums\DialogOutcome;
use App\Enums\MessageSender;
use Carbon\CarbonImmutable;

/**
 * Переписка для юнит-тестов детекторов без базы: [['c'|'m', минута от начала, текст], ...].
 */
trait BuildsTranscripts
{
    /**
     * @param  list<array{0: 'c'|'m', 1: int, 2: string}>  $script
     */
    protected function transcript(array $script, DialogOutcome $outcome = DialogOutcome::NotPurchased): Transcript
    {
        $start = CarbonImmutable::parse('2026-12-01 10:00:00');
        $messages = [];

        foreach (array_values($script) as $index => [$who, $minute, $body]) {
            $messages[] = new TranscriptMessage(
                id: 100 + $index,
                position: $index + 1,
                sender: $who === 'c' ? MessageSender::Client : MessageSender::Manager,
                body: $body,
                sentAt: $start->addMinutes($minute),
            );
        }

        return new Transcript($outcome, $messages);
    }

    /**
     * Запуск детектора так же, как это делает анализатор: параметры проходят через описания.
     *
     * @param  array<string, mixed>  $params
     * @return list<Finding>
     */
    protected function detect(Detector $detector, Transcript $transcript, array $params = []): array
    {
        $resolved = ParamDefinition::resolveAll($detector->parameters(), $params);

        return iterator_to_array($detector->detect($transcript, $resolved), false);
    }

    /**
     * @return list<int>
     */
    protected function positions(Finding $finding): array
    {
        return array_map(fn (TranscriptMessage $m) => $m->position, $finding->messages);
    }
}
